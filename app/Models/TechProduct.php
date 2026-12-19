<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/** A product in the African Tech Showcase (see config/tech-showcase.php for who qualifies). */
class TechProduct extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'type',
        'category',
        'country',
        'africa_connection',
        'founders',
        'launched_year',
        'website_url',
        'app_store_url',
        'play_store_url',
        'image_source',
        'user_id',
        'owner_edited_at',
        'discovery_note',
        'site_read_at',
        'is_featured',
        'status',
        'published_at',
    ];

    protected $casts = [
        'launched_year' => 'integer',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'owner_edited_at' => 'datetime',
        'site_read_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (TechProduct $product): void {
            if (empty($product->slug)) {
                $base = Str::slug($product->name) ?: 'product';
                $slug = $base;
                $count = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$count++;
                }
                $product->slug = $slug;
            }
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('screenshots');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Tech product {$eventName}");
    }

    public function views(): MorphMany
    {
        return $this->morphMany(View::class, 'viewable');
    }

    /** The person whose claim to this product was approved, if any. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(TechProductClaim::class);
    }

    /** Found automatically, website read and every public detail filled in. */
    public function scopeReadyToPublish(Builder $query): Builder
    {
        return $query->where('status', 'pending')->whereNotNull('site_read_at')->complete();
    }

    public function scopeComplete(Builder $query): Builder
    {
        foreach (['tagline', 'description', 'country', 'founders'] as $column) {
            $query->where($column, '!=', '');
        }

        return $query;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = '%'.$search.'%';

        return $query->where(fn ($q) => $q
            ->where('name', 'like', $term)
            ->orWhere('tagline', 'like', $term)
            ->orWhere('category', 'like', $term)
            ->orWhere('country', 'like', $term)
            ->orWhere('founders', 'like', $term));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('logo') ?: null;
    }

    public function getTypeLabelAttribute(): string
    {
        return config('tech-showcase.types')[$this->type] ?? $this->type;
    }

    public function getConnectionLabelAttribute(): string
    {
        return config('tech-showcase.connections')[$this->africa_connection] ?? $this->africa_connection;
    }

    /** Whether a browser-sent data URL is a JPG, PNG or WebP image of at most 5 MB. */
    public static function isValidImage(mixed $dataUrl): bool
    {
        return is_string($dataUrl) && self::decodeImage($dataUrl) !== null;
    }

    /**
     * What is wrong with a set of uploads, as [field => message], or null when they are fine.
     *
     * @param  array<int, mixed>  $screenshots
     * @return array<string, string>|null
     */
    public function imageError(?string $logo, array $screenshots): ?array
    {
        if ($logo && ! self::isValidImage($logo)) {
            return ['logo' => 'Please use a JPG, PNG or WebP logo under 5 MB.'];
        }

        $max = (int) config('tech-showcase.max_screenshots');
        $existing = $this->exists ? $this->getMedia('screenshots')->count() : 0;
        if ($screenshots && $existing + count($screenshots) > $max) {
            return ['screenshots' => "A product can have up to {$max} screenshots."];
        }

        foreach ($screenshots as $screenshot) {
            if (! self::isValidImage($screenshot)) {
                return ['screenshots' => 'Please use JPG, PNG or WebP screenshots under 5 MB each.'];
            }
        }

        return null;
    }

    /** @param  array<int, string>  $screenshots */
    public function addImages(?string $logo, array $screenshots): void
    {
        if ($logo) {
            $this->addImageFromBase64($logo, 'logo');
        }
        foreach ($screenshots as $screenshot) {
            $this->addImageFromBase64($screenshot, 'screenshots');
        }
    }

    /** Saves an image sent from the browser as a base64 data URL (the project's Livewire upload pattern). */
    public function addImageFromBase64(string $dataUrl, string $collection): void
    {
        [$binary, $extension] = self::decodeImage($dataUrl)
            ?? throw new \InvalidArgumentException('Please upload a JPG, PNG or WebP image under 5 MB.');

        $this->addMediaFromString($binary)
            ->usingFileName($this->slug.'-'.Str::lower(Str::random(6)).'.'.$extension)
            ->usingName($this->name)
            ->toMediaCollection($collection);
    }

    /** @return array{0: string, 1: string}|null the image bytes and file extension */
    private static function decodeImage(string $dataUrl): ?array
    {
        if (! preg_match('/^data:image\/(?:jpeg|png|webp);base64,/', $dataUrl, $matches)) {
            return null;
        }

        $binary = base64_decode(substr($dataUrl, strlen($matches[0])), true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        // Trust the bytes, not the type the browser claims.
        $type = (@getimagesizefromstring($binary) ?: [])[2] ?? 0;
        $extension = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$type] ?? null;

        return $extension ? [$binary, $extension] : null;
    }
}
