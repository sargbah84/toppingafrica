<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasMedia, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithMedia, LogsActivity, Notifiable, SoftDeletes;

    /** Shown as the author of posts whose writer deleted their account. */
    public const DELETED_NAME = 'Former contributor';

    public function registerMediaCollections(): void
    {
        // Profile photo uploaded from Dashboard → Settings.
        $this->addMediaCollection('avatar')->singleFile();
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'provider',
        'provider_id',
        'username',
        'avatar',
        'bio',
        'website',
        'social_links',
        'is_staff',
        'is_super_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'social_links' => 'array',
            'is_staff' => 'boolean',
            'is_super_admin' => 'boolean',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function postViews(): HasMany
    {
        return $this->hasMany(PostView::class);
    }

    /**
     * Creator profiles this user has claimed and registered for.
     * One user may own multiple creator pages.
     */
    public function claimedCreators(): HasMany
    {
        return $this->hasMany(Creator::class);
    }

    public function promotionRequests(): HasMany
    {
        return $this->hasMany(PromotionRequest::class);
    }

    public function creatorSubmissions(): HasMany
    {
        return $this->hasMany(CreatorSubmission::class);
    }

    public function contributorApplications(): HasMany
    {
        return $this->hasMany(ContributorApplication::class);
    }

    /** The most recent contributor application, whatever its status. */
    public function latestContributorApplication(): ?ContributorApplication
    {
        return $this->contributorApplications()->latest('id')->first();
    }

    /** Per-instance memo: bylines call this once per post card. */
    private ?bool $hasContributorProfileMemo = null;

    /**
     * Whether this user has a public contributor page: approved contributors,
     * plus revoked ones who still have published articles (so their bylines
     * keep working). Staff are anonymised as "Staff" and never get one.
     */
    public function hasContributorProfile(): bool
    {
        if ($this->is_staff || $this->is_super_admin || $this->trashed()) {
            return false;
        }

        return $this->hasContributorProfileMemo ??= $this->contributorApplications()->where('status', 'approved')->exists()
            || ($this->contributorApplications()->where('status', 'revoked')->exists() && $this->posts()->published()->exists());
    }

    public function contributorProfileUrl(): ?string
    {
        return $this->hasContributorProfile()
            ? route('contributors.show', $this->ensureUsername())
            : null;
    }

    /** The public slug for /contributors/{username}; generated from the name once. */
    public function ensureUsername(): string
    {
        if (filled($this->username)) {
            return $this->username;
        }

        $base = Str::slug($this->name) ?: 'contributor';
        $username = $base;

        for ($i = 2; static::withTrashed()->where('username', $username)->whereKeyNot($this->id)->exists(); $i++) {
            $username = "{$base}-{$i}";
        }

        $this->forceFill(['username' => $username])->saveQuietly();

        return $username;
    }

    /**
     * Whether the contributor application form is open to this user: never
     * applied, or declined and past the re-apply wait. Pending, approved and
     * revoked applicants cannot apply.
     */
    public function canApplyAsContributor(): bool
    {
        $latest = $this->latestContributorApplication();

        return match ($latest?->status) {
            null => true,
            'declined' => $latest->canReapplyAt()->isPast(),
            default => false,
        };
    }

    /** The approved application that makes this user a contributor, if any. */
    public function approvedContributorApplication(): ?ContributorApplication
    {
        return $this->contributorApplications()->where('status', 'approved')->latest('id')->first();
    }

    /** Uploaded photo, then the social sign-in avatar, then generated initials. */
    public function getAvatarUrlAttribute(): string
    {
        return $this->getFirstMediaUrl('avatar')
            ?: ($this->avatar ?? 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=000000&color=ffffff');
    }

    /**
     * Saves a profile photo sent from the browser as a base64 data URL
     * (the project's Livewire upload pattern) into the avatar collection.
     */
    public function setAvatarFromBase64(string $dataUrl, ?string $fileName = null): void
    {
        if (! preg_match('/^data:(image\/(?:jpeg|png|webp));base64,(.+)$/', $dataUrl, $matches)) {
            throw new \InvalidArgumentException('Please upload a JPG, PNG or WebP image.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || @getimagesizefromstring($binary) === false) {
            throw new \InvalidArgumentException('That file is not a valid image.');
        }
        if (strlen($binary) > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Please use an image under 5 MB.');
        }

        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$matches[1]];
        $tmpPath = tempnam(sys_get_temp_dir(), 'avatar_').'.'.$extension;
        file_put_contents($tmpPath, $binary);

        try {
            $this->addMedia($tmpPath)
                ->usingFileName('avatar-'.$this->id.'-'.Str::random(6).'.'.$extension)
                ->usingName(Str::limit((string) ($fileName ?: $this->name), 100))
                ->toMediaCollection('avatar');
        } finally {
            if (file_exists($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Public-facing byline. Staff and super admins are anonymised to "Staff";
     * everyone else (contributors, editors, creators, regular users) shows their real name.
     */
    public function getDisplayNameAttribute(): string
    {
        if ($this->is_staff || $this->is_super_admin) {
            return 'Staff';
        }

        return $this->trashed() ? self::DELETED_NAME : $this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'is_staff', 'is_super_admin'])
            ->logOnlyDirty()
            // Defensive — suppresses log rows where no tracked field changed.
            // Also has the side effect of suppressing "User deleted" events
            // (they have empty changes by nature); we accept that trade-off
            // because the alternative is noise-heavy logs. If auditable user
            // deletion is needed later, add a dedicated soft-delete observer.
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "User {$eventName}");
    }
}
