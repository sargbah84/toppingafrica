<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\OpportunityDiscovery;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Searches for one type of opportunity, then queues a check for each suggestion. */
class FindOpportunitiesJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $timeout = 300;

    public int $tries = 3;

    public array $backoff = [30, 90];

    public function __construct(public string $type, public ?string $country = null) {}

    public function handle(OpportunityDiscovery $discovery): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $checks = array_map(
            fn (array $candidate) => new CheckOpportunityJob($candidate, $this->type),
            $discovery->suggest($this->type, $this->country),
        );

        if ($checks !== []) {
            $this->batch()?->add($checks);
        }
    }
}
