<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Creator;
use App\Models\CreatorCandidate;
use App\Models\Post;
use App\Services\Blog\CreatorDiscoveryService;
use App\Services\Blog\CreatorMentionExtractor;
use App\Services\Blog\CreatorWebVerifier;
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

    public function handle(
        CreatorMentionExtractor $extractor,
        CreatorDiscoveryService $discovery,
        CreatorWebVerifier $verifier,
    ): void {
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

        // Existing creators attach as-is. Unknown names must prove they're a
        // real person on the open web — external articles contain invented
        // example people the AI can't tell apart from real ones.
        // A failed check isn't proof someone is fake (low-profile founders and
        // musicians often fail), so plausible rejected names go to the admin
        // review list (Creators → Rejected Names) instead of being dropped.
        $plainBody = strip_tags($content);
        $mentioned = array_values(array_filter(
            $mentioned,
            function (array $row) use ($verifier, $discovery, $post, $plainBody): bool {
                if ($discovery->findExisting($row['name']) !== null) {
                    return true;
                }
                // Deleted/dismissed by an editor: skip without a web search.
                if (CreatorCandidate::isDismissed($row['name'])) {
                    return false;
                }
                if ($verifier->verify($row['name'], $row['known_for'] ?? null)) {
                    return true;
                }

                if ($discovery->isValidName($row['name'], $plainBody)) {
                    CreatorCandidate::record($row, $post->id);
                }

                return false;
            },
        ));

        $creatorIds = $discovery->discover($mentioned, $content);

        if ($creatorIds !== []) {
            $post->creators()->syncWithoutDetaching($creatorIds);
        }
    }
}
