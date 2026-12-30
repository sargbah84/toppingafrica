{{-- Release card. Expects $release (CreatorSubmission) with post.media and creator.media loaded. Pass $hideCreator on the creator's own page. --}}
<article class="group flex flex-col overflow-hidden bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
    <a href="{{ route('blog.show', $release->post->slug) }}" class="block overflow-hidden" tabindex="-1" aria-hidden="true">
        @if($release->post->featured_image_url)
            <img src="{{ $release->post->featured_image_url }}" alt="" loading="lazy"
                 class="w-full aspect-[4/3] object-cover object-top transition-transform duration-500 group-hover:scale-105">
        @else
            <div class="w-full aspect-[4/3] bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-sm font-semibold text-gray-500 dark:text-gray-400">{{ $release->release_type_label }}</div>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
            <span class="font-semibold text-primary">{{ $release->release_type_label }}</span>
            &middot; {{ $release->release_date_label }}
        </p>
        <h3 class="text-lg font-bold leading-snug text-gray-900 dark:text-white">
            <a href="{{ route('blog.show', $release->post->slug) }}" class="hover:text-primary transition-colors line-clamp-2">{{ $release->post->title }}</a>
        </h3>
        <div class="mt-auto pt-4 flex items-center justify-between gap-3">
            @unless($hideCreator ?? false)
                <a href="{{ $release->creator->public_url }}" class="flex min-w-0 items-center gap-2 text-sm text-gray-600 dark:text-gray-300 hover:text-primary transition-colors">
                    @if($release->creator->profile_image_url)
                        <img src="{{ $release->creator->profile_image_url }}" alt="" loading="lazy" class="w-8 h-8 flex-shrink-0 rounded-full object-cover">
                    @endif
                    <span class="truncate">{{ $release->creator->name }}</span>
                </a>
            @endunless
            @if($release->release_url)
                <a href="{{ $release->release_url }}" target="_blank" rel="ugc nofollow noopener"
                   aria-label="{{ $release->release_action }}: {{ $release->post->title }}"
                   class="flex-shrink-0 inline-flex items-center px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">{{ $release->release_action }}</a>
            @endif
        </div>
    </div>
</article>
