<x-layouts.blog
    :title="$page['meta_title']"
    :metaDescription="$page['meta_description']"
    :keywords="$page['keywords']"
    :canonical="route('landing.'.$slug)"
>
    @push('schema')
        <x-schema.json-ld page-type="landing" :context="[
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
                ['name' => $page['heading'], 'url' => route('landing.'.$slug)],
            ],
            'faqs' => $page['faqs'],
        ]" />
    @endpush

    {{-- Hero --}}
    <section class="bg-gray-950 text-white">
        <div class="max-w-container mx-auto px-4 py-14 md:py-20">
            <div class="max-w-3xl">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-primary mb-4">{{ $page['eyebrow'] }}</p>
                <h1 class="text-3xl md:text-5xl font-black leading-tight mb-5">{{ $page['heading'] }}</h1>
                <p class="text-lg text-gray-300 leading-relaxed mb-8">{{ $page['intro'] }}</p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ $page['primary_cta']['href'] }}" class="inline-flex items-center px-6 py-3 bg-primary text-white font-semibold rounded-md hover:bg-primary-hover transition-colors">
                        {{ $page['primary_cta']['label'] }}
                    </a>
                    <a href="{{ $page['secondary_cta']['href'] }}" class="inline-flex items-center px-6 py-3 border border-gray-600 text-gray-200 font-semibold rounded-md hover:bg-white hover:text-gray-900 transition-colors">
                        {{ $page['secondary_cta']['label'] }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Benefits --}}
    <section class="max-w-container mx-auto px-4 py-14">
        <h2 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-8">{{ $page['benefits_heading'] }}</h2>
        <div @class([
            'grid gap-8 sm:grid-cols-2',
            'lg:grid-cols-4' => count($page['benefits']) % 4 === 0,
            'lg:grid-cols-3' => count($page['benefits']) % 4 !== 0,
        ])>
            @foreach ($page['benefits'] as [$heading, $copy])
                <div>
                    <svg class="w-6 h-6 text-primary mb-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                    <h3 class="font-bold text-gray-900 dark:text-white mb-1">{{ $heading }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $copy }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Our contributors (contributors page only) --}}
    @if ($contributors->isNotEmpty())
        <section class="max-w-container mx-auto px-4 pb-14">
            <h2 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-8">Our contributors</h2>
            <div class="grid gap-5 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($contributors as $contributor)
                    <a href="{{ route('contributors.show', $contributor->username) }}" class="group block text-center rounded-lg border border-gray-200 dark:border-gray-800 p-5 hover:border-primary transition-colors">
                        <img src="{{ $contributor->avatar_url }}" alt="{{ $contributor->name }}" loading="lazy"
                             class="w-20 h-20 mx-auto rounded-full object-cover bg-gray-100 dark:bg-gray-800">
                        <p class="mt-3 font-bold text-gray-900 dark:text-white group-hover:text-primary transition-colors">{{ $contributor->name }}</p>
                        @if ($contributor->contributorApplications->first()?->country)
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $contributor->contributorApplications->first()->country }}</p>
                        @endif
                        <p class="mt-1 text-xs uppercase tracking-wider text-gray-400 dark:text-gray-500">
                            {{ number_format($contributor->published_posts_count) }} {{ \Illuminate\Support\Str::plural('article', $contributor->published_posts_count) }}
                        </p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Steps --}}
    <section class="bg-gray-50 dark:bg-gray-900 border-y border-gray-200 dark:border-gray-800">
        <div class="max-w-container mx-auto px-4 py-14">
            <h2 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-8">{{ $page['steps_heading'] }}</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($page['steps'] as [$step, $heading, $copy])
                    <div>
                        <div class="w-9 h-9 rounded-full bg-primary/10 text-primary font-black flex items-center justify-center mb-3">{{ $step }}</div>
                        <h3 class="font-bold text-gray-900 dark:text-white mb-1">{{ $heading }}</h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $copy }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Callout --}}
    <section class="max-w-container mx-auto px-4 py-14">
        <div class="rounded-lg border-2 border-primary/30 bg-primary/5 dark:bg-primary/10 p-6 md:p-8 flex flex-col md:flex-row md:items-center gap-5 md:gap-10">
            <div class="flex-1">
                <h2 class="text-xl font-black text-gray-900 dark:text-white mb-1">{{ $page['callout']['heading'] }}</h2>
                <p class="text-gray-600 dark:text-gray-400">{{ $page['callout']['body'] }}</p>
            </div>
            <a href="{{ $page['callout']['cta']['href'] }}" class="shrink-0 inline-flex items-center px-6 py-3 bg-gray-900 dark:bg-white text-white dark:text-gray-900 font-semibold rounded-md hover:bg-gray-700 dark:hover:bg-gray-200 transition-colors">
                {{ $page['callout']['cta']['label'] }} &rarr;
            </a>
        </div>
    </section>

    {{-- FAQ (mirrored in FAQPage JSON-LD above) --}}
    <section>
        <div class="max-w-3xl mx-auto px-4 pb-14">
            <h2 class="text-2xl font-black text-gray-900 dark:text-white mb-6">Frequently asked questions</h2>
            <div class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($page['faqs'] as [$question, $answer])
                    <details class="group py-4">
                        <summary class="flex justify-between items-center cursor-pointer font-semibold text-gray-900 dark:text-white">
                            {{ $question }}
                            <svg class="w-4 h-4 shrink-0 ml-4 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </summary>
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400 leading-relaxed">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Closing CTA + related pages (internal links) --}}
    <section class="bg-gray-950 text-white">
        <div class="max-w-container mx-auto px-4 py-14">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <h2 class="text-2xl md:text-3xl font-black mb-5">{{ $page['heading'] }}</h2>
                <a href="{{ $page['primary_cta']['href'] }}" class="inline-flex items-center px-8 py-3 bg-primary text-white font-semibold rounded-md hover:bg-primary-hover transition-colors">
                    {{ $page['primary_cta']['label'] }} &rarr;
                </a>
            </div>
            @if ($related->isNotEmpty())
                <div class="grid gap-5 sm:grid-cols-2 max-w-4xl mx-auto">
                    @foreach ($related as $item)
                        <a href="{{ $item['href'] }}" class="block rounded-lg border border-gray-800 p-5 hover:border-primary transition-colors">
                            <p class="font-bold mb-1">{{ $item['label'] }} &rarr;</p>
                            <p class="text-sm text-gray-400 leading-relaxed">{{ $item['description'] }}</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.blog>
