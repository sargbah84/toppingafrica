{{-- PostIgniter social feed widget (replaces the old empty Instagram section) --}}
<section class="max-w-container mx-auto px-4 py-12">
    <div data-postigniter-widget="OViEO4OuKILdXIcc"></div>
    <script src="https://postigniter.com/widget.js" async></script>
</section>

{{-- Footer --}}
<footer class="bg-[#252527] text-gray-300 pt-14 pb-8">
    <div class="max-w-container mx-auto px-4">
        <div class="flex flex-col lg:flex-row gap-12 lg:gap-10 mb-14">
            {{-- Left: Logo + Address --}}
            <div class="lg:w-[220px] flex-shrink-0">
                <div class="flex items-start gap-4 mb-5">
                    <div class="w-[100px] h-[120px] flex-shrink-0 overflow-hidden rounded-sm">
                        <img src="{{ asset('img/topping-africa-logomark.png') }}" alt="{{ \App\Models\Setting::get('site_name', config('app.name')) }}" class="w-full h-full object-cover">
                    </div>
                    <div class="pt-2">
                        <h4 class="text-white text-xl font-black leading-tight tracking-tight" style="font-family: Georgia, serif;">{{ \App\Models\Setting::get('site_name', config('app.name')) }}</h4>
                        @if ($tagline = \App\Models\Setting::get('site_tagline'))
                            <p class="text-xs text-primary italic mt-1">{{ $tagline }}</p>
                        @endif
                    </div>
                </div>
                @if ($address = \App\Models\Setting::get('site_address'))
                    <p class="text-sm text-gray-400">{!! nl2br(e($address)) !!}</p>
                @endif
                @php
                    $footerSocials = collect([
                        'facebook' => 'Facebook',
                        'instagram' => 'Instagram',
                        'twitter' => 'X (Twitter)',
                        'youtube' => 'YouTube',
                        'tiktok' => 'TikTok',
                        'linkedin' => 'LinkedIn',
                    ])->map(fn ($label, $platform) => ['label' => $label, 'url' => \App\Models\Setting::get('social_'.$platform)])
                        ->filter(fn ($social) => filled($social['url']));
                @endphp
                @if ($footerSocials->isNotEmpty())
                    <div class="flex items-center gap-2 mt-5">
                        @foreach ($footerSocials as $platform => $social)
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}"
                               class="w-9 h-9 flex items-center justify-center rounded-full border border-gray-600 text-gray-300 hover:bg-primary hover:border-primary hover:text-white transition-colors">
                                @include('creators.partials.social-icon', ['platform' => $platform, 'size' => 'w-4 h-4'])
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right: Link Columns --}}
            <div class="flex-1 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-none lg:grid-flow-col lg:auto-cols-fr gap-8 lg:gap-6">
                {{-- About --}}
                @php
                    $footerPageIds = json_decode(\App\Models\Setting::get('footer_pages', '[]'), true) ?: [];
                    $footerPages = $footerPageIds ? \App\Models\Page::whereIn('id', $footerPageIds)->published()->orderBy('title')->get() : collect();
                @endphp
                @if ($footerPages->isNotEmpty())
                <div>
                    <h5 class="text-white text-xs font-bold uppercase tracking-wider mb-5">About</h5>
                    <ul class="space-y-3">
                        @foreach ($footerPages as $fPage)
                            <li><a href="/{{ $fPage->slug }}" class="text-sm text-gray-400 hover:text-white transition-colors">{{ $fPage->title }}</a></li>
                        @endforeach
                    </ul>
                </div>
                @endif

                {{-- News --}}
                <div>
                    <h5 class="text-primary text-xs font-bold uppercase tracking-wider mb-5">News</h5>
                    <ul class="space-y-3">
                        <li><a href="{{ route('blog.category', 'technology-innovation') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Technology</a></li>
                        <li><a href="{{ route('blog.category', 'travel-tourism') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Travel</a></li>
                        <li><a href="{{ route('blog.category', 'agriculture-food-security') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Food</a></li>
                        <li><a href="{{ route('blog.category', 'fashion') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Fashion</a></li>
                    </ul>
                </div>

                {{-- Travel --}}
                <div>
                    <h5 class="text-primary text-xs font-bold uppercase tracking-wider mb-5">Travel</h5>
                    <ul class="space-y-3">
                        <li><a href="{{ route('blog.category', 'lifestyle-culture') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Lifestyle & Culture</a></li>
                        <li><a href="{{ route('blog.category', 'society-human-rights') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Society & Human Rights</a></li>
                        <li><a href="{{ route('blog.category', 'science-environment') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Science & Environment</a></li>
                        <li><a href="{{ route('blog.category', 'politics-governance') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Politics & Governance</a></li>
                    </ul>
                </div>

                {{-- Healthy --}}
                <div>
                    <h5 class="text-primary text-xs font-bold uppercase tracking-wider mb-5">Healthy</h5>
                    <ul class="space-y-3">
                        <li><a href="{{ route('blog.category', 'health-wellness') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Health & Fitness</a></li>
                        <li><a href="{{ route('blog.category', 'technology-finance') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Finance</a></li>
                        <li><a href="{{ route('blog.category', 'art-design') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Art & Design</a></li>
                        <li><a href="{{ route('blog.category', 'photography') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Photography</a></li>
                    </ul>
                </div>

                {{-- More --}}
                <div>
                    <h5 class="text-primary text-xs font-bold uppercase tracking-wider mb-5">&nbsp;</h5>
                    <ul class="space-y-3">
                        <li><a href="{{ route('blog.category', 'music') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Music</a></li>
                        <li><a href="{{ route('blog.category', 'books-literature') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Books & Literature</a></li>
                        <li><a href="{{ route('blog.category', 'business-economy') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Business</a></li>
                        <li><a href="{{ route('blog.category', 'education-youth') }}" class="text-sm text-gray-400 hover:text-white transition-colors">Education</a></li>
                    </ul>
                </div>

                {{-- Creators: SEO landing pages (config/landing-pages.php) --}}
                <div>
                    <h5 class="text-primary text-xs font-bold uppercase tracking-wider mb-5">&nbsp;</h5>
                    <ul class="space-y-3">
                        @foreach (collect(config('landing-pages'))->reject(fn ($landing) => ($landing['in_footer'] ?? true) === false) as $landingSlug => $landing)
                            <li><a href="{{ route('landing.'.$landingSlug) }}" class="text-sm text-gray-400 hover:text-white transition-colors">{{ $landing['nav_label'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Right: Calls to action --}}
            <div class="lg:w-[190px] flex-shrink-0 flex flex-col gap-3">
                <a href="#" class="block w-full px-6 py-2.5 border border-gray-500 text-center text-sm text-gray-300 hover:bg-white hover:text-gray-900 transition-colors rounded-sm">
                    Subscribe
                </a>
                <a href="{{ template_url('promote') }}" class="block w-full px-6 py-2.5 bg-primary text-center text-sm font-semibold text-white hover:bg-primary-hover transition-colors rounded-sm">
                    Promote with us
                </a>
            </div>
        </div>

        {{-- Bottom --}}
        <div class="border-t border-gray-700 pt-6 text-center">
            <p class="text-xs text-gray-500">
                {!! \App\Models\Setting::get('footer_text', '&copy;' . date('Y') . ' ' . e(\App\Models\Setting::get('site_name', config('app.name'))) . '. All Rights Reserved.') !!}
            </p>
        </div>
    </div>
</footer>
