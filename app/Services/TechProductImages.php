<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TechProduct;
use Illuminate\Support\Facades\Http;

/**
 * Gives a showcase product a logo and one screenshot, both from its own website:
 * the icon the site publishes for itself, and a picture of its homepage.
 *
 * Never searches the web for images, and never touches a product that has an
 * owner or images of its own. Both come through public services (Google's site
 * icons and WordPress.com's page previews), so our server opens no unknown sites.
 */
class TechProductImages
{
    private const ICON_URL = 'https://t1.gstatic.com/faviconV2';

    private const CAPTURE_URL = 'https://s.wordpress.com/mshots/v1/';

    /** Smaller icons look blurred on the page; the first letter of the name looks better. */
    private const MIN_ICON_SIZE = 48;

    public function __construct(private TechProductDiscovery $discovery) {}

    public static function needsImages(TechProduct $product): bool
    {
        return $product->user_id === null
            && TechProductDiscovery::host($product->website_url) !== null
            && ($product->getMedia('logo')->isEmpty() || $product->getMedia('screenshots')->isEmpty());
    }

    public function addLogo(TechProduct $product): bool
    {
        if ($product->user_id !== null || $product->getMedia('logo')->isNotEmpty()) {
            return false;
        }

        $response = Http::timeout(20)->get(self::ICON_URL, [
            'client' => 'SOCIAL',
            'type' => 'FAVICON',
            'fallback_opts' => 'TYPE,SIZE,URL',
            'url' => 'https://'.parse_url((string) $product->website_url, PHP_URL_HOST),
            'size' => 256,
        ]);

        // A site without an icon gets a 404 with a generic globe in the body.
        [$width, $height] = $response->successful() ? (@getimagesizefromstring($response->body()) ?: [0, 0]) : [0, 0];
        if (min($width, $height) < self::MIN_ICON_SIZE) {
            return false;
        }

        return $this->attach($product, $response->body(), 'logo', "Logo: the icon on the product's own website, ".now()->format('j M Y').'.');
    }

    /** Returns false while the preview is still being made, so the caller can come back for it. */
    public function addScreenshot(TechProduct $product): bool
    {
        if ($product->user_id !== null || $product->getMedia('screenshots')->isNotEmpty()) {
            return true;
        }

        $response = Http::timeout(30)->withOptions(['allow_redirects' => false])
            ->get(self::CAPTURE_URL.rawurlencode((string) $product->website_url), ['w' => 1280, 'h' => 800]);

        if ($response->redirect()) {
            return false; // still being made
        }

        $image = $response->throw()->body();
        $verdict = $this->discovery->judgeHomepage($product->name, $image);

        if ($verdict === 'good') {
            $this->attach($product, $image, 'screenshots', 'Screenshot: homepage captured by us, '.now()->format('j M Y').'.');
        } elseif ($verdict === 'broken' && $product->status === 'pending') {
            // Keep it out of the ready list until an editor has opened the site.
            $product->update(['site_read_at' => null]);
        }

        return true;
    }

    private function attach(TechProduct $product, string $image, string $collection, string $source): bool
    {
        $mime = (@getimagesizefromstring($image) ?: [])['mime'] ?? '';
        $dataUrl = "data:{$mime};base64,".base64_encode($image);
        if (! TechProduct::isValidImage($dataUrl)) {
            return false;
        }

        $product->addImageFromBase64($dataUrl, $collection);
        $product->update(['image_source' => trim($product->image_source.' '.$source)]);

        return true;
    }
}
