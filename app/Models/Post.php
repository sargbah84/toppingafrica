<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Post extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, SoftDeletes;

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'post_type',
        'type_data',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'og_meta',
        'social_sharing',
        'status',
        'published_at',
        'scheduled_at',
        'reading_time',
        'is_featured',
        'is_sponsored',
        'is_contributed',
        'pinned_section',
        'pinned_until',
        'ai_provider',
        'generation_params',
    ];

    protected $casts = [
        'type_data' => 'array',
        'og_meta' => 'array',
        'social_sharing' => 'array',
        'generation_params' => 'array',
        'published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'pinned_until' => 'datetime',
        'reading_time' => 'integer',
        'is_featured' => 'boolean',
        'is_sponsored' => 'boolean',
        'is_contributed' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Post $post) {
            $source = ! empty($post->slug) ? $post->slug : (string) $post->title;
            $post->slug = static::generateUniqueSlug($source);
        });

        static::updating(function (Post $post) {
            if ($post->isDirty('slug')) {
                $post->slug = static::generateUniqueSlug($post->slug, $post->id);
            } elseif ($post->isDirty('title')) {
                $post->slug = static::generateUniqueSlug((string) $post->title, $post->id);
            }
        });

        // A creator's free submission going live: tell them (once).
        static::updated(function (Post $post) {
            if ($post->is_contributed && $post->wasChanged('status') && $post->status === 'published') {
                CreatorSubmission::notifyPublished($post);
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured_image')->singleFile();
        $this->addMediaCollection('content_images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumbnail')
            ->width(150)->height(150)->sharpen(10)->nonQueued();

        $this->addMediaConversion('medium')
            ->width(600)->height(400)->sharpen(10)->nonQueued();

        $this->addMediaConversion('large')
            ->width(1200)->height(800)->sharpen(10)->nonQueued();

        $this->addMediaConversion('og_image')
            ->width(1200)->height(630)->sharpen(10)->nonQueued();
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('featured_image');
        if ($media) {
            return $media->getUrl();
        }

        return $this->buildS3Url($this->featured_image);
    }

    public function getFeaturedImageThumbnailAttribute(): ?string
    {
        $media = $this->getFirstMedia('featured_image');
        if ($media) {
            return $media->getUrl('thumbnail');
        }

        return $this->buildS3Url($this->featured_image);
    }

    private function buildS3Url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        // Already a full URL
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        $bucket = config('filesystems.disks.s3.bucket', env('AWS_BUCKET'));

        return "https://{$bucket}.s3.amazonaws.com/{$path}";
    }

    protected static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        $original = $slug;
        $count = 1;

        while (static::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $original.'-'.$count++;
        }

        return $slug;
    }

    // Relationships

    public function author(): BelongsTo
    {
        // Deleted accounts included, so their posts still get a (generic) byline.
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
    }

    /** The creator / contributor submission this post was made from, if any. */
    public function submission(): HasOne
    {
        return $this->hasOne(CreatorSubmission::class);
    }

    /** The creator who submitted this post. Null for contributor pieces, which the contributor authors. */
    public function submittingCreator(): ?Creator
    {
        return $this->is_contributed ? $this->submission?->creator : null;
    }

    /**
     * Who readers see as the author. Creators' submissions belong to the
     * editor who approved them (author_id) but are credited to the creator.
     *
     * @return array{name: string, url: ?string, avatar: string, bio: ?string}|null
     */
    public function getBylineAttribute(): ?array
    {
        $initials = fn (string $name) => 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=000000&color=ffffff';

        // Submitted from an account that has since been deleted.
        if ($this->is_contributed && $this->submission && ! $this->submission->user) {
            return ['name' => User::DELETED_NAME, 'url' => null, 'avatar' => $initials(User::DELETED_NAME), 'bio' => null];
        }

        if ($creator = $this->submittingCreator()) {
            return [
                'name' => $creator->name,
                'url' => in_array($creator->status, ['published', 'claimed'], true) ? route('creators.show', $creator->slug) : null,
                'avatar' => $creator->profile_image_url ?: $initials($creator->name),
                'bio' => filled($creator->bio) ? Str::limit(strip_tags($creator->bio), 220, '…', preserveWords: true) : null,
            ];
        }

        return $this->author ? [
            'name' => $this->author->display_name,
            'url' => $this->author->contributorProfileUrl(),
            // Staff write as "Staff", so their own photo isn't shown either.
            'avatar' => $this->author->is_staff || $this->author->is_super_admin || $this->author->trashed()
                ? $initials($this->author->display_name)
                : $this->author->avatar_url,
            'bio' => $this->author->trashed() ? null : $this->author->bio,
        ] : null;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function creators(): BelongsToMany
    {
        return $this->belongsToMany(Creator::class)->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function views(): MorphMany
    {
        return $this->morphMany(View::class, 'viewable');
    }

    public function pollVotes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function seoAnalyses(): HasMany
    {
        return $this->hasMany(SeoAnalysis::class);
    }

    public function latestSeoAnalysis(): HasOne
    {
        return $this->hasOne(SeoAnalysis::class)->latestOfMany();
    }

    // Status helpers

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at?->isPast();
    }

    /**
     * Who may open an unpublished post on the site as a preview: its author,
     * staff / super admins, and anyone who can manage posts.
     */
    public function canBePreviewedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $this->author_id === (int) $user->id
            || $user->is_staff
            || $user->is_super_admin
            || $user->can('manage posts');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled' && $this->scheduled_at?->isFuture();
    }

    public function publish(): void
    {
        $this->update([
            'status' => 'published',
            'published_at' => now(),
            'scheduled_at' => null,
        ]);
    }

    public function unpublish(): void
    {
        $this->update(['status' => 'draft', 'published_at' => null]);
    }

    public function schedule(\DateTimeInterface $at): void
    {
        $this->update([
            'status' => 'scheduled',
            'scheduled_at' => $at,
            'published_at' => null,
        ]);
    }

    public function getFormattedReadingTimeAttribute(): string
    {
        // Column defaults to 0 for posts created outside the editor; never show "0 min read".
        return max(1, (int) $this->reading_time).' min read';
    }

    /**
     * Post body for display. Sponsored posts get rel="sponsored" on every
     * outbound link so paid links don't pass ranking signals (Google policy);
     * creator-submitted posts get rel="ugc nofollow" so free submissions
     * can't be used as a backlink farm.
     */
    public function getRenderedContentAttribute(): string
    {
        // The post template already renders the title as the page's <h1>;
        // body <h1>s (pasted or AI-generated) would make a second one.
        $content = preg_replace('/<(\/?)h1\b/i', '<$1h2', (string) $this->content) ?? (string) $this->content;

        $relValues = match (true) {
            (bool) $this->is_sponsored => ['sponsored', 'noopener'],
            (bool) $this->is_contributed => ['ugc', 'nofollow', 'noopener'],
            default => null,
        };

        if ($relValues === null) {
            return $content;
        }

        $siteHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return preg_replace_callback('/<a\b[^>]*>/i', function (array $match) use ($siteHost, $relValues) {
            $tag = $match[0];

            if (! preg_match('/\bhref\s*=\s*(["\'])(https?:\/\/[^"\']+)\1/i', $tag, $href)) {
                return $tag;
            }

            $linkHost = strtolower((string) parse_url(html_entity_decode($href[2]), PHP_URL_HOST));
            if ($linkHost === '' || $linkHost === $siteHost || str_ends_with($linkHost, '.'.$siteHost)) {
                return $tag;
            }

            if (preg_match('/\brel\s*=\s*(["\'])(.*?)\1/i', $tag, $rel)) {
                $values = array_unique(array_filter([...preg_split('/\s+/', trim($rel[2])), ...$relValues]));

                return str_replace($rel[0], 'rel="'.implode(' ', $values).'"', $tag);
            }

            return substr($tag, 0, -1).' rel="'.implode(' ', $relValues).'">';
        }, $content) ?? $content;
    }

    // Scopes

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled')->where('scheduled_at', '>', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Posts currently pinned to a curated homepage rail. A null `pinned_until`
     * pins indefinitely; a past one lets the pin lapse without any cleanup job.
     */
    public function scopePinnedTo($query, string $section)
    {
        return $query
            ->where('pinned_section', $section)
            ->where(fn ($q) => $q
                ->whereNull('pinned_until')
                ->orWhere('pinned_until', '>', now())
            );
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('post_type', $type);
    }

    public function scopePopular($query)
    {
        return $query
            ->withCount('views')
            ->orderByDesc('views_count')
            ->latest('published_at');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(fn ($q) => $q
            ->where('title', 'like', "%{$term}%")
            ->orWhere('excerpt', 'like', "%{$term}%")
            ->orWhere('content', 'like', "%{$term}%")
        );
    }

    public function scopeReadyToPublish($query)
    {
        return $query->where('status', 'scheduled')->where('scheduled_at', '<=', now());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'author_id', 'post_type'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Post {$eventName}: {$this->title}");
    }
}
