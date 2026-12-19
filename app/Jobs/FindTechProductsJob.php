<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\TechProductDiscovery;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Searches one showcase category, then queues a check for every product it suggests. */
class FindTechProductsJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $timeout = 300;

    public int $tries = 3;

    public array $backoff = [30, 90];

    public function __construct(public string $category, public ?string $country = null) {}

    public function handle(TechProductDiscovery $discovery): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $checks = array_map(
            fn (array $candidate) => new CheckTechProductJob($candidate, $this->category),
            $discovery->suggest($this->category, $this->country),
        );

        if ($checks !== []) {
            $this->batch()?->add($checks);
        }
    }
}
