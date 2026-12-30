@php
    $pageTitle = $page->meta_title ?: $page->title;
    $pageDescription = $page->meta_description ?: 'New music, films, products, books and events from African creators, announced by the people who made them.';
    $baseUrl = url('/'.$page->slug);
    $pill = 'px-3 py-1.5 rounded-full text-xs font-semibold transition ';
    $pillOn = $pill.'bg-primary text-white';
    $pillOff = $pill.'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700';
    $submitUrl = route('creator-submissions.create', ['kind' => 'release']);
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
    <div class="text-center mb-8">
        <h1 class="text-3xl md:text-4xl font-black text-gray-900 dark:text-white mb-2">{{ $page->title }}</h1>
        <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">{{ $pageDescription }}</p>
        <a href="{{ $submitUrl }}" class="mt-5 inline-flex items-center px-5 py-2 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition-colors">Add your release</a>
    </div>

    @if(! empty($page->content))
        <div class="prose dark:prose-invert max-w-3xl mx-auto mb-8">
            {!! $page->content !!}
        </div>
    @endif

    @if(count($types) > 1 || $type !== '')
        <nav class="mb-8 flex flex-wrap gap-2" aria-label="Release type">
            <a href="{{ $baseUrl }}" class="{{ $type === '' ? $pillOn : $pillOff }}">All</a>
            @foreach($types as $key => $option)
                <a href="{{ $baseUrl.'?type='.$key }}" class="{{ $type === $key ? $pillOn : $pillOff }}">{{ $option['label'] }}</a>
            @endforeach
        </nav>
    @endif

    @if($releases->count())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($releases as $release)
                @include('releases.partials.card', ['release' => $release])
            @endforeach
        </div>
        <div class="mt-8">{{ $releases->links() }}</div>
    @else
        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
            @if($type !== '')
                <p>Nothing here yet.</p>
                <a href="{{ $baseUrl }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">Show all releases</a>
            @else
                <p>No releases yet. Be the first to add yours.</p>
            @endif
        </div>
    @endif
</section>

</x-layouts.blog>
