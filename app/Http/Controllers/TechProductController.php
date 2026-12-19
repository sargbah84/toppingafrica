<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\TechProduct;
use App\Models\User;
use App\Services\ViewTracker;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechProductController extends Controller
{
    /** The showcase page; reached through the CMS page that uses the `tech` template. */
    public function index(Page $page, Request $request): View
    {
        $filters = collect(['search', 'category', 'country', 'type'])
            ->mapWithKeys(fn ($key) => [$key => is_string($request->query($key)) ? trim($request->query($key)) : ''])
            ->all();

        $products = TechProduct::published()
            ->with('media')
            ->when($filters['search'] !== '', fn ($q) => $q->search($filters['search']))
            ->when($filters['category'] !== '', fn ($q) => $q->where('category', $filters['category']))
            ->when($filters['country'] !== '', fn ($q) => $q->where('country', $filters['country']))
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        $usedTypes = TechProduct::published()->distinct()->pluck('type')->all();

        return view('tech.index', [
            'page' => $page,
            'products' => $products,
            'filters' => $filters,
            'categories' => TechProduct::published()->distinct()->orderBy('category')->pluck('category'),
            'countries' => TechProduct::published()->distinct()->orderBy('country')->pluck('country'),
            'types' => array_intersect_key(config('tech-showcase.types'), array_flip($usedTypes)),
        ]);
    }

    public function show(string $slug, Request $request): View
    {
        $product = TechProduct::with('media')->where('slug', $slug)->firstOrFail();
        $page = Page::where('template', 'tech')->first();
        $isLive = $product->isPublished() && $page?->isPublished();

        // Until the showcase opens, and for unpublished products, only the team can look.
        abort_unless($isLive || self::canPreview($request->user()), 404);

        if ($isLive) {
            app(ViewTracker::class)->track($product, $request);
        }

        return view('tech.show', [
            'product' => $product,
            'page' => $page,
            'isLive' => $isLive,
            'related' => TechProduct::published()
                ->with('media')
                ->whereKeyNot($product->id)
                ->where('category', $product->category)
                ->latest('published_at')
                ->take(4)
                ->get(),
        ]);
    }

    public static function canPreview(?User $user): bool
    {
        return (bool) ($user?->is_staff || $user?->is_super_admin);
    }
}
