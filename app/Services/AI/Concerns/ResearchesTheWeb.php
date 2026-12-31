<?php

declare(strict_types=1);

namespace App\Services\AI\Concerns;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/** Shared by the services that find things on the web and write listings from what the pages say. */
trait ResearchesTheWeb
{
    use TracksAiUsage;

    /**
     * One Perplexity request with a JSON answer. Throws when it fails, so the queued job retries.
     *
     * @return array<string, mixed>
     */
    private function ask(string $feature, string $prompt, array $schema, bool $search = true, ?string $image = null): array
    {
        $apiKey = config('services.perplexity.key') ?: throw new RuntimeException('PERPLEXITY_API_KEY is not configured.');
        $model = (string) config('blog.ai.providers.perplexity.model', 'sonar-pro');

        $response = Http::withToken($apiKey)->timeout(90)->post('https://api.perplexity.ai/chat/completions', [
            'model' => $model,
            'temperature' => 0.2,
            'max_tokens' => 2000,
            'disable_search' => ! $search,
            ...($search ? ['web_search_options' => ['search_context_size' => 'high']] : []),
            'messages' => [['role' => 'user', 'content' => $image === null ? $prompt : [
                ['type' => 'text', 'text' => $prompt],
                ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,'.base64_encode($image)]],
            ]]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['schema' => $schema]],
        ]);

        $this->trackUsage($response, 'perplexity', $model, $feature, $response->successful(), null,
            $response->successful() ? null : 'HTTP '.$response->status());

        $answer = json_decode((string) $response->json('choices.0.message.content'), true);

        if (! $response->successful() || ! is_array($answer)) {
            Log::error('AI web research request failed', ['feature' => $feature, 'status' => $response->status(), 'body' => mb_substr($response->body(), 0, 400)]);

            throw new RuntimeException('The AI search request failed (HTTP '.$response->status().').');
        }

        return $answer;
    }

    /** The website's text with its links, or '' when it can't be read. Read through Serper, so our server never opens unknown sites. */
    private function readWebsite(string $url): string
    {
        try {
            $response = $this->serper()->post('https://scrape.serper.dev', ['url' => $url, 'includeMarkdown' => true]);

            return $response->successful() ? trim((string) ($response->json('markdown') ?: $response->json('text'))) : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** @return array<int, array{title: string, link: string, snippet: string}> */
    private function searchResults(string $query): array
    {
        $response = $this->serper()->post('https://google.serper.dev/search', ['q' => $query, 'num' => 8]);

        return collect($response->successful() ? (array) $response->json('organic') : [])
            ->reject(fn ($item) => str_contains((string) ($item['link'] ?? ''), 'toppingafrica'))
            ->map(fn ($item) => [
                'title' => (string) ($item['title'] ?? ''),
                'link' => (string) ($item['link'] ?? ''),
                'snippet' => (string) ($item['snippet'] ?? ''),
            ])->values()->all();
    }

    private function serper(): PendingRequest
    {
        return Http::withHeaders(['X-API-KEY' => (string) config('services.serper.api_key')])->timeout(30);
    }

    /** The allowed value matching the answer, ignoring case, or ''. */
    private function pick(mixed $answer, array $allowed): string
    {
        $answer = is_string($answer) ? Str::lower(trim($answer)) : '';

        return (string) collect($allowed)->first(fn (string $value) => Str::lower($value) === $answer, '');
    }

    private function plain(string $text): string
    {
        $text = (string) preg_replace(['/\[\d+\]/', '/\*\*?/', "/\n{3,}/"], ['', '', "\n\n"], strip_tags($text));

        return mb_substr(trim($text), 0, 5000);
    }

    private function shorten(string $text, int $max): string
    {
        return Str::limit($this->plain($text), $max - 1, '…', preserveWords: true);
    }
}
