@php
    $listUrl = $page ? url('/'.$page->slug) : route('home');
    $screenshots = $product->getMedia('screenshots');
    $links = array_filter([
        'Visit website' => $product->website_url,
        'App Store' => $product->app_store_url,
        'Google Play' => $product->play_store_url,
    ]);
    $details = array_filter([
        'Founder or team' => $product->founders,
        'Country' => $product->country,
        'Category' => $product->category,
        'Type' => $product->type_label,
        'Launched' => $product->launched_year,
    ]);
    // A plain Thing: Google flags Product/SoftwareApplication markup without prices or ratings as an error.
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $product->name,
        'description' => $product->tagline,
        'url' => route('tech.show', $product->slug),
        'about' => array_filter([
            '@type' => 'Thing',
            'name' => $product->name,
            'description' => $product->tagline,
            'image' => $product->logo_url,
            'sameAs' => array_values($links),
        ]),
    ];
@endphp

<x-layouts.blog
    :title="$product->name.' — '.$product->tagline"
    :metaDescription="Str::limit($product->description, 155)"
    :ogImage="$screenshots->first()?->getUrl() ?? $product->logo_url"
    :noindex="! $isLive"
>

@push('schema')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

<section class="max-w-container mx-auto px-4 py-8">
    @unless($isLive)
        <div class="mb-6 rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
            Preview: only the Topping Africa team can see this page until {{ $product->isPublished() ? 'the showcase is published' : 'the product is published' }}.
        </div>
    @endunless

    <nav class="mb-6 text-sm text-gray-500 dark:text-gray-400" aria-label="Breadcrumb">
        <a href="{{ $listUrl }}" class="hover:text-primary transition-colors">{{ $page?->title ?? 'Home' }}</a>
        <span class="mx-2">/</span>
        <span class="text-gray-900 dark:text-white">{{ $product->name }}</span>
    </nav>

    <div class="max-w-4xl mx-auto">
        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            @include('tech.partials.logo', ['product' => $product, 'size' => 'w-24 h-24 text-4xl'])
            <div class="min-w-0">
                <h1 class="text-3xl sm:text-4xl font-black text-gray-900 dark:text-white">{{ $product->name }}</h1>
                <p class="mt-2 text-lg text-gray-600 dark:text-gray-300">{{ $product->tagline }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary dark:bg-gray-700 dark:text-white">{{ $product->connection_label }}</span>
                    @if($product->is_featured)
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-50 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">Featured</span>
                    @endif
                </div>
            </div>
        </div>

        @if($links)
            <div class="mt-6 flex flex-wrap gap-3">
                @foreach($links as $label => $url)
                    <a href="{{ $url }}" target="_blank" rel="nofollow noopener"
                       class="px-5 py-2.5 text-sm font-semibold rounded-lg transition-colors {{ $loop->first ? 'bg-primary text-white hover:bg-primary-hover' : 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        @endif

        @if($screenshots->isNotEmpty())
            <div class="mt-8 flex gap-4 overflow-x-auto pb-3 snap-x" tabindex="0" aria-label="Screenshots">
                @foreach($screenshots as $screenshot)
                    <a href="{{ $screenshot->getUrl() }}" target="_blank" rel="noopener" class="shrink-0 snap-start">
                        <img src="{{ $screenshot->getUrl() }}" alt="{{ $product->name }} screenshot {{ $loop->iteration }}" loading="lazy"
                             class="h-72 w-auto max-w-none rounded-xl border border-gray-100 dark:border-gray-700">
                    </a>
                @endforeach
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Logos and screenshots belong to their owners.</p>
        @endif

        <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-2">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-3">About {{ $product->name }}</h2>
                <div class="text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line break-words">{{ $product->description }}</div>
            </div>
            <dl class="rounded-2xl border border-gray-100 dark:border-gray-700 p-5 text-sm space-y-4 self-start">
                @foreach($details as $label => $value)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                        <dd class="mt-0.5 text-gray-900 dark:text-white break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if($isLive && auth()->check() && $product->user_id === auth()->id())
                <p class="md:col-start-3 text-sm"><a href="{{ route('tech.edit', $product) }}" class="font-semibold text-primary hover:underline">Edit your product</a></p>
            @elseif($isLive && $product->user_id === null)
                <div class="md:col-start-3 rounded-2xl bg-gray-50 dark:bg-gray-800 p-5 text-sm">
                    <p class="font-semibold text-gray-900 dark:text-white">Is this your product?</p>
                    <p class="mt-1 text-gray-600 dark:text-gray-300">Claim it to update the details and add your logo and screenshots. It's free.</p>
                    <a href="{{ route('tech.claim', $product->slug) }}" rel="nofollow" class="mt-3 inline-block font-semibold text-primary hover:underline">Claim this product</a>
                </div>
            @endif
        </div>
    </div>

    @if($related->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">More in {{ $product->category }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($related as $item)
                    @include('tech.partials.card', ['product' => $item])
                @endforeach
            </div>
        </div>
    @endif
</section>

</x-layouts.blog>
