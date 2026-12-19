<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasAiReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A writer's application to the contributor program. Editors screen every
 * one; only an approved application lets a user submit contributor articles.
 */
class ContributorApplication extends Model
{
    use HasAiReview;

    public const STATUSES = [
        'pending' => 'Pending review',
        'approved' => 'Approved',
        'declined' => 'Declined',
        'revoked' => 'Revoked',
    ];

    protected $fillable = [
        'user_id',
        'status',
        'bio',
        'topics',
        'writing_samples',
        'website_url',
        'social_url',
        'country',
        'pitch',
        'monthly_limit',
        'review_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'topics' => 'array',
        'writing_samples' => 'array',
        'monthly_limit' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    protected function aiReviewedFields(): array
    {
        return ['bio', 'topics', 'writing_samples', 'website_url', 'social_url', 'country', 'pitch'];
    }

    protected static function booted(): void
    {
        static::creating(function (ContributorApplication $application) {
            if (empty($application->reference)) {
                do {
                    $reference = 'CA-'.Str::upper(Str::random(6));
                } while (static::where('reference', $reference)->exists());

                $application->reference = $reference;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Site-wide default allowance, editable in Admin → Settings. */
    public static function defaultMonthlyLimit(): int
    {
        $value = (int) Setting::get('contributor_monthly_limit');

        return $value > 0 ? $value : (int) config('contributors.default_monthly_limit', 4);
    }

    public function monthlyLimit(): int
    {
        return $this->monthly_limit ?? self::defaultMonthlyLimit();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? Str::headline($this->status);
    }

    /** @return array<int, string> */
    public function getTopicLabelsAttribute(): array
    {
        return collect($this->topics ?? [])
            ->map(fn (string $key) => config("contributors.topics.{$key}", Str::headline($key)))
            ->all();
    }

    /** Declined applicants may re-apply after a cooling-off period. */
    public function canReapplyAt(): ?Carbon
    {
        if ($this->status !== 'declined') {
            return null;
        }

        return ($this->reviewed_at ?? $this->updated_at)->copy()->addDays((int) config('contributors.reapply_after_days', 30));
    }
}
