<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Something creators can apply for (see config/opportunities.php for what belongs). */
class Opportunity extends Model
{
    use LogsActivity;

    /** Setting that opens the page to creators; until then only staff can see it. */
    public const OPEN_SETTING = 'opportunities_open';

    protected $fillable = [
        'title',
        'organizer',
        'type',
        'summary',
        'reward',
        'countries',
        'categories',
        'deadline',
        'apply_url',
        'discovery_note',
        'status',
        'published_at',
    ];

    protected $casts = [
        'countries' => 'array',
        'categories' => 'array',
        'deadline' => 'date',
        'published_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Opportunity {$eventName}");
    }

    public static function isOpenToCreators(): bool
    {
        return (bool) Setting::get(self::OPEN_SETTING, false);
    }

    /** Published and still worth applying to. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'published')->where(fn (Builder $q) => $q
            ->where('deadline', '>=', today())
            ->orWhere(fn (Builder $q) => $q->whereNull('deadline')->where('published_at', '>=', self::staleBefore())));
    }

    /** Published once, but past its deadline or due another look. */
    public function scopeEnded(Builder $query): Builder
    {
        return $query->where('status', 'published')->where(fn (Builder $q) => $q
            ->where('deadline', '<', today())
            ->orWhere(fn (Builder $q) => $q->whereNull('deadline')->where('published_at', '<', self::staleBefore())));
    }

    private static function staleBefore(): \DateTimeInterface
    {
        return now()->subDays((int) config('opportunities.no_deadline_days'));
    }

    /**
     * Open to someone with one of these pages: right country and right kind of creator.
     *
     * @param  Collection<int, Creator>  $creators
     */
    public function suits(Collection $creators): bool
    {
        return $creators->contains(fn (Creator $creator) => self::allows($this->countries, $creator->country)
            && self::allows($this->categories, $creator->category));
    }

    private static function allows(?array $allowed, ?string $value): bool
    {
        return ! $allowed || in_array(Str::lower((string) $value), array_map(Str::lower(...), $allowed), true);
    }

    public function getTypeLabelAttribute(): string
    {
        return config("opportunities.types.{$this->type}.label", Str::headline($this->type));
    }

    public function getWhereLabelAttribute(): string
    {
        return match (true) {
            ! $this->countries => 'All African countries',
            count($this->countries) > 12 => count($this->countries).' African countries',
            default => implode(', ', $this->countries),
        };
    }

    public function getWhoLabelAttribute(): string
    {
        return $this->categories ? implode(', ', $this->categories) : 'All creators';
    }
}
