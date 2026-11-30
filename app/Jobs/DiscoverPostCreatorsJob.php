<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Post;
use App\Services\Blog\CreatorDiscoveryService;
use App\Services\Blog\CreatorMentionExtractor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Creator discovery for posts we didn't generate (external API / SEOJama).
 *
 * Internal generation gets `mentioned_creators` straight from the AI response;
 * external posts arrive as finished HTML, so we extract the names first, then
 * run them through the exact same CreatorDiscoveryService (name guard, slug
 * dedup, pending status, background enrichment, admin toggle).
 *
 * Attaches with syncWithoutDetaching so creators an editor added by hand are
 * never removed. Safe to re-run: discovery dedups on slug and the attach is
 * idempotent.
 */
class DiscoverPostCreatorsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public int $tries = 2;

    public function __construct(
        public int $postId,
    ) {}

    public function handle(CreatorMentionExtractor $extractor, CreatorDiscoveryService $discovery): void
    {
        // Check before spending an AI call — the admin toggle may be off.
        if (! $discovery->isEnabled()) {
            return;
        }

        $post = Post::find($this->postId);
        if ($post === null) {
            return;
        }

        $content = (string) ($post->content ?? '');

        try {
            $mentioned = $extractor->extract((string) $post->title, $content);
        } catch (\Throwable $e) {
            Log::error('DiscoverPostCreatorsJob: extraction failed', [
                'post_id' => $this->postId,
                'error' => $e->getMessage(),
            ]);

            throw $e; // let the queue retry per $tries
        }

        $creatorIds = $discovery->discover($mentioned, $content);

        if ($creatorIds !== []) {
            $post->creators()->syncWithoutDetaching($creatorIds);
        }
    }
}
