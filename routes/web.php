<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContributorApplicationController;
use App\Http\Controllers\ContributorProfileController;
use App\Http\Controllers\CreatorClaimController;
use App\Http\Controllers\CreatorController;
use App\Http\Controllers\CreatorSubmissionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SponsoredArticleController;
use App\Http\Controllers\TechProductClaimController;
use App\Http\Controllers\TechProductController;
use App\Livewire\EditOwnedTechProduct;
use App\Livewire\SubmitCreatorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public blog routes
Route::get('/', [BlogController::class, 'index'])->name('home');
Route::get('/search', [BlogController::class, 'search'])->name('blog.search');
Route::get('/search/suggest', [BlogController::class, 'suggest'])->name('blog.suggest');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/feed', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/tag/{slug}', [BlogController::class, 'tag'])->name('blog.tag');

// Built-in section pages (Releases, Creators) are now CMS pages backed by
// templates. The catch-all `/{slug}` route at the bottom of this file
// dispatches them to BlogController::show.
//
// We keep the legacy route name alive as a redirect so every internal call
// to route('creators.index') (sitemap, schema markup,
// homepage carousel, footer, etc.) automatically follows the canonical slug
// the admin has chosen — even after a slug rename.
// The Trending page was replaced by Releases.
Route::get('/trending', fn () => redirect(template_url('releases', '/'), 301));

Route::get('/_creators-redirect', function (Request $request) {
    $target = template_url('creators', '/');
    $qs = $request->getQueryString();

    return redirect($qs ? $target.(str_contains($target, '?') ? '&' : '?').$qs : $target);
})->name('creators.index');
Route::get('/creators/claim/{token}', [CreatorClaimController::class, 'show'])->name('creators.claim');
Route::post('/creators/claim/{token}', [CreatorClaimController::class, 'update'])->name('creators.claim.update');

// "Complete your account" registration flow — opt-in upgrade from
// token-based claim to a full User account with the creator role.
Route::get('/creators/claim/{token}/register', [CreatorClaimController::class, 'showRegister'])->name('creators.claim.register.show');
Route::post('/creators/claim/{token}/register', [CreatorClaimController::class, 'register'])->name('creators.claim.register');

