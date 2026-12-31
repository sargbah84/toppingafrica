<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Creator;
use App\Models\Post;
use App\Models\View;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A creator's own numbers, added up across all of their pages. Used by the
 * dashboard cards and the Stats page, so both count the same period.
 */
class CreatorStatsService
{
    /** Referrer hosts we can name; anything else is shown by its domain. */
    private const SOURCES = [
        'Google' => '/(^|\.)google\./',
        'Bing' => '/(^|\.)bing\.com$/',
        'Instagram' => '/(^|\.)instagram\.com$|^com\.instagram\./',
        'Facebook' => '/(^|\.)(facebook\.com|fb\.me)$|^com\.facebook\./',
        'X' => '/(^|\.)(x\.com|twitter\.com|t\.co)$|^com\.twitter\./',
        'TikTok' => '/(^|\.)tiktok\.com$/',
        'YouTube' => '/(^|\.)(youtube\.com|youtu\.be)$/',
        'WhatsApp' => '/(^|\.)(whatsapp\.com|wa\.me)$|^com\.whatsapp/',
        'LinkedIn' => '/(^|\.)(linkedin\.com|lnkd\.in)$|^com\.linkedin\./',
    ];

    /** The first day of a period of $days that ends today. */
    public function start(int $days): CarbonInterface
    {
        return now()->subDays($days - 1)->startOfDay();
    }

    /** @param array<int, int> $creatorIds */
    public function views(array $creatorIds, int $days): int
    {
        return $this->pageViews($creatorIds)->where('viewed_at', '>=', $this->start($days))->count();
    }

    /** Views in the period of the same length just before this one. */
    public function previousViews(array $creatorIds, int $days): int
    {
        return $this->pageViews($creatorIds)
            ->where('viewed_at', '>=', $this->start($days * 2))
            ->where('viewed_at', '<', $this->start($days))
            ->count();
    }

    /**
     * Everything on the Stats page.
     *
     * @param  array<int, int>  $creatorIds
     * @return array<string, mixed>
     */
    public function report(array $creatorIds, int $days): array
    {
        $start = $this->start($days);
        $inPeriod = fn () => $this->pageViews($creatorIds)->where('viewed_at', '>=', $start);
        $read = fn ($q) => $q->where('viewed_at', '>=', $start);

        $stories = Post::published()
            ->whereHas('creators', fn ($q) => $q->whereIn('creators.id', $creatorIds))
            ->withCount(['views' => $read])
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->get(['id', 'title', 'slug', 'published_at']);

        $views = $inPeriod()->count();

        return [
            'views' => $views,
            'previousViews' => $this->previousViews($creatorIds, $days),
            'visitors' => $inPeriod()->distinct()->count('ip_hash'),
            'newFollowers' => DB::table('creator_follows')->whereIn('creator_id', $creatorIds)->where('created_at', '>=', $start)->count(),
            'storyReads' => (int) $stories->sum('views_count'),
            'stories' => $stories->where('views_count', '>', 0)->take(5)->values(),
            'chart' => $this->chart($inPeriod(), $days),
            'sources' => $this->withShare($this->sources($inPeriod()), $views),
            'devices' => $this->withShare(
                $inPeriod()->toBase()->selectRaw('device_type, COUNT(*) as total')->groupBy('device_type')->orderByDesc('total')->pluck('total', 'device_type')
                    ->mapWithKeys(fn ($total, $type) => [match ($type) {
                        'mobile' => 'Phone', 'tablet' => 'Tablet', 'desktop' => 'Computer', default => 'Unknown',
                    } => (int) $total]),
                $views,
            ),
        ];
    }

    /** @param array<int, int> $creatorIds */
    private function pageViews(array $creatorIds): Builder
    {
        return View::query()->where('viewable_type', (new Creator)->getMorphClass())->whereIn('viewable_id', $creatorIds);
    }

    /**
     * Gap-free columns: one per day, or one per week for periods over a month.
     *
     * @return array{bars: array<int, array{label: string, views: int}>, max: int, unit: string}
     */
    private function chart(Builder $views, int $days): array
    {
        $byDay = $views->toBase()->selectRaw('DATE(viewed_at) as day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day');
        $step = $days > 31 ? 7 : 1;

        $bars = [];
        for ($i = 0; $i < $days; $i += $step) {
            $from = $this->start($days)->addDays($i);
            $total = 0;
            for ($d = 0; $d < $step; $d++) {
                $total += (int) ($byDay[$from->copy()->addDays($d)->toDateString()] ?? 0);
            }
            $bars[] = [
                'label' => $step === 1 ? $from->format('M j') : $from->format('M j').' to '.$from->copy()->addDays($step - 1)->format('M j'),
                'short' => $from->format('M j'),
                'views' => $total,
            ];
        }

        // Round the top of the axis up to a tidy number that halves evenly.
        $highest = max(array_column($bars, 'views'));
        $max = 4;
        for ($unit = 1; $max < $highest; $unit *= 10) {
            foreach ([10, 20, 50, 100] as $tick) {
                if ($tick * $unit >= $highest) {
                    $max = $tick * $unit;
                    break;
                }
            }
        }

        return ['bars' => $bars, 'max' => $max, 'unit' => $step === 1 ? 'day' : 'week'];
    }

    /** @return Collection<string, int> Visits by source: the top five, then the rest as "Other". */
    private function sources(Builder $views): Collection
    {
        $own = $this->host((string) config('app.url'));

        $sources = $views->toBase()
            ->selectRaw('referer, COUNT(*) as total')
            ->groupBy('referer')
            ->get()
            ->groupBy(function ($row) use ($own) {
                $host = $this->host((string) $row->referer);

                if ($host === '') {
                    return 'Direct or unknown';
                }
                if ($host === $own) {
                    return 'Topping Africa';
                }
                foreach (self::SOURCES as $name => $pattern) {
                    if (preg_match($pattern, $host)) {
                        return $name;
                    }
                }

                return $host;
            })
            ->map(fn ($rows) => (int) $rows->sum('total'))
            ->sortDesc();

        $top = $sources->take(5);
        $rest = $sources->slice(5)->sum();

        return $rest > 0 ? $top->put('Other', $rest) : $top;
    }

    private function host(string $url): string
    {
        return (string) preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    }

    /** @return array<int, array{label: string, count: int, share: int}> */
    private function withShare(Collection $counts, int $total): array
    {
        return $counts->map(fn (int $count, string $label) => [
            'label' => $label,
            'count' => $count,
            'share' => $total > 0 ? (int) round($count / $total * 100) : 0,
        ])->values()->all();
    }
}
