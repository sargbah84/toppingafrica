<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Creator;
use App\Services\Blog\CreatorDiscoveryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Finds pairs of creator records that are probably the same person, for the
 * Possible Duplicates tab. Each pair carries human-readable reasons:
 *
 *   - Shared social profile: the same Instagram/TikTok/X/YouTube/Facebook
 *     URL on both records. Strongest signal, but it also catches a link that
 *     was wrongly attached to an unrelated person — the editor decides.
 *     Websites are ignored: co-founders legitimately share a company site.
 *   - Alias: one record is "Stage Name (Real Name)" and the other is either
 *     part ("Sabinus (Mr Funny)" / "Sabinus").
 *   - Similar spelling: identical once hyphens and doubled letters are
 *     dropped ("Taaooma" / "Taoma").
 *
 * Pairs an editor dismissed are excluded. Results are cached briefly because
 * the tab count renders on every Creators page load; actions call forget().
 */
final class CreatorDuplicateFinder
{
    private const CACHE_KEY = 'creator-duplicate-pairs';

    private const PROFILE_PLATFORMS = ['instagram', 'tiktok', 'twitter', 'x', 'youtube', 'facebook'];

    /**
     * @return array<int, array{a: int, b: int, reasons: array<int, string>}>
     *                                                                        a = the record to suggest keeping (published/claimed/older first)
     */
    public function pairs(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn (): array => $this->detect());
    }

    public function count(): int
    {
        return count($this->pairs());
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function normalizeUrl(string $url): string
    {
        $url = mb_strtolower(trim($url));
        $url = (string) preg_replace('#^https?://#', '', $url);
        $url = (string) preg_replace('#^(www\.|m\.|mobile\.)#', '', $url);
        $url = (string) preg_replace('#[?\#].*$#', '', $url);
        $url = str_replace('twitter.com/', 'x.com/', $url);

        return rtrim($url, '/');
    }

    /**
     * Spelling key: slug without hyphens, doubled letters collapsed.
     */
    public static function spellingKey(string $slug): string
    {
        return (string) preg_replace('/(.)\1+/u', '$1', str_replace('-', '', $slug));
    }

    /**
     * @return array<int, array{a: int, b: int, reasons: array<int, string>}>
     */
    private function detect(): array
    {
        /** @var array<string, array<int, string>> $reasons keyed "lowId-highId" */
        $reasons = [];
        $add = function (int $x, int $y, string $reason) use (&$reasons): void {
            if ($x === $y) {
                return;
            }
            $key = min($x, $y).'-'.max($x, $y);
            $reasons[$key][] = $reason;
        };

        // 1. Shared social profile URLs.
        $byUrl = [];
        DB::table('creator_social_links')
            ->whereIn('platform', self::PROFILE_PLATFORMS)
            ->get(['creator_id', 'platform', 'url'])
            ->each(function ($link) use (&$byUrl): void {
                $byUrl[self::normalizeUrl((string) $link->url)][(int) $link->creator_id] = $link->platform;
            });
        foreach ($byUrl as $url => $owners) {
            $ids = array_keys($owners);
            foreach ($ids as $i => $x) {
                foreach (array_slice($ids, $i + 1) as $y) {
                    $add($x, $y, 'Same '.self::platformLabel($owners[$x]).': '.$url);
                }
            }
        }

        $creators = Creator::query()->get(['id', 'name', 'slug']);

        // 2. Bracketed aliases: "Stage Name (Real Name)" vs either part.
        $bySlug = $creators->keyBy('slug');
        foreach ($creators as $c) {
            if (! preg_match('/^(.*?)\s*\((.*?)\)/u', $c->name, $m)) {
                continue;
            }
            foreach ([$m[1], $m[2]] as $part) {
                $other = $bySlug->get(Str::slug(CreatorDiscoveryService::primaryName($part)));
                if ($other !== null) {
                    $add($c->id, $other->id, "Alias: \"{$c->name}\" includes \"{$other->name}\"");
                }
            }
        }

        // 3. Near-identical spelling.
        foreach ($creators->groupBy(fn (Creator $c): string => self::spellingKey($c->slug)) as $key => $group) {
            if (mb_strlen($key) < 4 || $group->count() < 2) {
                continue;
            }
            $ids = $group->pluck('id')->all();
            foreach ($ids as $i => $x) {
                foreach (array_slice($ids, $i + 1) as $y) {
                    $add($x, $y, 'Similar spelling: "'.$group->firstWhere('id', $x)->name.'" / "'.$group->firstWhere('id', $y)->name.'"');
                }
            }
        }

        $dismissed = DB::table('creator_duplicate_dismissals')
            ->get(['creator_a_id', 'creator_b_id'])
            ->mapWithKeys(fn ($d) => [min($d->creator_a_id, $d->creator_b_id).'-'.max($d->creator_a_id, $d->creator_b_id) => true]);

        $meta = Creator::query()
            ->whereIn('id', collect(array_keys($reasons))->flatMap(fn ($k) => explode('-', $k))->unique()->all())
            ->get(['id', 'status', 'user_id'])
            ->keyBy('id');

        $pairs = [];
        foreach ($reasons as $key => $list) {
            if (isset($dismissed[$key])) {
                continue;
            }
            [$x, $y] = array_map('intval', explode('-', $key));
            if (! $meta->has($x) || ! $meta->has($y)) {
                continue;
            }
            [$a, $b] = $this->rank($meta[$x], $meta[$y]);
            $pairs[] = ['a' => $a, 'b' => $b, 'reasons' => array_values(array_unique($list))];
        }

        // Most-evidenced pairs first.
        usort($pairs, fn ($p, $q) => count($q['reasons']) <=> count($p['reasons']) ?: $p['a'] <=> $q['a']);

        return $pairs;
    }

    /**
     * Order a pair so the suggested keeper comes first: claimed, then
     * published, then the older record.
     *
     * @return array{0: int, 1: int}
     */
    private function rank(Creator $x, Creator $y): array
    {
        $score = fn (Creator $c): array => [$c->user_id !== null ? 0 : 1, $c->status === 'published' ? 0 : 1, $c->id];

        return $score($x) <= $score($y) ? [$x->id, $y->id] : [$y->id, $x->id];
    }

    private static function platformLabel(string $platform): string
    {
        return match ($platform) {
            'twitter', 'x' => 'X',
            'tiktok' => 'TikTok',
            'youtube' => 'YouTube',
            default => ucfirst($platform),
        };
    }
}
