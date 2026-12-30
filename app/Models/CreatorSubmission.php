<?php

declare(strict_types=1);

namespace App\Models;

use App\Mail\CreatorSubmissionMail;
use App\Models\Concerns\HasAiReview;
use App\Support\SubmissionHtml;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A free article or release (new work being announced) submitted by a creator who owns a live
 * creator page, or by an approved contributor (no creator page; published
 * under their own byline). Editors review it; approving turns it into a
 * draft post.
 */
class CreatorSubmission extends Model implements HasMedia
{
    use HasAiReview;
    use InteractsWithMedia;

    public const STATUSES = [
        'pending' => 'Pending review',
        'changes_requested' => 'Changes requested',
        'approved' => 'Approved',
        'declined' => 'Declined',
    ];

    protected $fillable = [
        'user_id',
        'creator_id',
        'kind',
        'release_type',
        'release_date',
        'release_url',
        'title',
        'body',
        'links',
        'notes',
        'status',
        'post_id',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'published_notified_at',
    ];

    protected $casts = [
        'links' => 'array',
        'release_date' => 'date',
        'reviewed_at' => 'datetime',
        'published_notified_at' => 'datetime',
    ];

    protected function aiReviewedFields(): array
    {
        $fields = ['creator_id', 'kind', 'title', 'body', 'links', 'notes'];

        // Only added for releases, so stored reviews of articles stay current.
        return $this->isRelease() ? [...$fields, 'release_type', 'release_date', 'release_url'] : $fields;
    }

    protected static function booted(): void
    {
        static::creating(function (CreatorSubmission $submission) {
            if (empty($submission->reference)) {
                do {
                    $reference = 'CS-'.Str::upper(Str::random(6));
                } while (static::where('reference', $reference)->exists());

                $submission->reference = $reference;
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** Creator pages this user may submit for: claimed and live. */
    public static function eligibleCreators(User $user): Collection
    {
        return $user->claimedCreators()->published()->orderBy('name')->get();
    }

    /** Submissions this user has made in the current calendar month. */
    public static function usedThisMonth(User $user): int
    {
        return static::where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    /**
     * Free submissions per month for this user: creators with a live page get
     * the creator allowance, approved contributors their own (per-contributor
     * override or the site default). Someone who is both gets the larger.
     */
    public static function monthlyLimit(User $user): int
    {
        $creatorLimit = static::eligibleCreators($user)->isNotEmpty()
            ? (int) config('creator-submissions.monthly_limit')
            : 0;

        $contributorLimit = $user->approvedContributorApplication()?->monthlyLimit() ?? 0;

        return max($creatorLimit, $contributorLimit);
    }

    public static function canSubmit(User $user): bool
    {
        return static::monthlyLimit($user) > 0;
    }

    public static function remainingThisMonth(User $user): int
    {
        return max(0, static::monthlyLimit($user) - static::usedThisMonth($user));
    }

    /** Written under the contributor's own byline rather than for a creator page. */
    public function isContributorPiece(): bool
    {
        return $this->creator_id === null;
    }

    public function isRelease(): bool
    {
        return $this->kind === 'release';
    }

    /** Releases the public can open, most recently published first. */
    public function scopeLiveReleases(Builder $query): Builder
    {
        return $query->where('kind', 'release')
            ->whereHas('post', fn ($q) => $q->published())
            ->whereHas('creator', fn ($q) => $q->whereIn('status', ['published', 'claimed']))
            ->with(['post.media', 'creator.media'])
            ->orderByDesc(Post::select('published_at')->whereColumn('posts.id', 'creator_submissions.post_id'))
            ->orderByDesc('id');
    }

    /** Releases from before types existed have none. */
    public function getReleaseTypeLabelAttribute(): string
    {
        return config("creator-submissions.release_types.{$this->release_type}.label", 'Release');
    }

    /** Text of the button that opens the release, e.g. "Listen". */
    public function getReleaseActionAttribute(): string
    {
        return config("creator-submissions.release_types.{$this->release_type}.action", 'See more');
    }

    /** "Out Jan 5, 2027" while it is still to come, otherwise just the date. */
    public function getReleaseDateLabelAttribute(): string
    {
        $date = $this->release_date ?? $this->post?->published_at ?? $this->created_at;

        return ($date->isFuture() ? 'Out ' : '').$date->format('M j, Y');
    }

    public function getKindLabelAttribute(): string
    {
        return config("creator-submissions.kinds.{$this->kind}", Str::headline($this->kind));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline($this->status);
    }

    /** Sent back by an editor; the submitter may edit and resubmit it (no extra monthly slot). */
    public function awaitingChanges(): bool
    {
        return $this->status === 'changes_requested';
    }

    /** Back in the queue after the editor asked for changes. */
    public function isResubmission(): bool
    {
        return $this->status === 'pending' && $this->reviewed_at !== null;
    }

    public function isPublished(): bool
    {
        return $this->post?->status === 'published';
    }

    /** Status as the creator sees it in their dashboard. */
    public function getCreatorStatusAttribute(): string
    {
        return match (true) {
            $this->isPublished() => 'Published',
            $this->status === 'approved' => 'Approved — being prepared',
            $this->status === 'changes_requested' => 'Changes requested: edit and resubmit',
            $this->status === 'declined' => 'Not accepted',
            default => 'In review',
        };
    }

    /** The submitted text as post HTML, with the creator's links in a closing paragraph. */
    public function bodyHtml(): string
    {
        // New submissions are sanitized HTML from the rich editor; older ones are plain text.
        $html = SubmissionHtml::isHtml($this->body)
            ? SubmissionHtml::clean($this->body)
            : SubmissionHtml::fromPlainText($this->body);

        $links = collect($this->links ?? [])
            ->filter(fn ($link) => filled($link['url'] ?? null))
            ->map(fn (array $link) => '<a href="'.e($link['url']).'">'.e(filled($link['label'] ?? null) ? $link['label'] : $link['url']).'</a>');

        return $links->isEmpty() ? $html : $html.'<p><strong>Learn more:</strong> '.$links->implode(' · ').'</p>';
    }

    /** Emails the creator once when their submission's post goes live. */
    public static function notifyPublished(Post $post): void
    {
        $submission = static::with(['user', 'creator'])
            ->where('post_id', $post->id)
            ->whereNull('published_notified_at')
            ->first();

        if (! $submission || ! $submission->user) {
            return;
        }

        $submission->forceFill(['published_notified_at' => now()])->save();

        try {
            Mail::to($submission->user->email)->send(new CreatorSubmissionMail($submission->setRelation('post', $post), 'published'));
        } catch (\Throwable $e) {
            Log::error('Creator submission published email failed', ['reference' => $submission->reference, 'error' => $e->getMessage()]);
        }
    }

    public static function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', SubmissionHtml::text($text), -1, PREG_SPLIT_NO_EMPTY));
    }
}