// Unified frontend dashboard — everyone who isn't a staff/admin lands
// here after login. The landing page branches by role: creators see
// their claimed profile cards inline, everyone else sees their
// Recently Viewed + Comments history inline.
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/settings', [DashboardController::class, 'settings'])->name('dashboard.settings');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');
    Route::get('/dashboard/my-page', [DashboardController::class, 'myPage'])->name('dashboard.my-page');
    Route::get('/dashboard/boosts', [PromotionController::class, 'mine'])->name('dashboard.boosts');
    Route::get('/dashboard/opportunities', [OpportunityController::class, 'index'])->name('dashboard.opportunities');
    Route::get('/dashboard/perks', [DashboardController::class, 'perks'])->name('dashboard.perks');
    Route::get('/dashboard/sponsored', [SponsoredArticleController::class, 'index'])->name('dashboard.sponsored');

    // Sponsored articles need a verified account so submissions can't be
    // scripted and every one is tied to a reachable email address.
    Route::middleware('verified')->group(function () {
        Route::get('/promote/sponsored-article', [SponsoredArticleController::class, 'create'])->name('sponsored.create');
        Route::post('/promote/sponsored-article', [SponsoredArticleController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('sponsored.store');
        // Edit and resubmit after an editor asks for changes (before payment).
        Route::get('/promote/sponsored-article/{promotion}/edit', [SponsoredArticleController::class, 'edit'])->name('sponsored.edit');
        Route::put('/promote/sponsored-article/{promotion}', [SponsoredArticleController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('sponsored.update');
    });

    // Free articles / releases from creators with a live page.
    Route::get('/dashboard/articles', [CreatorSubmissionController::class, 'index'])->name('dashboard.articles');
    Route::middleware('verified')->group(function () {
        Route::get('/dashboard/articles/new', [CreatorSubmissionController::class, 'create'])->name('creator-submissions.create');
        Route::post('/dashboard/articles', [CreatorSubmissionController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('creator-submissions.store');
        // Edit and resubmit after an editor asks for changes.
        Route::get('/dashboard/articles/{submission}/edit', [CreatorSubmissionController::class, 'edit'])->name('creator-submissions.edit');
        Route::put('/dashboard/articles/{submission}', [CreatorSubmissionController::class, 'update'])
            ->middleware('throttle:6,1')
            ->name('creator-submissions.update');
    });

    // Contributor program: an editor screens every application. (The GET
    // route sits outside this group so guests are sent to sign-up, not login.)
    Route::post('/dashboard/contributor', [ContributorApplicationController::class, 'store'])
        ->middleware(['verified', 'throttle:6,1'])
        ->name('contributor.store');

    // Authenticated creator profile edit routes — intentionally kept at
    // /creator/profile/* because they're semantically creator-specific
    // actions, not dashboard-area navigation. Moving them would break
    // any existing inbound links without meaningful benefit.
    Route::get('/creator/profile/{creatorId}/edit', [CreatorClaimController::class, 'editAsOwner'])
        ->name('creators.claim.edit-as-owner');
    Route::post('/creator/profile/{creatorId}/update', [CreatorClaimController::class, 'updateAsOwner'])
        ->name('creators.claim.update-as-owner');
});

// Pages most visitors reach before they have an account: guests go to
// sign-up (which returns them here afterwards) instead of login.
Route::middleware('auth.register')->group(function () {
    Route::get('/dashboard/contributor', [ContributorApplicationController::class, 'show'])->name('contributor.apply');
    Route::get('/creator/submit', SubmitCreatorProfile::class)
        ->middleware('verified')
        ->name('creators.submit');
});

// Public contributor bio pages (bylines on contributor articles link here).
Route::get('/contributors/{username}', [ContributorProfileController::class, 'show'])
    ->where('username', '[a-z0-9\-]+')
    ->name('contributors.show');

// Legacy redirect: any creator with a bookmarked /creator/dashboard URL
// (or an open tab from before the refactor) lands on the new /dashboard.
// 301 so browsers update their bookmarks.
Route::permanentRedirect('/creator/dashboard', '/dashboard');

// Paid promotions
Route::get('/promote/checkout', [PromotionController::class, 'create'])->name('promote.checkout');
Route::post('/promote/checkout', [PromotionController::class, 'store'])->middleware('throttle:6,1')->name('promote.store');
Route::get('/promote/{promotion}/pay', [PromotionController::class, 'pay'])->middleware('signed')->name('promote.pay');
Route::get('/promote/{promotion}/pay-now', [PromotionController::class, 'startPayment'])
    ->middleware(['signed', 'throttle:10,1'])
    ->name('promote.pay-now');
Route::get('/promote/{promotion}/thanks', [PromotionController::class, 'thanks'])->name('promote.thanks');
Route::post('/stripe/webhook', [PromotionController::class, 'webhook'])->name('stripe.webhook');

Route::get('/creators/suggest', [CreatorController::class, 'suggest'])->name('creators.suggest');
Route::get('/creators/{slug}/qr-card', [CreatorController::class, 'qrCard'])->name('creators.qr-card');
Route::post('/creators/{slug}/qr-card/track', [CreatorController::class, 'trackQrDownload'])
    ->middleware('throttle:30,1')
    ->name('creators.qr-card.track');
Route::get('/creators/{slug}/avatar', [CreatorController::class, 'avatar'])->name('creators.avatar');
// Renamed creator page; keeps links and QR cards already shared working.
Route::permanentRedirect('/creators/nasser-kizito', '/creators/rowan-melody');
Route::get('/creators/{slug}', [CreatorController::class, 'show'])->name('creators.show');
Route::post('/creators/{slug}/request-claim', [CreatorController::class, 'requestClaim'])
    ->middleware('throttle:5,1')
    ->name('creators.request-claim');
Route::post('/creators/{slug}/follow', [CreatorController::class, 'toggleFollow'])->middleware('auth')->name('creators.follow');

// African Tech Showcase products. The listing itself is a CMS page (template `tech`).
Route::get('/tech/{slug}', [TechProductController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('tech.show');

// Founders claim their product, then keep its page up to date.
Route::middleware(['auth.register', 'verified'])->where(['slug' => '[a-z0-9\-]+'])->group(function () {
    Route::get('/tech/{slug}/claim', [TechProductClaimController::class, 'create'])->name('tech.claim');
    Route::post('/tech/{slug}/claim', [TechProductClaimController::class, 'store'])->middleware('throttle:6,1')->name('tech.claim.store');
});
Route::get('/dashboard/tech/{product}/edit', EditOwnedTechProduct::class)->middleware(['auth', 'verified'])->whereNumber('product')->name('tech.edit');

// Legacy account redirects — /my-account and its sub-pages were the
// pre-refactor home for logged-in user content (Recently Viewed,
// Comments, profile/password/delete forms). All of that now lives
// under /dashboard and /dashboard/settings. We keep these two URLs
// alive as 301 redirects so any bookmarks or externally-cached links
// still land on the correct destination.
Route::permanentRedirect('/my-account/profile', '/dashboard/settings');
Route::permanentRedirect('/my-account', '/dashboard');

// The route names 'account' and 'profile' used to point at /my-account
// and /my-account/profile respectively. They're kept alive here as
// aliases so any Blade template or controller that still calls
// route('account') or route('profile') continues to work during the
// transition. Both resolve to the new dashboard URLs.
Route::middleware(['auth'])->group(function () {
    Route::redirect('/account', '/dashboard')->name('account');
    Route::redirect('/profile', '/dashboard/settings')->name('profile');
});

// Logout route for admin panel
Route::post('logout', function () {
    Auth::guard('web')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth')->name('logout');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

// SEO landing pages (config/landing-pages.php) — must sit above the catch-all.
foreach (array_keys(config('landing-pages', [])) as $landingSlug) {
    Route::get('/'.$landingSlug, LandingPageController::class)
        ->defaults('landing', $landingSlug)
        ->name('landing.'.$landingSlug);
}

// Blog post catch-all route (MUST be last to avoid catching /login, /register, etc.)
Route::get('/{slug}', [BlogController::class, 'show'])->name('blog.show')->where('slug', '[a-z0-9\-]+');
