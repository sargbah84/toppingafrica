@php
    $pageTitle = $page->meta_title ?: $page->title;
    $pageDescription = $page->meta_description ?: 'Discover apps, platforms and hardware built by African and diaspora teams, or made for people in Africa.';
    $baseUrl = url('/'.$page->slug);
    $filterUrl = fn (array $change) => rtrim($baseUrl.'?'.http_build_query(array_filter(array_merge($filters, $change))), '?');
    $pill = 'px-3 py-1.5 rounded-full text-xs font-semibold transition ';
    $pillOn = $pill.'bg-primary text-white';
    $pillOff = $pill.'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700';
    $field = 'rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white text-sm shadow-sm focus:border-primary focus:ring-primary';
    $hasFilters = (bool) array_filter($filters);
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $pageTitle,
        'description' => $pageDescription,
        'url' => $baseUrl,
    ];
@endphp

<x-layouts.blog
    :title="$pageTitle"
    :metaDescription="$pageDescription"
    :noindex="! $page->isPublished()"
>

@push('schema')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

<section class="max-w-container mx-auto px-4 py-8">
    @unless($page->isPublished())
        <div class="mb-6 rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
            Preview: only the Topping Africa team can see this page until it is published.
        </div>
    @endunless

    <div class="text-center mb-8">
        <h1 class="text-3xl md:text-4xl font-black text-gray-900 dark:text-white mb-2">{{ $page->title }}</h1>
        <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">{{ $pageDescription }}</p>
    </div>

    @if(! empty($page->content))
        <div class="prose dark:prose-invert max-w-3xl mx-auto mb-8">
            {!! $page->content !!}
        </div>
    @endif

    {{-- Search, country and type --}}
    <form action="{{ $baseUrl }}" method="GET" class="mb-6 flex flex-col sm:flex-row gap-3">
        @if($filters['category'] !== '')
            <input type="hidden" name="category" value="{{ $filters['category'] }}">
        @endif
        <label for="tech-search" class="sr-only">Search products</label>
        <input id="tech-search" type="search" name="search" value="{{ $filters['search'] }}" placeholder="Search products, founders or countries" class="flex-1 {{ $field }}">
        @if($countries->count() > 1 || $filters['country'] !== '')
            <label for="tech-country" class="sr-only">Country</label>
            <select id="tech-country" name="country" onchange="this.form.submit()" class="{{ $field }}">
                <option value="">All countries</option>
                @foreach($countries as $country)
                    <option value="{{ $country }}" @selected($filters['country'] === $country)>{{ $country }}</option>
                @endforeach
            </select>
        @endif
        @if(count($types) > 1 || $filters['type'] !== '')
            <label for="tech-type" class="sr-only">Type</label>
            <select id="tech-type" name="type" onchange="this.form.submit()" class="{{ $field }}">
                <option value="">All types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="px-5 py-2 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition-colors">Search</button>
    </form>

    @if($categories->count() > 1)
        <div class="mb-8 flex flex-wrap gap-2">
            <a href="{{ $filterUrl(['category' => '']) }}" class="{{ $filters['category'] === '' ? $pillOn : $pillOff }}">All</a>
            @foreach($categories as $category)
                <a href="{{ $filterUrl(['category' => $category]) }}" class="{{ $filters['category'] === $category ? $pillOn : $pillOff }}">{{ $category }}</a>
            @endforeach
        </div>
    @endif

    @if($products->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($products as $product)
                @include('tech.partials.card', ['product' => $product])
            @endforeach
        </div>
        <div class="mt-8">{{ $products->links() }}</div>
    @else
        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
            @if($hasFilters)
                <p>No products match your search.</p>
                <a href="{{ $baseUrl }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">Show all products</a>
            @else
                <p>The first products are on their way. Please check back soon.</p>
            @endif
        </div>
    @endif
</section>

</x-layouts.blog>
