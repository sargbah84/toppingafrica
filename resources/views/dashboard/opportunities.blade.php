<x-layouts.blog
    title="Opportunities"
    :metaDescription="'Paid work, funding and events for creators.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0">
            <div class="mb-6">
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Opportunities</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Brand deals, funding, events and programs you can apply for.</p>
            </div>

            @if($isPreview)
                <p class="mb-4 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-3 text-sm text-amber-800 dark:text-amber-200">Preview for staff. Creators can't see this page yet.</p>
            @endif

            <nav class="flex flex-wrap gap-2 mb-6" aria-label="Type">
                @foreach([null => ['label' => 'All']] + $types as $key => $option)
                    <a href="{{ route('dashboard.opportunities', array_filter(['type' => $key])) }}" @if((string) $type === (string) $key) aria-current="page" @endif
                       class="px-3 py-1.5 text-xs font-semibold rounded-md transition-colors {{ (string) $type === (string) $key
                            ? 'bg-primary text-white'
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600' }}">{{ $option['label'] }}</a>
                @endforeach
            </nav>

            @if($matches->isEmpty() && $others->isEmpty())
                <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Nothing open here right now. We look for new ones every week, so check back soon.</p>
                </div>
            @endif

            @foreach(['For you' => $matches, 'More opportunities' => $others] as $heading => $group)
                @if($group->isNotEmpty())
                    <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">{{ $heading }}</h2>
                    <div class="space-y-4 mb-8">
                        @foreach($group as $opportunity)
                            <article class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
                                <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $opportunity->title }}</h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $opportunity->organizer }} &middot; {{ $opportunity->type_label }}</p>
                                    </div>
                                    <p class="flex-shrink-0 text-xs font-semibold {{ $opportunity->deadline?->lte(today()->addDays(7)) ? 'text-primary' : 'text-gray-600 dark:text-gray-300' }}">
                                        @if(! $opportunity->deadline)
                                            No deadline given
                                        @elseif($opportunity->deadline->isToday())
                                            Closes today
                                        @else
                                            Closes {{ $opportunity->deadline->format('M j, Y') }}
                                        @endif
                                    </p>
                                </div>
                                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line">{{ $opportunity->summary }}</p>
                                <dl class="mt-3 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                    @if($opportunity->reward)
                                        <div><dt class="inline font-semibold">What you get:</dt> <dd class="inline">{{ $opportunity->reward }}</dd></div>
                                    @endif
                                    <div><dt class="inline font-semibold">Open to:</dt> <dd class="inline">{{ $opportunity->who_label }}, {{ $opportunity->where_label }}</dd></div>
                                </dl>
                                <a href="{{ $opportunity->apply_url }}" target="_blank" rel="nofollow noopener"
                                   class="mt-4 inline-flex items-center justify-center px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">
                                    See details and apply
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            @endforeach

            <p class="text-xs text-gray-500 dark:text-gray-400">
                We check listings before adding them, but other organisations run them. Never pay to apply. If something looks wrong,
                <a href="mailto:{{ config('mail.from.address') }}?subject={{ rawurlencode('Problem with an opportunity') }}" class="text-primary hover:underline">tell us</a>.
            </p>
        </div>
    </div>
</section>

</x-layouts.blog>
