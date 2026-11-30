<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\DiscoverPostCreatorsJob;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\CreatorDiscoveryService;
use Illuminate\Console\Command;

/**
 * Backfill creator discovery for posts that came in through the external API
 * (SEOJama) before discovery ran on API posts. Queues one
 * DiscoverPostCreatorsJob per post — each costs one OpenAI call.
 */
class DiscoverExternalPostCreators extends Command
{
    protected $signature = 'creators:discover-external
        {--apply : Queue discovery jobs. Without this flag the command only lists what it would process.}
        {--post= : Limit to a single post by ID}
        {--without-creators : Only posts that have no creators attached yet}
        {--limit= : Process at most this many posts (newest first)}';

    protected $description = 'Run creator discovery on posts created through the external API (e.g. SEOJama).';

    public function handle(CreatorDiscoveryService $discovery): int
    {
        $apply = (bool) $this->option('apply');

        if ($apply && ! $discovery->isEnabled()) {
            $this->error('Creator discovery is disabled (Content Calendar settings). Enable it first — jobs would no-op.');

            return self::FAILURE;
        }

        $authorId = User::where('email', config('services.blog_api.author_email'))->value('id');
        if ($authorId === null) {
            $this->warn('No API system user found — no external posts exist yet.');

            return self::SUCCESS;
        }

        $posts = Post::query()
            ->where('author_id', $authorId)
            ->when($this->option('post'), fn ($q, $id) => $q->whereKey((int) $id))
            ->when($this->option('without-creators'), fn ($q) => $q->doesntHave('creators'))
            ->latest()
            ->when($this->option('limit'), fn ($q, $limit) => $q->limit(max(1, (int) $limit)))
            ->get(['id', 'title']);

        if ($posts->isEmpty()) {
            $this->warn('No matching external posts.');

            return self::SUCCESS;
        }

        $this->info(sprintf('%s mode | %d external post(s)', $apply ? 'APPLY' : 'DRY-RUN', $posts->count()));

        foreach ($posts as $post) {
            $this->line(sprintf('  #%d  %s', $post->id, $post->title));

            if ($apply) {
                DiscoverPostCreatorsJob::dispatch($post->id);
            }
        }

        $this->info($apply
            ? "Queued {$posts->count()} discovery job(s). New creators land as 'pending' for review."
            : 'Dry run only. Re-run with --apply to queue discovery jobs.');

        return self::SUCCESS;
    }
}
