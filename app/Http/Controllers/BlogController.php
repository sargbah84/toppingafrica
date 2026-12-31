<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Creator;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Services\Blog\PostViewTracker;
use App\Services\ContentShortcodeParser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        // Hero fill chain (each tier tops up unfilled slots from the previous):
        //   0. Editor pins (capped below the slot count so the hero can never
        //      go fully manual and stale)
        //   1. Featured posts published within the recency window
        //   2. Recent posts attached to a creator with a real profile (bio + image)
        //   3. Newest published posts (always fills any remainder)
        // Keeps the hero fresh and creator-led even when nothing is flagged
        // as featured. Pins ignore the recency window — that window exists to
        // stop stale posts drifting in on their own, not to override an
        // editor's deliberate choice; `pinned_until` is what ages a pin out.
        $slots = (int) config('blog.hero.slots', 3);
        $recencyDays = (int) config('blog.hero.recency_days', 30);

        $heroPost = $this->pinnedFor('hero', fn ($q) => $q
            ->with('author', 'categories', 'media')
            ->latest('published_at'));

        if ($heroPost->count() < $slots) {
            $heroFeatured = Post::published()
                ->featured()
                ->whereNotIn('id', $heroPost->pluck('id'))
                ->where('published_at', '>=', now()->subDays($recencyDays))
                ->with('author', 'categories', 'media')
                ->latest('published_at')
                ->take($slots - $heroPost->count())
                ->get();

            $heroPost = $heroPost->concat($heroFeatured);
        }

        if ($heroPost->count() < $slots) {
            $creatorBacked = Post::published()
                ->whereNotIn('id', $heroPost->pluck('id'))
                ->where('published_at', '>=', now()->subDays($recencyDays))
                ->whereHas('creators', fn ($q) => $q
                    ->whereNotNull('bio')->where('bio', '!=', '')
                    ->whereNotNull('profile_image_url')->where('profile_image_url', '!=', ''))
                ->with('author', 'categories', 'media')
                ->latest('published_at')
                ->take($slots - $heroPost->count())
                ->get();

            $heroPost = $heroPost->concat($creatorBacked);
        }

        if ($heroPost->count() < $slots) {
            $fillers = Post::published()
                ->whereNotIn('id', $heroPost->pluck('id'))
                ->with('author', 'categories', 'media')
                ->latest('published_at')
                ->take($slots - $heroPost->count())
                ->get();

            $heroPost = $heroPost->concat($fillers);
        }

        // Most Popular + Trending: editor pins first, then ranked by views from
        // the past 7 days. Pull 5 total, then split: top 2 → Most Popular,
        // next 3 → Trending. Pins only ever occupy the Most Popular slots, so
        // an organic post displaced from Most Popular slides down to Trending
        // rather than falling off the page.
        $pinnedPopular = $this->pinnedFor('most_popular', fn ($q) => $q
            ->with('author', 'categories', 'media')
            ->latest('published_at'));

        $weeklyPopular = $this->rankedPosts('popular', $pinnedPopular, fn () => Post::published()
            ->whereNotIn('id', $pinnedPopular->pluck('id'))
            ->withCount(['views as weekly_views_count' => fn ($q) => $q->where('viewed_at', '>=', now()->subWeek())])
            ->orderByDesc('weekly_views_count')
            ->latest('published_at')
            ->take(5 - $pinnedPopular->count()));

        $popularRail = $pinnedPopular->concat($weeklyPopular);
        $mostPopular = $popularRail->take(2);
        $trending = $popularRail->slice(2, 3)->values();

        // Featured Videos: top 4 from "Music Videos" or "Featured Videos" categories
        // by views in the past 7 days, tiebreaking by newest published first.
        $pinnedVideos = $this->pinnedFor('featured_videos', fn ($q) => $q
            ->with('author', 'categories', 'media')
            ->latest('published_at'));

        $featuredVideos = $pinnedVideos->concat(
            $this->rankedPosts('videos', $pinnedVideos, fn () => Post::published()
                ->whereNotIn('id', $pinnedVideos->pluck('id'))
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', [3, 27]))
                ->withCount(['views as weekly_views_count' => fn ($q) => $q->where('viewed_at', '>=', now()->subWeek())])
                ->orderByDesc('weekly_views_count')
                ->latest('published_at')
                ->take(4 - $pinnedVideos->count()))
        );

        // Movies + TV posts for "Explore What's On TV": 1 main card on the
        // left plus 6 stacked small cards on the right, ranked by views in
        // the past 7 days with newest-published as the tiebreak. The right
        // column needs 6 to visually match the taller left card (image +
        // excerpt). Loosen by views; final order is recency-biased.
        $pinnedTv = $this->pinnedFor('tv', fn ($q) => $q
            ->with('author', 'categories', 'media')
            ->latest('published_at'));

        $tvPosts = $pinnedTv->concat(
            $this->rankedPosts('tv', $pinnedTv, fn () => Post::published()
                ->whereNotIn('id', $pinnedTv->pluck('id'))
                ->whereHas('categories', fn ($q) => $q->where('categories.id', 4))
                ->withCount(['views as weekly_views_count' => fn ($q) => $q->where('viewed_at', '>=', now()->subWeek())])
                ->orderByDesc('weekly_views_count')
                ->latest('published_at')
                ->take(7 - $pinnedTv->count()))
        );

        // Latest Stories (skip featured ones)
        $latestStories = Post::published()
            ->with('author', 'categories', 'media')
            ->latest('published_at')
            ->take(5)
            ->get();

        // Editor's Picked: pins first, then featured posts, excluding whatever
        // the hero actually took (rather than assuming it took the newest 3 —
        // hero pins can come from outside that set).
        $pinnedPicks = $this->pinnedFor('editors_picked', fn ($q) => $q
            ->with('categories', 'media')
            ->latest('published_at'));

        $editorsPicked = $pinnedPicks->concat(
            Post::published()
                ->featured()
                ->whereNotIn('id', $pinnedPicks->pluck('id')->concat($heroPost->pluck('id')))
                ->with('categories', 'media')
                ->latest('published_at')
                ->take(5 - $pinnedPicks->count())
                ->get()
        );

        $categories = Category::active()
            ->ordered()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        // Creators carousel — only show creators with a profile image
        $creators = Creator::published()
            ->where(function ($query) {
                $query->whereHas('media', fn ($q) => $q->where('collection_name', 'profile_image'))
                    ->orWhere('profile_image_url', '!=', '');
            })
            ->with('media')
            ->inRandomOrder()
            ->take(24)
            ->get();

        // Top creators widget — by page views this week, only with profile images.
        // Aliased to weekly_views_count to avoid colliding with the historical
        // creators.views_count column (now removed) and any future denormalization.
        // Ranking is cached like the post rails; the creators themselves are
        // re-read so a creator unpublished mid-window drops out immediately.
        $topCreatorIds = Cache::remember('home.ranked.top_creators', now()->addMinutes(10), fn () => Creator::published()
            ->where(function ($query) {
                $query->whereHas('media', fn ($q) => $q->where('collection_name', 'profile_image'))
                    ->orWhere('profile_image_url', '!=', '');
            })
            ->withCount(['views as weekly_views_count' => fn ($q) => $q->where('viewed_at', '>=', now()->startOfWeek())])
            ->orderByDesc('weekly_views_count')
            ->take(5)
            ->get()
            ->modelKeys());

        $topCreators = Creator::published()
            ->whereIn('id', $topCreatorIds)
            ->with('media')
            ->get()
            ->sortBy(fn ($creator) => array_search($creator->id, $topCreatorIds))
            ->values();

        return view('blog.index', compact(
            'heroPost', 'mostPopular', 'trending', 'featuredVideos',
            'tvPosts', 'latestStories', 'editorsPicked', 'categories', 'creators', 'topCreators'
        ));
    }

    /**
     * Published posts an editor has pinned to a curated homepage rail, capped
     * at that rail's configured slot count so a pin can never crowd out the
     * whole section. `$shape` applies the eager loads and ordering the calling
     * rail needs. Unknown sections yield an empty collection, so the rail
     * silently falls back to its organic query.
     */
    /**
     * Homepage rails ranked by weekly views. Counting views per post scans the
     * views table, so only the ranked IDs are cached (keyed on the pins they
     * were ranked around); the posts are re-read every request, still scoped
     * to published, so an unpublished post drops out immediately.
     */
    private function rankedPosts(string $rail, Collection $pinned, \Closure $rank): Collection
    {
        $key = "home.ranked.{$rail}.".md5(implode(',', $pinned->modelKeys()));
        $ids = Cache::remember($key, now()->addMinutes(10), fn () => $rank()->get()->modelKeys());

        if ($ids === []) {
            return new Collection;
        }

        return Post::published()
            ->whereIn('id', $ids)
            ->with('author', 'categories', 'media')
            ->get()
            ->sortBy(fn (Post $post) => array_search($post->id, $ids))
            ->values();
    }

    private function pinnedFor(string $section, ?\Closure $shape = null): Collection
    {
        $slots = (int) config("blog.pinned_sections.{$section}.slots", 0);

        if ($slots < 1) {
            return Post::query()->whereRaw('1 = 0')->get();
        }

        $query = Post::published()->pinnedTo($section);

        if ($shape) {
            $shape($query);
        }

        return $query->take($slots)->get();
    }

    public function show(Request $request, string $slug): View|Response|RedirectResponse
    {
        // Check for a published page first (or draft with preview token)
        $page = Page::where('slug', $slug)->first();
        if ($page) {
            // The team can browse the tech showcase (and its filters) before it opens.
            $teamPreview = $page->isTechTemplate() && TechProductController::canPreview($request->user());

            if (! $page->isPublished() && ! $request->hasValidSignature() && ! $teamPreview) {
                abort(404);
            }

            if ($page->isBlogTemplate()) {
                return $this->renderBlogPage($page, $request);
            }

            if ($page->isReleasesTemplate()) {
                return app(ReleaseController::class)->index($page, $request);
            }

            if ($page->isCreatorsTemplate()) {
                return $this->renderCreatorsPage($page, $request);
            }

            if ($page->isTechTemplate()) {
                return app(TechProductController::class)->index($page, $request);
            }

            if ($page->isPromoteTemplate()) {
                return app(PromotionController::class)->index($page);
            }

            return view('blog.page', compact('page'));
        }

        $post = Post::where('slug', $slug)
            ->with('author', 'categories', 'tags')
            ->withCount('views')
            ->first();

        if (! $post) {
            $target = config('blog.page_aliases')[$slug] ?? null;
            abort_unless($target && Page::where('slug', $target)->first()?->isPublished(), 404);

            return redirect()->route('blog.show', $target, 301);
        }

        // Unpublished posts open as a preview for their author and the team
        // (or via a signed link); everyone else gets a 404.
        $isPreview = ! $post->isPublished();
        if ($isPreview && ! $request->hasValidSignature() && ! $post->canBePreviewedBy($request->user())) {
            abort(404);
        }

        if (! $isPreview) {
            app(PostViewTracker::class)->track($post, $request);
        }

        $relatedPosts = Post::published()
            ->where('id', '!=', $post->id)
            ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $post->categories->pluck('id')))
            ->with('author', 'categories')
            ->latest('published_at')
            ->take(config('blog.related_posts_count', 3))
            ->get();

        $categories = Category::active()->ordered()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        // Parse shortcodes (e.g. [poll:slug]) in article content
        if ($post->post_type === 'article') {
            $post->content = app(ContentShortcodeParser::class)->parse($post->content);
        }

        // Type, date and link of a creator's release
        $release = $post->is_contributed && $post->submission?->isRelease() ? $post->submission : null;
        $byline = $post->byline;

        // Sidebar data
        $popularPosts = Post::published()
            ->where('id', '!=', $post->id)
            ->with('categories')
            ->popular()
            ->take(5)
            ->get();

        $topCreators = Creator::published()
            ->withCount(['views as weekly_views_count' => fn ($q) => $q->where('viewed_at', '>=', now()->startOfWeek())])
            ->orderByDesc('weekly_views_count')
            ->take(5)
            ->get();

        $view = view('blog.show', compact('post', 'relatedPosts', 'categories', 'popularPosts', 'topCreators', 'isPreview', 'release', 'byline'));

        if (! $isPreview) {
            return $view;
        }

        // Keep previews out of search engines and shared caches.
        return response($view)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }

    public function category(string $slug): View|RedirectResponse
    {
        $category = Category::where('slug', $slug)->active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->first();

        if (! $category) {
            $target = config('blog.category_aliases')[$slug] ?? null;
            abort_unless($target && Category::where('slug', $target)->active()->exists(), 404);

            return redirect()->route('blog.category', $target, 301);
        }

        $posts = Post::published()
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $category->id))
            ->with('author', 'categories')
            ->latest('published_at')
            ->paginate(config('blog.per_page', 12));

        $categories = Category::active()->ordered()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        return view('blog.category', compact('category', 'posts', 'categories'));
    }

    public function tag(string $slug): View
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $posts = Post::published()
            ->whereHas('tags', fn ($q) => $q->where('tags.id', $tag->id))
            ->with('author', 'categories')
            ->latest('published_at')
            ->paginate(config('blog.per_page', 12));

        $categories = Category::active()->ordered()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        return view('blog.tag', compact('tag', 'posts', 'categories'));
    }

    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['creators' => [], 'posts' => []]);
        }

        $creators = Creator::query()
            ->where(fn ($query) => $query->where('status', 'published')->orWhere('status', 'claimed'))
            ->search($q)
            ->orderByDesc('follower_count')
            ->limit(5)
            ->get(['id', 'name', 'slug', 'category', 'country', 'profile_image_url', 'follower_count'])
            ->map(fn ($c) => [
                'name' => $c->name,
                'slug' => $c->slug,
                'category' => $c->category,
                'country' => $c->country,
                'image' => $c->profile_image_url,
                'initials' => $c->initials,
                'url' => route('creators.show', $c->slug),
            ]);

        $posts = Post::published()
            ->search($q)
            ->with('author')
            ->latest('published_at')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'excerpt', 'featured_image', 'published_at', 'author_id', 'is_contributed'])
            ->map(fn ($p) => [
                'title' => $p->title,
                'excerpt' => Str::limit(strip_tags((string) $p->excerpt), 90),
                'author' => $p->byline['name'] ?? null,
                'image' => $p->featured_image_thumbnail,
                'url' => url('/'.$p->slug),
            ]);

        return response()->json(['creators' => $creators, 'posts' => $posts]);
    }

    public function search(Request $request): View
    {
        $query = $request->input('q', '');

        $posts = $query
            ? Post::published()->search($query)->with('author', 'categories')->latest('published_at')->paginate(config('blog.per_page', 12))->withQueryString()
            : collect();

        // Creators are a second, independent result set — cap at 12 since they
        // share the search page with paginated posts. Visibility filter matches
        // the public directory: published + claimed (not pending/rejected).
        $creators = $query
            ? Creator::query()
                ->where(fn ($q) => $q->where('status', 'published')->orWhere('status', 'claimed'))
                ->search($query)
                ->orderByDesc('follower_count')
                ->limit(12)
                ->get()
            : collect();

        $categories = Category::active()->ordered()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();

        return view('blog.search', compact('query', 'posts', 'creators', 'categories'));
    }

    public function feed(): Response
    {
        $posts = Post::published()
            ->with('author', 'categories')
            ->latest('published_at')
            ->take(20)
            ->get();

        $content = view('blog.feed', compact('posts'))->render();

        return response($content, 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    private function renderBlogPage(Page $page, Request $request): View
    {
        $query = Post::published()
            ->with('author', 'categories')
            ->latest('published_at');

        if ($page->linked_category_id) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $page->linked_category_id));
        } elseif ($page->linked_tag_id) {
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $page->linked_tag_id));
        }

        $posts = $query->paginate(config('blog.posts_per_page', 12));

        return view('blog.page-blog', compact('page', 'posts'));
    }

    private function renderCreatorsPage(Page $page, Request $request): View
    {
        // Reuse the existing creator directory query (previously in
        // CreatorController::index) so the listing keeps its filter UI.
        $query = Creator::with('socialLinks')
            ->where(function ($q) {
                $q->where('status', 'published')->orWhere('status', 'claimed');
            });

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($country = $request->query('country')) {
            $query->where('country', $country);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        // Always randomize so niches and countries are mixed within the result set.
        // Seed is stable per-day so pagination stays consistent while a user is browsing.
        $seed = (int) ($request->query('seed') ?: now()->format('Ymd'));
        $query->inRandomOrder($seed);

        $creators = $query->paginate(24)->withQueryString();

        $categories = Creator::where(function ($q) {
            $q->where('status', 'published')->orWhere('status', 'claimed');
        })
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        $countries = Creator::where(function ($q) {
            $q->where('status', 'published')->orWhere('status', 'claimed');
        })
            ->distinct()
            ->pluck('country')
            ->sort()
            ->values();

        return view('creators.index', compact('page', 'creators', 'categories', 'countries'));
    }
}
