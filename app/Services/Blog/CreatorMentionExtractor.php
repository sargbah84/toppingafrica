<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Services\AI\Concerns\TracksAiUsage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pulls the list of real, named creators/public figures out of an article we
 * did NOT generate ourselves (e.g. posts pushed in through the external API).
 *
 * Our own generators return `mentioned_creators` as part of the generation
 * response; externally-written articles arrive as finished HTML, so this is
 * the extraction step that produces the same shape. Junk filtering, dedup and
 * creation all stay in CreatorDiscoveryService — this only enforces shape.
 */
final class CreatorMentionExtractor
{
    use TracksAiUsage;

    /**
     * @return array<int, array{name: string, category: ?string, country: ?string}>
     */
    public function extract(string $title, string $contentHtml): array
    {
        $body = Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($contentHtml))), 8000);
        if ($body === '') {
            return [];
        }

        $apiKey = config('blog.ai.providers.openai.api_key');
        $model = config('blog.ai.providers.openai.model', 'gpt-4o');

        if (empty($apiKey)) {
            throw new \RuntimeException('OpenAI API key is not configured.');
        }

        $startTime = microtime(true);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(60)->post('https://api.openai.com/v1/chat/completions', [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an editor for Topping Africa, an African news and magazine website. You identify the real people an article is about. Return JSON only.',
                ],
                [
                    'role' => 'user',
                    'content' => $this->prompt($title, $body),
                ],
            ],
            'max_tokens' => 400,
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
        ]);

        $durationMs = (int) ((microtime(true) - $startTime) * 1000);

        if (! $response->successful()) {
            $this->trackUsage($response, 'openai', $model, 'creator-extraction', false, $durationMs, $response->body());
            Log::error('CreatorMentionExtractor: OpenAI request failed', ['status' => $response->status()]);

            throw new \RuntimeException('Failed to extract creator mentions.');
        }

        $this->trackUsage($response, 'openai', $model, 'creator-extraction', true, $durationMs);

        $data = json_decode((string) $response->json('choices.0.message.content'), true);

        return self::normalize(is_array($data) ? ($data['mentioned_creators'] ?? []) : []);
    }

    /**
     * @return array<int, array{name: string, category: ?string, country: ?string, known_for: ?string}>
     */
    public static function normalize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $row) {
            if (is_string($row)) {
                $row = ['name' => $row];
            }
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $out[] = [
                'name' => $name,
                'category' => isset($row['category']) ? (trim((string) $row['category']) ?: null) : null,
                'country' => isset($row['country']) ? (trim((string) $row['country']) ?: null) : null,
                'known_for' => isset($row['known_for']) ? (mb_substr(trim((string) $row['known_for']), 0, 80) ?: null) : null,
            ];
        }

        return $out;
    }

    private function prompt(string $title, string $body): string
    {
        return <<<PROMPT
List the real, named creators and public figures this article references.

Title: {$title}
Content: {$body}

Rules:
- Include ONLY real African or African-diaspora people (musicians, content creators, influencers, founders, entrepreneurs, athletes, actors, artists) referenced BY FULL NAME in the article. Leave out non-African celebrities and historical/political figures.
- Use the single name they are best known by (e.g. "Khaby Lame", not "khaby" or "the creator"). No brackets, aliases or titles: "Sabinus", not "Sabinus (Mr Funny)"; "Aproko Doctor", not "Aproko Doctor (Dr Chinonso Egemba)".
- Do NOT include companies, brands, organizations, places, generic roles, or common words.
- Do NOT invent people who are not in the article.
- Include a person ONLY if you independently recognize them as a real, publicly known figure from your own knowledge. The article itself is NOT proof they exist: externally written articles sometimes contain fictional, composite, or illustrative people (e.g. example founders, case-study personas, "meet Amina, a trader in Lagos"). If you do not recognize the person, leave them out.
- category: one of music|tech|film|sports|fashion|comedy|business|other
- country: their country if stated or well known, otherwise null
- known_for: 2-5 words from the article on what they are known for, e.g. "Nollywood actress" or "founder of Paystack"
- Return [] if there are none.

Return JSON: {"mentioned_creators": [{"name": "Full Name", "category": "music", "country": "Nigeria", "known_for": "Afrobeats singer"}]}
PROMPT;
    }
}
