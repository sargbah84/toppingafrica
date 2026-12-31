<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Models\TechProduct;
use App\Models\TechProductClaim;
use App\Models\User;
use App\Models\View as PageView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Unified frontend dashboard for non-admin users.
 *
 * Every non-staff role (creator, regular, author, editor, future roles)
 * lands here after login. The landing page branches by role to show the
 * most useful content for that user:
 *
 *   - creator  → their claimed profile cards, stats and next steps
 *   - anything else → their Recently Viewed + Comments history, inline
 *
 * Admin/staff users continue to go to /admin via the login redirect.
 * This controller is not for them.
 *
 * Under the single-role rule (see memory: single-role rule) every user
 * has exactly one role, so there's no multi-role ambiguity when deciding
 * which branch to render.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $creators = collect();
        if ($user->hasRole('creator')) {
            $creators = $user->claimedCreators()
                ->with('socialLinks')
                ->withCount('views')
                ->orderBy('name')
                ->get();
        }

        return view('dashboard.index', [
            'user' => $user,
            'creators' => $creators,
            'overview' => $creators->isEmpty() ? null : $this->creatorOverview($user, $creators),
            'techProducts' => TechProduct::with('media')->where('user_id', $user->id)->orderBy('name')->get(),
            'techClaims' => TechProductClaim::with('product')->where('user_id', $user->id)->where('status', 'pending')->get(),
            // A submitted profile still in review (the owner isn't a creator until it's approved).
            'profileInReview' => $user->claimedCreators()->whereIn('status', ['pending', 'changes_requested'])->latest()->first(),
        ]);
    }

    /**
     * Numbers and next steps across all of the creator's pages.
     *
     * @param  Collection<int, Creator>  $creators
     * @return array<string, mixed>
     */
    private function creatorOverview(User $user, Collection $creators): array
    {
        $ids = $creators->modelKeys();
        $views = fn () => PageView::where('viewable_type', (new Creator)->getMorphClass())->whereIn('viewable_id', $ids);
        $stories = Post::published()->whereHas('creators', fn ($q) => $q->whereIn('creators.id', $ids));

        $todo = [];
        foreach ($creators as $creator) {
            $for = $creators->count() > 1 ? " ({$creator->name})" : '';
            $url = route('creators.claim.edit-as-owner', ['creatorId' => $creator->id]);

            foreach ([
                'Add a profile photo' => blank($creator->profile_image_url),
                'Write a longer bio' => mb_strlen(strip_tags((string) $creator->bio)) < 150,
                'Add your social links' => $creator->socialLinks->isEmpty(),
            ] as $label => $missing) {
                if ($missing) {
                    $todo[] = ['label' => $label.$for, 'url' => $url];
                }
            }
        }

        $submissions = $user->creatorSubmissions()->with('post')->latest()->get();

        return [
            'views' => $views()->where('viewed_at', '>=', now()->subDays(30))->count(),
            'previousViews' => $views()->where('viewed_at', '>=', now()->subDays(60))->where('viewed_at', '<', now()->subDays(30))->count(),
            'followers' => $creators->loadCount('followers')->sum(fn (Creator $c) => (int) $c->getAttributes()['followers_count']),
            'storyCount' => (clone $stories)->count(),
            'stories' => $stories->latest('published_at')->take(3)->get(),
            'submissionsLeft' => CreatorSubmission::remainingThisMonth($user),
            'submissionLimit' => CreatorSubmission::monthlyLimit($user),
            'submissions' => $submissions->take(3),
            'canBoost' => $submissions->contains(fn (CreatorSubmission $s) => $s->isPublished()),
            'live' => $creators->where('status', 'published')->values(),
            'todo' => $todo,
        ];
    }

    /** Free perks for creators. Everyone else goes back to their dashboard. */
    public function perks(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user->hasRole('creator')) {
            return redirect()->route('dashboard');
        }

        return view('dashboard.perks', [
            'featured' => config('perks.featured'),
            'tools' => config('perks.tools'),
            'creators' => CreatorSubmission::eligibleCreators($user),
            'submissionLimit' => CreatorSubmission::monthlyLimit($user),
            'submissionsLeft' => CreatorSubmission::remainingThisMonth($user),
        ]);
    }

    /**
     * Account settings — name/email/avatar/bio, password change, and
     * delete account. Embeds the existing Breeze Livewire forms inside
     * the dashboard layout with sidebar.
     *
     * Replaces the old /my-account/profile URL (which now 301-redirects
     * here).
     */
    public function settings(): View
    {
        return view('dashboard.settings', [
            'user' => auth()->user(),
        ]);
    }
}
