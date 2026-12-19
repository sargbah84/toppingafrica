<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\TechProduct;
use App\Models\User;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    public function index(): Response
    {
        $posts = Post::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->get();

        $categories = Category::where('is_active', true)
            ->ordered()
            ->get();

        $tags = Tag::whereHas('posts', function ($query): void {
            $query->where('status', 'published')
                ->where('published_at', '<=', now());
        })->get();

        // CMS pages, minus any slug a landing page route now serves
        // (e.g. the old "contributors" page) so no URL is listed twice.
        $pages = Page::published()
            ->whereNotIn('slug', array_keys(config('landing-pages', [])))
            ->orderBy('slug')
            ->get(['slug', 'template', 'updated_at']);

        // Public contributor bio pages.
        $contributors = User::whereHas('contributorApplications', fn ($q) => $q->whereIn('status', ['approved', 'revoked']))
            ->get()
            ->filter(fn (User $user) => $user->hasContributorProfile());

        // Showcase products, once the showcase page is open.
        $techProducts = $pages->contains('template', 'tech')
            ? TechProduct::published()->orderBy('slug')->get(['slug', 'updated_at'])
            : collect();

        $content = view('sitemap.index', [
            'pages' => $pages,
            'contributors' => $contributors,
            'techProducts' => $techProducts,
            'posts' => $posts,
            'categories' => $categories,
            'tags' => $tags,
        ])->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml');
    }
}
