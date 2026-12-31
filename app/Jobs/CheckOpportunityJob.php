<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\OpportunityDiscovery;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reads one suggested opportunity's page and saves it for an editor, or dismisses it. */
class CheckOpportunityJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $timeout = 180;

    public int $tries = 3;

    public array $backoff = [30, 90];

    /** @param  array{title: string, organizer: string, apply_url: string}  $candidate */
    public function __construct(public array $candidate, public string $type) {}

    public function handle(OpportunityDiscovery $discovery): void
    {
        if (! $this->batch()?->cancelled()) {
            $discovery->check($this->candidate, $this->type);
        }
    }
}
