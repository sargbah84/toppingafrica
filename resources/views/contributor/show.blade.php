<x-layouts.blog
    :title="$contributor->name . ' — Contributor'"
    :metaDescription="$metaDescription"
    :canonical="route('contributors.show', $contributor->username)"
    :ogType="'profile'"
    :ogImage="$contributor->avatar_url"
>

@push('schema')
<script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

<section class="max-w-container mx-auto px-4 py-12">
    {{-- Profile header --}}
    <div class="max-w-2xl mx-auto text-center">
        <img src="{{ $contributor->avatar_url }}" alt="{{ $contributor->name }}"
             class="w-28 h-28 mx-auto rounded-full object-cover ring-4 ring-white dark:ring-gray-800 shadow-md">

        <h1 class="mt-5 text-3xl md:text-4xl font-black text-gray-900 dark:text-white">{{ $contributor->name }}</h1>

        <div class="mt-3 flex flex-wrap items-center justify-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <a href="{{ route('landing.contributors') }}"
               class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-primary/10 text-primary text-xs font-bold uppercase tracking-wide hover:bg-primary/20 transition-colors">
                Contributor
            </a>
            @if($application?->country)
                <span>{{ $application->country }}</span>
            @endif
        </div>

        @if($bio)
            <p class="mt-5 text-gray-600 dark:text-gray-300 leading-relaxed whitespace-pre-line">{{ $bio }}</p>
        @endif

        @if($application && $application->topic_labels)
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                @foreach($application->topic_labels as $topic)
                    <span class="px-3 py-1 text-xs bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 rounded-sm">{{ $topic }}</span>
                @endforeach
            </div>
        @endif

        @if($links)
            <div class="mt-5 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm">
                @foreach($links as $type => $href)
                    <a href="{{ $href }}" target="_blank" rel="noopener nofollow ugc me" class="text-primary hover:underline break-all">
                        {{ $type === 'website' ? 'Website' : 'Social profile' }} &rarr;
                    </a>
                @endforeach
            </div>
        @endif

        <p class="mt-6 text-xs uppercase tracking-wider text-gray-400 dark:text-gray-500">
            {{ number_format($posts->total()) }} {{ \Illuminate\Support\Str::plural('article', $posts->total()) }}
            @if($application?->reviewed_at)
                &middot; Contributor since {{ $application->reviewed_at->format('F Y') }}
            @endif
        </p>
    </div>

    {{-- Articles --}}
    <div class="mt-14">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Articles by {{ $contributor->name }}</h2>

        @if($posts->isEmpty())
            <p class="text-gray-500 dark:text-gray-400">No published articles yet. Check back soon.</p>
        @else
            {{-- Same masonry grid as creator pages (resources/js/creator-feed-masonry.js).
                 Widths live in a <style> block: Tailwind drops arbitrary calc() classes. --}}
            <style>
                .creator-feed-item { width: 100%; }
                @media (min-width: 640px) {
                    .creator-feed-item { width: calc((100% - 1.5rem) / 2); }
                }
                @media (min-width: 1024px) {
                    .creator-feed-item { width: calc((100% - 3rem) / 3); }
                }
            </style>

            <div data-creator-feed-masonry class="relative">
                <div data-masonry-sizer class="creator-feed-item"></div>
                @foreach($posts as $post)
                    <div data-masonry-item class="creator-feed-item mb-6">
                        @include('blog.partials.post-card', ['post' => $post, 'aspectAuto' => true])
                    </div>
                @endforeach
            </div>
            <div class="mt-8">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
</section>

</x-layouts.blog>
