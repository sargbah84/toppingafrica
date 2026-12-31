<x-layouts.blog
    title="Boosts"
    :metaDescription="'Your promotions on Topping Africa.'"
    :noindex="true"
>

@php($button = 'inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-md transition-colors')
<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black text-gray-900 dark:text-white">Boosts</h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Promotions you've ordered, where they are and how they did.</p>
                </div>
                @if($boosts->isNotEmpty())
                    <a href="{{ template_url('promote') }}#packages" class="{{ $button }} bg-primary text-white hover:bg-primary-hover">New boost</a>
                @endif
            </div>

            @forelse($boosts as $boost)
                @php($article = $boost->post?->status === 'published' ? $boost->post : null)
                <div class="mb-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
                    <div class="flex items-start gap-4">
                        <div class="flex-1 min-w-0">
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $boost->title }}</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $boost->reference }} &middot; {{ implode(' + ', [$boost->package_name, ...$boost->addon_names]) }}
                                &middot; {{ $boost->formatted_amount }} &middot; Ordered {{ $boost->created_at->format('M j, Y') }}
                            </p>
                            <p class="mt-1.5 text-xs font-medium text-gray-600 dark:text-gray-300">{{ $boost->buyer_status }}</p>
                            @if($boost->awaitingPayment() && ! $canPayOnline)
                                <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                    We've emailed your invoice. Can't find it? Check your spam folder, or email
                                    <a href="mailto:{{ config('mail.from.address') }}?subject={{ rawurlencode('Invoice for '.$boost->reference) }}" class="text-primary hover:underline">{{ config('mail.from.address') }}</a>.
                                </p>
                            @endif
                        </div>
                        @if($boost->awaitingPayment() && $canPayOnline)
                            <a href="{{ $boost->checkoutUrl() }}" class="{{ $button }} flex-shrink-0 bg-primary text-white hover:bg-primary-hover">Pay {{ $boost->formatted_amount }}</a>
                        @endif
                    </div>

                    @if($boost->isDelivered())
                        @if($article || $boost->metrics)
                            <dl class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-4 border-t border-gray-200 dark:border-gray-700 pt-4">
                                @if($article)
                                    <div>
                                        <dt class="text-xs text-gray-500 dark:text-gray-400">Article views</dt>
                                        <dd class="text-lg font-black text-gray-900 dark:text-white">{{ number_format($article->views_count) }}</dd>
                                    </div>
                                @endif
                                @foreach(array_intersect_key($metricLabels, $boost->metrics ?? []) as $key => $label)
                                    <div>
                                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                                        <dd class="text-lg font-black text-gray-900 dark:text-white">{{ number_format((float) $boost->metrics[$key]) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif

                        @if($article || $boost->deliverables)
                            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2">
                                @if($article)
                                    <a href="{{ route('blog.show', $article->slug) }}" target="_blank" class="text-sm font-semibold text-primary hover:underline">View article →</a>
                                @endif
                                @foreach(array_intersect_key($deliverableLabels, $boost->deliverables ?? []) as $key => $label)
                                    <a href="{{ $boost->deliverables[$key] }}" target="_blank" rel="noopener" class="text-sm font-semibold text-primary hover:underline">{{ $label }} →</a>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-8 text-center">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-2">Get your work in front of more people</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-lg mx-auto">
                        A boost is a paid promotion for a song, video, event or product. Depending on the package, we write about it,
                        share it on our social pages, run ads for it and pin it on our homepage. Prices start at {{ $fromPrice }}.
                    </p>
                    <a href="{{ template_url('promote') }}#packages" class="{{ $button }} mt-4 bg-primary text-white hover:bg-primary-hover">See boost options</a>
                </div>
            @endforelse
        </div>
    </div>
</section>

</x-layouts.blog>
