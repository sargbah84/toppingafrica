<?php

declare(strict_types=1);

namespace App\Services\Blog;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Confirms a name pulled from an external article belongs to a real person
 * with a public footprint before we create a creator for them.
 *
 * External (SEOJama) articles mix real people with invented example people
 * ("The founder: Emeka Osei of TrailFreight"), and an LLM can't tell them
 * apart — it "recognizes" any plausible name. A fictional person only exists
 * inside the article, so we look for them on the open web, alongside what the
 * article says they're known for:
 *
 *   - a Google knowledge panel titled with the name, OR
 *   - a result from >= min_verified_domains independent sites (default 1;
 *     social profiles count; our site and SEOJama excluded) mentioning the
 *     full name together with a distinctive term from known_for.
 *
 * Fails closed: no API key, a failed request or an exception all mean "not
 * verified". Results are cached so re-runs don't repeat searches.
 */
final class CreatorWebVerifier
{
    /** Hosts that would only echo the article back, so they never count as evidence. */
    private const IGNORED_HOST_FRAGMENTS = ['toppingafrica', 'seojama'];

    public function verify(string $name, ?string $knownFor = null): bool
    {
        $name = self::cleanName($name);
        if ($name === '') {
            return false;
        }

        $knownFor = trim((string) $knownFor);
        $cacheKey = 'creator-web-verify:v2:'.md5(mb_strtolower($name.'|'.$knownFor));

        $cached = Cache::get($cacheKey);
        if (is_bool($cached)) {
            return $cached;
        }

        $result = $this->search(trim('"'.$name.'" '.$knownFor));
        if ($result === null) {
            return false; // request failed — don't cache, allow a later retry
        }

        $verified = $this->hasEvidence($name, $knownFor, $result);
        Cache::put($cacheKey, $verified, now()->addDays(30));

        return $verified;
    }

    /**
     * Strip honorifics and parenthetical aliases so "Dr. Aisha Conteh" and
     * "Sabinus (Mr Funny)" are searched/matched on the core name.
     */
    public static function cleanName(string $name): string
    {
        $name = preg_replace('/\s*\(.*?\)\s*/u', ' ', $name) ?? $name;
        $name = preg_replace('/^(dr|mr|mrs|ms|prof|sir|chief)\.?\s+/iu', '', trim($name)) ?? $name;

        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    /**
     * @param  array<string, mixed>  $result  Serper /search response
     */
    private function hasEvidence(string $name, string $knownFor, array $result): bool
    {
        $needle = mb_strtolower($name);

        $kgTitle = mb_strtolower((string) ($result['knowledgeGraph']['title'] ?? ''));
        if ($kgTitle !== '' && str_contains($kgTitle, $needle)) {
            return true;
        }

        // A name alone proves nothing — common names ("Kofi Mensah") belong to
        // many real strangers. Evidence must tie the name to what the article
        // says about them: name AND a distinctive known_for term in the SAME
        // result. Social profiles count, so low-profile founders and musicians
        // with a single Instagram/LinkedIn page still pass; invented people
        // fail because their company/role only exists in the article.
        $terms = self::distinctiveTerms($knownFor);
        if ($terms === []) {
            return false;
        }

        $domains = [];
        foreach ((array) ($result['organic'] ?? []) as $item) {
            $host = Str::lower((string) parse_url((string) ($item['link'] ?? ''), PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?? $host;
            if ($host === '' || Str::contains($host, self::IGNORED_HOST_FRAGMENTS)) {
                continue;
            }

            $text = mb_strtolower(($item['title'] ?? '').' '.($item['snippet'] ?? ''));
            if (str_contains($text, $needle) && Str::contains($text, $terms)) {
                $domains[$host] = true;
            }
        }

        return count($domains) >= (int) config('blog.creator_discovery.min_verified_domains', 1);
    }

    /**
     * Meaningful words from known_for ("founder of TrailFreight" -> ["trailfreight"]),
     * dropping filler and generic role words that would match any profile.
     *
     * @return array<int, string>
     */
    public static function distinctiveTerms(string $knownFor): array
    {
        $generic = ['the', 'and', 'for', 'with', 'from', 'founder', 'cofounder', 'co-founder', 'creator',
            'creators', 'ceo', 'owner', 'company', 'startup', 'brand', 'business', 'known', 'popular',
            'african', 'africa', 'content', 'other'];

        $words = preg_split('/[^\p{L}\p{N}\'-]+/u', mb_strtolower($knownFor)) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $w): bool => mb_strlen($w) >= 4 && ! in_array($w, $generic, true),
        )));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function search(string $query): ?array
    {
        $apiKey = config('services.serper.api_key');
        if (empty($apiKey)) {
            Log::error('CreatorWebVerifier: SERPER_API_KEY not configured — external creators cannot be verified');

            return null;
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(20)->post('https://google.serper.dev/search', [
                'q' => $query,
                'num' => 10,
            ]);
        } catch (\Throwable $e) {
            Log::error('CreatorWebVerifier: search exception', ['query' => $query, 'error' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::error('CreatorWebVerifier: search failed', ['query' => $query, 'status' => $response->status()]);

            return null;
        }

        return (array) $response->json();
    }
}
