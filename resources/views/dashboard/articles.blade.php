<x-layouts.blog
    title="My articles"
    :metaDescription="'Your article and release submissions on Topping Africa.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 dark:text-white">My articles</h1>
                    @if($eligible)
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            {{ $remaining }} of {{ $limit }} free submissions left this month.
                        </p>
                    @endif
                </div>
                @if($eligible && ($remaining > 0 || ! $user->hasRole('creator')))
                    <a href="{{ $remaining > 0 ? route('creator-submissions.create') : route('sponsored.create') }}"
                       class="inline-flex items-center justify-center px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">
                        {{ $remaining > 0 ? 'Submit an article or release' : 'Publish a sponsored article' }}
                    </a>
                @endif
            </div>

            @if(session('success'))
                <div class="mb-5 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                    <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
                </div>
            @endif

            @if(! $eligible)
                <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-2">Publish your story on Topping Africa — free</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-lg mx-auto">
                        Creators with a live Topping Africa page can submit {{ config('creator-submissions.monthly_limit') }} articles or releases a month for free{{ $user->hasRole('creator') ? '.' : ', and approved contributors can write for us under their own name.' }}
                    </p>
                    @if($contributorApplication?->status === 'pending')
                        <p class="mt-3 text-sm text-amber-700 dark:text-amber-300">Your contributor application ({{ $contributorApplication->reference }}) is being reviewed.</p>
                    @endif
                    <div class="mt-4 flex flex-wrap justify-center gap-x-6 gap-y-2">
                        <a href="{{ route('creators.submit') }}" class="text-sm font-semibold text-primary hover:underline">
                            Set up your creator page →
                        </a>
                        @include('contributor.partials.apply-link')
                    </div>
                </div>
            @elseif($submissions->isEmpty())
                <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center">
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-lg mx-auto">
                        Got a new song, film, product, event or story? Send it to us as a release or an article.
                        Our editors review every submission before it is published.
                    </p>
                    <a href="{{ route('creator-submissions.create') }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">
                        Make your first submission →
                    </a>
                </div>
            @endif

            @if($submissions->isNotEmpty())
                <div class="space-y-4">
                    @foreach($submissions as $submission)
                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
                            <div class="flex items-start gap-4">
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $submission->title }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $submission->reference }} &middot; {{ $submission->kind_label }} &middot; {{ $submission->creator?->name ?? 'Contributor byline' }}
                                        &middot; Submitted {{ $submission->created_at->format('M j, Y') }}
                                    </p>
                                    <p class="mt-1.5 text-xs font-medium text-gray-600 dark:text-gray-400">{{ $submission->creator_status }}</p>
                                    @if(in_array($submission->status, ['declined', 'changes_requested'], true) && filled($submission->review_note))
                                        <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 whitespace-pre-line">Editor's note: {{ $submission->review_note }}</p>
                                    @endif
                                </div>

                                @if($submission->awaitingChanges())
                                    <a href="{{ route('creator-submissions.edit', $submission) }}"
                                       class="flex-shrink-0 inline-flex items-center justify-center px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">
                                        Edit and resubmit
                                    </a>
                                @elseif($submission->isPublished())
                                    <div class="flex flex-col gap-2 flex-shrink-0">
                                        <a href="{{ route('blog.show', $submission->post->slug) }}" target="_blank"
                                           class="inline-flex items-center justify-center px-3 py-1.5 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ template_url('promote') }}" title="Pin it on the homepage, feature it and share it on our social pages"
                                           class="inline-flex items-center justify-center px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">
                                            Boost it
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

</x-layouts.blog>
