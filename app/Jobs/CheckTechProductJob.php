<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\TechProductDiscovery;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Checks one suggested product against the showcase rules and saves the result. */
class CheckTechProductJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $timeout = 180;

    public int $tries = 3;

    public array $backoff = [30, 90];

    /** @param  array{name: string, website_url: string, country: string, founders?: string}  $candidate */
    public function __construct(public array $candidate, public string $category) {}

    public function handle(TechProductDiscovery $discovery): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $product = $discovery->check($this->candidate, $this->category);

        if ($product?->status === 'pending') {
            FetchTechProductImagesJob::dispatch($product->id)->onQueue($this->queue);
        }
    }
}
