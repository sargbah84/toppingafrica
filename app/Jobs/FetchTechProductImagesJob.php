<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\TechProduct;
use App\Services\TechProductImages;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Adds a logo and homepage screenshot to a showcase product, waiting while the screenshot is made. */
class FetchTechProductImagesJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public int $tries = 8;

    public int $maxExceptions = 2;

    public int $backoff = 60;

    public function __construct(public int $productId) {}

    public function handle(TechProductImages $images): void
    {
        $product = TechProduct::with('media')->find($this->productId);
        if (! $product || ! TechProductImages::needsImages($product)) {
            return;
        }

        $images->addLogo($product);

        // Without a preview after the last try, the product simply has no screenshot.
        if (! $images->addScreenshot($product) && $this->attempts() < $this->tries) {
            $this->release(20);
        }
    }
}
