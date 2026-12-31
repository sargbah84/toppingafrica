{{--
    Unified frontend dashboard sidebar — role-aware menu.

    Used by every page under /dashboard. Sits inside the existing blog
    layout (top header and footer unchanged), rendered as a left column
    next to the main content area.

    Menu items are gated by Spatie role via $user->hasRole(). A regular
    user sees the MAIN + ACCOUNT sections. A creator additionally sees
    the CREATOR section with their page, stats, perks, opportunities and boosts.
    Future roles (author, editor) will get their own sections
    when we build those surfaces.

    Logout is a form POST to the existing /logout route.
--}}
@php($user = auth()->user())
{{-- Stays in view while scrolling, below the impersonation bar when that shows. --}}
<aside class="w-full sm:w-56 flex-shrink-0 sm:self-start sm:sticky {{ session()->has('impersonating_from') ? 'sm:top-14' : 'sm:top-4' }}">
    <nav class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-3">

        {{-- MAIN section --}}
        <ul class="space-y-1">
            <li>
                <a href="{{ route('dashboard') }}"
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                          {{ request()->routeIs('dashboard')
                             ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                             : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                    Dashboard
                </a>
            </li>
        </ul>

        {{-- CREATOR section — only for users with the creator role. --}}
        @if($user->hasRole('creator'))
            <div class="mt-4 mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                Creator
            </div>
            <ul class="space-y-1">
                @foreach(array_filter([
                    ['My page', 'dashboard.my-page', 'creators.claim.edit-as-owner'],
                    ['Stats', 'dashboard.stats', 'dashboard.stats'],
                    ['Perks', 'dashboard.perks', 'dashboard.perks'],
                    \App\Models\Opportunity::isOpenToCreators() ? ['Opportunities', 'dashboard.opportunities', 'dashboard.opportunities'] : null,
                    ['Boosts', 'dashboard.boosts', 'dashboard.boosts'],
                ]) as [$label, $route, $activeOn])
                    <li>
                        <a href="{{ route($route) }}"
                           class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                                  {{ request()->routeIs($activeOn)
                                     ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                                     : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                            {{ $label }}
                            @if($route === 'dashboard.perks')
                                <span class="ml-1 text-[10px] uppercase tracking-wide text-green-600 dark:text-green-400">free</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- PUBLISH section — for everyone, so a newly registered user can
             find both ways to publish. "My articles" (free, for creators with
             a live page) explains how to qualify to anyone who doesn't yet —
             it's the pitch for setting up a creator page. Submitting a
             sponsored article makes a regular user a "contributor". --}}
        <div class="mt-4 mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
            {{ $user->hasRole('contributor') ? 'Contributor' : 'Publish with us' }}
        </div>
        <ul class="space-y-1">
            <li>
                <a href="{{ route('dashboard.articles') }}"
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                          {{ request()->routeIs('dashboard.articles', 'creator-submissions.*')
                             ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                             : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                    My articles
                    <span class="ml-1 text-[10px] uppercase tracking-wide text-green-600 dark:text-green-400">free</span>
                </a>
            </li>
            {{-- Creators aren't offered these two: they publish free and boost
                 releases instead. One who already ordered a sponsored article
                 keeps the link so they can follow it. --}}
            @if(! $user->hasRole('creator') || $user->promotionRequests()->where('promo_type', \App\Models\PromotionRequest::SPONSORED_ARTICLE)->exists())
            <li>
                <a href="{{ route('dashboard.sponsored') }}"
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                          {{ request()->routeIs('dashboard.sponsored')
                             ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                             : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                    Sponsored articles
                </a>
            </li>
            @endif
            @unless($user->hasRole('creator'))
            <li>
                <a href="{{ route('contributor.apply') }}"
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                          {{ request()->routeIs('contributor.*')
                             ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                             : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                    Contributor program
                </a>
            </li>
            @endunless
        </ul>

        {{-- ACCOUNT section (divider + items at the bottom, for everyone) --}}
        <div class="my-3 border-t border-gray-200 dark:border-gray-700"></div>
        <ul class="space-y-1">
            <li>
                <a href="{{ route('dashboard.settings') }}"
                   class="block px-3 py-2 rounded-md text-sm font-medium transition-colors
                          {{ request()->routeIs('dashboard.settings')
                             ? 'bg-gray-100 dark:bg-gray-700 text-gray-900 dark:text-white'
                             : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white' }}">
                    Settings
                </a>
            </li>
            <li>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full text-left block px-3 py-2 rounded-md text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50 hover:text-gray-900 dark:hover:text-white transition-colors">
                        Log out
                    </button>
                </form>
            </li>
        </ul>

    </nav>
</aside>
