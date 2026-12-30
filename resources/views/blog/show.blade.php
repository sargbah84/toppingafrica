<x-layouts.blog
    :title="$post->meta_title ?? $post->title"
    :metaDescription="$post->meta_description ?? $post->excerpt"
    ogType="article"
    :ogImage="$post->featured_image_url"
    :ogImageAlt="$post->title"
    :author="$post->author?->display_name"
    :publishedTime="($post->published_at ?? $post->created_at)->toIso8601String()"
    :modifiedTime="$post->updated_at->toIso8601String()"
    :section="$post->categories->isNotEmpty() ? $post->categories->first()->name : null"
    :tags="$post->tags->pluck('name')->toArray()"
    :canonical="route('blog.show', $post->slug)"
    :keywords="$post->focus_keyword ? [$post->focus_keyword, ...$post->tags->pluck('name')->toArray()] : $post->tags->pluck('name')->toArray()">

    @push('schema')
        <x-schema.json-ld page-type="article" :context="[
            'post' => $post,
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => route('home')],
                ...($post->categories->isNotEmpty() ? [['name' => $post->categories->first()->name, 'url' => route('blog.category', $post->categories->first()->slug)]] : []),
                ['name' => $post->title, 'url' => route('blog.show', $post->slug)],
            ],
        ]" />
    @endpush

    @if($isPreview ?? false)
        <div class="max-w-container mx-auto px-4 pt-6">
            <div class="max-w-3xl mx-auto rounded-lg border border-amber-200 bg-amber-50 dark:bg-amber-900/30 px-4 py-3 text-sm text-amber-800 dark:text-amber-300">
                <strong>Preview.</strong>
                This article isn't published yet ({{ $post->status === 'published' ? 'scheduled for '.$post->published_at?->format('j M Y, H:i') : $post->status }}). Only its author and the Topping Africa team can see it.
            </div>
        </div>
    @endif

    <article class="max-w-container mx-auto px-4">

        {{-- Entry Header --}}
        <header class="max-w-3xl mx-auto pt-10 pb-8">
            @if($post->is_sponsored)
                <a href="{{ template_url('promote') }}" title="This is a paid promotion. Learn how to promote with Topping Africa."
                   class="inline-flex items-center gap-1.5 mb-4 px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 text-xs font-bold uppercase tracking-wide hover:bg-amber-200 dark:hover:bg-amber-900/50 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46"/></svg>
                    Sponsored
                </a>
            @elseif($post->is_contributed)
                {{-- Contributor pieces carry a non-staff author's byline; creator pieces stay under staff. --}}
                @if($post->author && ! $post->author->is_staff && ! $post->author->is_super_admin)
                    <a href="{{ route('landing.contributors') }}" title="Written by a Topping Africa contributor and reviewed by our editors."
                       class="inline-flex items-center gap-1.5 mb-4 px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wide hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                        Contributor
                    </a>
                @else
                    <span title="Submitted by the creator and reviewed by Topping Africa editors."
                          class="inline-flex items-center gap-1.5 mb-4 px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-xs font-bold uppercase tracking-wide">
                        Creator submission
                    </span>
                @endif
            @endif
            <h1 class="text-3xl md:text-[2.8rem] font-black leading-tight text-gray-900 dark:text-white mb-6">
                {{ $post->title }}
            </h1>

            <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                {{-- Author & Meta --}}
                <div class="flex items-center gap-4">
                    @if($post->author)
                        <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->display_name }}"
                             class="w-10 h-10 rounded-full object-cover">
                        <div>
                            @if($authorUrl = $post->author->contributorProfileUrl())
                                <a href="{{ $authorUrl }}" rel="author" class="text-sm font-semibold text-gray-900 dark:text-white hover:text-primary transition-colors">{{ $post->author->display_name }}</a>
                            @else
                                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $post->author->display_name }}</span>
                            @endif
                            <div class="flex items-center gap-2 text-xs text-muted dark:text-gray-400">
                                <span>{{ ($post->published_at ?? $post->created_at)->format('M d, Y') }}</span>
                                <span>&middot;</span>
                                <span>{{ $post->formatted_reading_time }}</span>
                                <span>&middot;</span>
                                <span>{{ number_format($post->views_count) }} {{ str('view')->plural($post->views_count) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Share Buttons --}}
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400 mr-1">Share:</span>
                    <a href="https://twitter.com/intent/tweet?text={{ urlencode($post->title) }}&url={{ urlencode(route('blog.show', $post->slug)) }}" target="_blank" rel="noopener"
                       class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 hover:bg-primary hover:text-white transition-colors">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 4.557c-.883.392-1.832.656-2.828.775 1.017-.609 1.798-1.574 2.165-2.724-.951.564-2.005.974-3.127 1.195-.897-.957-2.178-1.555-3.594-1.555-3.179 0-5.515 2.966-4.797 6.045-4.091-.205-7.719-2.165-10.148-5.144-1.29 2.213-.669 5.108 1.523 6.574-.806-.026-1.566-.247-2.229-.616-.054 2.281 1.581 4.415 3.949 4.89-.693.188-1.452.232-2.224.084.626 1.956 2.444 3.379 4.6 3.419-2.07 1.623-4.678 2.348-7.29 2.04 2.179 1.397 4.768 2.212 7.548 2.212 9.142 0 14.307-7.721 13.995-14.646.962-.695 1.797-1.562 2.457-2.549z"/></svg>
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blog.show', $post->slug)) }}" target="_blank" rel="noopener"
                       class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 hover:bg-primary hover:text-white transition-colors">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M22.675 0h-21.35c-.732 0-1.325.593-1.325 1.325v21.351c0 .731.593 1.324 1.325 1.324h11.495v-9.294h-3.128v-3.622h3.128v-2.671c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12v9.293h6.116c.73 0 1.323-.593 1.323-1.325v-21.35c0-.732-.593-1.325-1.325-1.325z"/></svg>
                    </a>
                </div>
            </div>

            {{-- Categories --}}
            @if($post->categories->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach($post->categories as $cat)
                        <a href="{{ route('blog.category', $cat->slug) }}"
                           class="text-xs font-semibold uppercase tracking-wide text-primary hover:text-primary-hover transition-colors">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </header>

        {{-- Featured Image (hidden for interactive post types) --}}
        @if($post->featured_image_url && !in_array($post->post_type, ['video', 'poll', 'quiz', 'trivia']))
            <figure class="max-w-6xl mx-auto mb-10">
                <img src="{{ $post->featured_image_url }}" alt="{{ $post->title }}"
                     class="w-full rounded-sm" loading="eager">
            </figure>
        @endif

        {{-- Two-Column Layout: Content + Sidebar --}}
        <div class="max-w-6xl mx-auto mb-12 lg:flex lg:gap-10">

            {{-- Main Content --}}
            <div class="flex-1 min-w-0 max-w-3xl">
                @if($post->excerpt)
                    <p class="text-lg text-gray-600 dark:text-gray-300 leading-relaxed mb-6 font-light italic">{{ $post->excerpt }}</p>
                    <hr class="border-gray-200 dark:border-gray-700 mb-8">
                @endif

                @if($release?->release_type)
                    <div class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
                        <div>
                            <p class="text-sm font-semibold text-primary">{{ $release->release_type_label }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $release->release_date_label }}</p>
                        </div>
                        @if($release->release_url)
                            <a href="{{ $release->release_url }}" target="_blank" rel="ugc nofollow noopener"
                               class="inline-flex items-center px-5 py-2 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition-colors">{{ $release->release_action }}</a>
                        @endif
                    </div>
                @endif

                <div class="prose prose-lg dark:prose-invert max-w-none
                            prose-headings:font-bold prose-headings:text-gray-900 dark:prose-headings:text-white
                            prose-p:text-gray-700 dark:prose-p:text-gray-300 prose-p:leading-relaxed
                            prose-a:text-primary prose-a:no-underline hover:prose-a:underline
                            prose-img:rounded-sm">
                    {!! $post->rendered_content !!}
                </div>

                {{-- Type-specific interactive content --}}
                @if($post->post_type === 'quiz' && !empty($post->type_data['questions']))
                    <div class="mt-8 mb-8">
                        <livewire:blog.quiz-player :post="$post" />
                    </div>
                @elseif($post->post_type === 'trivia' && !empty($post->type_data['facts']))
                    <div class="mt-8 mb-8">
                        <livewire:blog.trivia-cards :post="$post" />
                    </div>
                @elseif($post->post_type === 'poll' && !empty($post->type_data['options']))
                    <div class="mt-8 mb-8">
                        <livewire:blog.poll-widget :post="$post" />
                    </div>
                @endif

                {{-- Ad: In Article --}}
                <x-ad-slot position="in_article" />

                {{-- Tags --}}
                @if($post->tags->isNotEmpty())
                    <div class="mt-10 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <span class="text-sm font-semibold text-gray-500 dark:text-gray-400 mr-2">Tags:</span>
                        <div class="inline-flex flex-wrap gap-2 mt-1">
                            @foreach($post->tags as $tag)
                                <a href="{{ route('blog.tag', $tag->slug) }}"
                                   class="inline-block px-3 py-1 text-xs bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 rounded-sm hover:bg-primary hover:text-white transition-colors">
                                    {{ $tag->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Reactions --}}
                <livewire:blog.post-reactions :post="$post" />

                {{-- Author Box --}}
                @if($post->author)
                    <div class="mt-10 p-6 bg-gray-50 dark:bg-gray-800/50 rounded-lg flex items-start gap-5">
                        <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->display_name }}"
                             class="w-16 h-16 rounded-full object-cover flex-shrink-0">
                        <div>
                            <h4 class="font-bold text-gray-900 dark:text-white mb-1">
                                @if($authorUrl)
                                    <a href="{{ $authorUrl }}" rel="author" class="hover:text-primary transition-colors">{{ $post->author->display_name }}</a>
                                @else
                                    {{ $post->author->display_name }}
                                @endif
                            </h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed">{{ $post->author->bio ?? 'Contributing writer at ' . \App\Models\Setting::get('site_name', config('app.name')) . '.' }}</p>
                        </div>
                    </div>
                @endif

                {{-- Ad: After Content --}}
                <x-ad-slot position="after_content" />

                {{-- Comments --}}
                <div class="mt-12 mb-12">
                    <livewire:blog.comments :postId="$post->id" />
                </div>
            </div>

            {{-- Sidebar --}}
            <div class="w-full lg:w-80 flex-shrink-0 mt-10 lg:mt-0 lg:sticky lg:top-24 lg:self-start">
                @include('blog.partials.sidebar')
            </div>

        </div>

        {{-- Related Posts --}}
        @if($relatedPosts->isNotEmpty())
            <section class="max-w-container mx-auto pb-16">
                <div class="border-t border-gray-200 dark:border-gray-700 pt-10">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-8">Related Articles</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        @foreach($relatedPosts as $related)
                            @include('blog.partials.post-card', ['post' => $related])
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

    </article>

</x-layouts.blog>
