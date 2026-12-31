<x-layouts.blog
    title="Stats"
    :metaDescription="'How your Topping Africa creator page is doing.'"
    :noindex="true"
>

@php($card = 'bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5')
@php($chart = $report['chart'])
<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0">
            <div class="mb-6">
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Stats</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ $creators->count() > 1 ? 'Added up across your '.$creators->count().' creator pages.' : 'How your creator page is doing.' }}
                    Your own visits aren't counted.
                </p>
            </div>

            <nav class="flex flex-wrap gap-2 mb-4" aria-label="Period">
                @foreach($periods as $value => $label)
                    <a href="{{ route('dashboard.stats', ['days' => $value]) }}" @if($value === $days) aria-current="page" @endif
                       class="px-3 py-1.5 text-xs font-semibold rounded-md transition-colors {{ $value === $days
                            ? 'bg-primary text-white'
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600' }}">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach([
                    ['Page views', $report['views'], number_format($report['previousViews']).' in the period before'],
                    ['Visitors', $report['visitors'], 'Different people, roughly'],
                    ['New followers', $report['newFollowers'], 'On Topping Africa'],
                    ['Story views', $report['storyReads'], 'On stories that feature you'],
                ] as [$label, $value, $note])
                    <div class="{{ $card }}">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-black text-gray-900 dark:text-white">{{ number_format($value) }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $note }}</p>
                    </div>
                @endforeach
            </div>

            @if($report['views'] === 0)
                <div class="{{ $card }} mt-4 text-center">
                    <p class="text-sm text-gray-600 dark:text-gray-300">No page views in this period yet. Sharing your page is the quickest way to get some.</p>
                    <a href="{{ route('dashboard.perks') }}" class="mt-3 inline-block text-sm font-semibold text-primary hover:underline">Get your QR card →</a>
                </div>
            @else
                <div class="{{ $card }} mt-4">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Page views per {{ $chart['unit'] }}</h2>
                    <div class="mt-6 flex gap-2" aria-hidden="true">
                        <div class="flex flex-col justify-between h-40 text-right text-xs text-gray-500 dark:text-gray-400">
                            @foreach([$chart['max'], intdiv($chart['max'], 2), 0] as $tick)
                                <span class="leading-none">{{ number_format($tick) }}</span>
                            @endforeach
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="relative h-40 flex border-b border-gray-300 dark:border-gray-600">
                                <div class="absolute inset-x-0 top-0 border-t border-gray-100 dark:border-gray-700"></div>
                                <div class="absolute inset-x-0 border-t border-gray-100 dark:border-gray-700" style="top: 50%"></div>
                                @foreach($chart['bars'] as $bar)
                                    <div class="group relative flex-1 h-full flex items-end justify-center" style="padding: 0 1px">
                                        <div class="w-full rounded-t bg-primary dark:bg-rose-500 group-hover:opacity-75"
                                             style="max-width: 24px; height: {{ round($bar['views'] / $chart['max'] * 100, 1) }}%"></div>
                                        <div class="hidden group-hover:block absolute top-0 z-10 px-2 py-1 rounded bg-gray-900 text-white text-xs whitespace-nowrap pointer-events-none"
                                             style="{{ $loop->index < $loop->count / 2 ? 'left: 0' : 'right: 0' }}">
                                            <strong>{{ number_format($bar['views']) }}</strong> {{ $bar['label'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-2 flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>{{ $chart['bars'][0]['short'] }}</span>
                                <span>{{ $chart['bars'][intdiv(count($chart['bars']), 2)]['short'] }}</span>
                                <span>{{ end($chart['bars'])['short'] }}</span>
                            </div>
                        </div>
                    </div>
                    <details class="mt-4">
                        <summary class="cursor-pointer text-xs font-semibold text-gray-500 dark:text-gray-400">Show as a table</summary>
                        <table class="mt-2 w-full text-sm text-left text-gray-600 dark:text-gray-300">
                            <thead><tr><th class="py-1">{{ ucfirst($chart['unit']) }}</th><th class="py-1 text-right">Views</th></tr></thead>
                            <tbody>
                                @foreach(array_reverse($chart['bars']) as $bar)
                                    <tr class="border-t border-gray-100 dark:border-gray-700"><td class="py-1">{{ $bar['label'] }}</td><td class="py-1 text-right">{{ number_format($bar['views']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    @include('dashboard.partials.share-list', ['title' => 'Where views come from', 'rows' => $report['sources']])
                    @include('dashboard.partials.share-list', ['title' => 'Devices', 'rows' => $report['devices']])
                </div>
            @endif

            @if($report['stories']->isNotEmpty())
                <div class="{{ $card }} mt-4">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Most viewed stories featuring you</h2>
                    <ul class="mt-3 space-y-3">
                        @foreach($report['stories'] as $story)
                            <li class="flex justify-between gap-4 text-sm">
                                <a href="{{ route('blog.show', $story->slug) }}" target="_blank" class="font-medium text-gray-900 dark:text-white hover:text-primary">{{ $story->title }}</a>
                                <span class="flex-shrink-0 text-gray-500 dark:text-gray-400">{{ number_format($story->views_count) }} {{ \Illuminate\Support\Str::plural('view', $story->views_count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</section>

</x-layouts.blog>
