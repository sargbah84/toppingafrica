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
        $cacheKey = 'creator-web-verify:v3:'.md5(mb_strtolower($name.'|'.$knownFor));

        $cached = Cache::get($cacheKey);
        if (is_bool($cached)) {
            return $cached;
        }

        $result = $this->search(trim('"'.$name.'" '.$knownFor));
        if ($result === null) {
            return false; // request failed — don't cache, allow a later retry
        }

        $verified = $this->findEvidence($name, $knownFor, $result) !== null;
        Cache::put($cacheKey, $verified, now()->addDays(30));

        return $verified;
    }

    /**
     * Uncached: the evidence that would verify this person ('knowledge panel'
     * or the matching URL), or null. For auditing decisions.
     */
    public function evidence(string $name, ?string $knownFor = null): ?string
    {
        $name = self::cleanName($name);
        $knownFor = trim((string) $knownFor);
        $result = $name === '' ? null : $this->search(trim('"'.$name.'" '.$knownFor));

        return $result === null ? null : $this->findEvidence($name, $knownFor, $result);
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
    private function findEvidence(string $name, string $knownFor, array $result): ?string
    {
        $needle = mb_strtolower($name);

        $kgTitle = mb_strtolower((string) ($result['knowledgeGraph']['title'] ?? ''));
        if ($kgTitle !== '' && str_contains($kgTitle, $needle)) {
            return 'knowledge panel';
        }

        // A name alone proves nothing — common names ("Kofi Mensah") belong to
        // many real strangers. Evidence must tie the name to what the article
        // says about them: name AND a distinctive known_for term in the SAME
        // result. Social profiles count, so low-profile founders and musicians
        // with a single Instagram/LinkedIn page still pass; invented people
        // fail because their company/role only exists in the article.
        $terms = self::distinctiveTerms($knownFor);
        if ($terms === []) {
            return null;
        }

        // A named brand/company ("TrailFreight") is the strongest tie, so when
        // the article gives one, the evidence must contain it. Otherwise loose
        // role words coincide easily ("podcast", "fund"), so require two of
        // them — or the single one when that's all the article gives.
        $brands = self::brandTerms($knownFor);
        $required = $brands !== [] ? 1 : min(2, count($terms));

        $domains = [];
        foreach ((array) ($result['organic'] ?? []) as $item) {
            $host = Str::lower((string) parse_url((string) ($item['link'] ?? ''), PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?? $host;
            if ($host === '' || Str::contains($host, self::IGNORED_HOST_FRAGMENTS)) {
                continue;
            }

            $text = mb_strtolower(($item['title'] ?? '').' '.($item['snippet'] ?? ''));
            if (! str_contains($text, $needle)) {
                continue;
            }

            $matched = $brands !== []
                ? count(array_filter($brands, fn (string $b): bool => str_contains($text, $b)))
                : count(array_filter($terms, fn (string $t): bool => str_contains($text, $t)));

            if ($matched >= $required) {
                $domains[$host] ??= (string) $item['link'];
            }
        }

        return count($domains) >= (int) config('blog.creator_discovery.min_verified_domains', 1)
            ? (string) reset($domains)
            : null;
    }

    /**
     * Meaningful words from known_for ("founder of TrailFreight" -> ["trailfreight"]),
     * dropping filler and generic role words that would match any profile.
     *
     * @return array<int, string>
     */
    public static function distinctiveTerms(string $knownFor): array
    {
        $words = preg_split('/[^\p{L}\p{N}\'-]+/u', mb_strtolower($knownFor)) ?: [];

        return array_values(array_unique(array_filter(
            $words,
            fn (string $w): bool => mb_strlen($w) >= 4 && ! self::isGenericWord($w),
        )));
    }

    /**
     * Brand/company names in known_for, as whole lowercased phrases: runs of
     * capitalized words that aren't roles, filler or nationalities.
     *   "founder of TrailFreight"           -> ["trailfreight"]
     *   "Founder of Bantu Wax"              -> ["bantu wax"]
     *   "founder of African Diaspora Goods" -> ["diaspora goods"]
     *   "Nollywood actress"                 -> ["nollywood"]
     * Camel-case words ("LedgerPro") always count. Title-Cased phrases
     * ("Senegalese Founder Connecting Brands") capitalize everything, so there
     * capitals carry no signal and only camel-case words are trusted.
     *
     * @return array<int, string>
     */
    public static function brandTerms(string $knownFor): array
    {
        $words = preg_split('/[^\p{L}\p{N}\'-]+/u', $knownFor, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $trustCapitals = (bool) array_filter($words, fn (string $w): bool => preg_match('/^\p{Ll}/u', $w) === 1);

        $phrases = [];
        $run = [];
        foreach ([...$words, ''] as $w) {
            $lower = mb_strtolower($w);
            $camel = preg_match('/^\p{L}+\p{Lu}\p{Ll}/u', $w) === 1; // LedgerPro, SoilSense
            $capital = $trustCapitals && preg_match('/^\p{Lu}/u', $w) === 1;
            $isBrandWord = $w !== '' && ($camel || $capital) && ! self::isRoleOrNationality($lower);

            if ($isBrandWord) {
                $run[] = $lower;

                continue;
            }
            if ($run !== [] && mb_strlen(implode(' ', $run)) >= 4) {
                $phrases[] = implode(' ', $run);
            }
            $run = [];
        }

        return array_values(array_unique($phrases));
    }

    private static function isGenericWord(string $w): bool
    {
        static $weak = ['that', 'this', 'company', 'startup', 'brand', 'brands', 'business', 'known',
            'popular', 'content', 'other', 'platform', 'diaspora', 'goods', 'products', 'services',
            'based', 'building', 'builder', 'connecting', 'powering'];

        return in_array($w, $weak, true) || self::isRoleOrNationality($w);
    }

    /**
     * Words that describe huge groups of people and so never prove identity:
     * filler, generic founder/creator roles, regions, and nationalities.
     */
    private static function isRoleOrNationality(string $w): bool
    {
        static $words = ['the', 'and', 'for', 'with', 'from', 'of', 'at', 'in', 'founder', 'cofounder',
            'co-founder', 'creator', 'creators', 'ceo', 'owner', 'head', 'south', 'north', 'east', 'west',
            'africa', 'central'];

        static $nationalities = ['african', 'nigerian', 'ghanaian', 'kenyan', 'senegalese', 'south-african',
            'zimbabwean', 'ugandan', 'tanzanian', 'rwandan', 'ethiopian', 'egyptian', 'moroccan', 'algerian',
            'tunisian', 'cameroonian', 'ivorian', 'liberian', 'sierra', 'leonean', 'gambian', 'malian',
            'zambian', 'malawian', 'namibian', 'botswanan', 'congolese', 'angolan', 'mozambican', 'sudanese',
            'somali', 'beninese', 'togolese', 'burkinabe', 'guinean', 'gabonese', 'nigerien', 'british',
            'american', 'french', 'canadian', 'european', 'diasporan'];

        return in_array($w, $words, true) || in_array($w, $nationalities, true);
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
