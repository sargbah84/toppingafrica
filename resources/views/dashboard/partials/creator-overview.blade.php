{{-- Cards under a creator's profile cards. Data: DashboardController::creatorOverview(). --}}
@php($card = 'bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5')

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
    @foreach([
        ['Page views', $overview['views'], 'Last 30 days, '.number_format($overview['previousViews']).' in the 30 before'],
        ['Followers', $overview['followers'], 'On Topping Africa'],
        ['Stories', $overview['storyCount'], 'Published pieces that feature you'],
        ['Free submissions', $overview['submissionsLeft'], 'Left this month, of '.$overview['submissionLimit']],
    ] as [$label, $value, $note])
        <div class="{{ $card }}">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $label }}</p>
            <p class="mt-1 text-2xl font-black text-gray-900 dark:text-white">{{ number_format($value) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $note }}</p>
        </div>
    @endforeach
</div>
<p class="mt-3 text-right"><a href="{{ route('dashboard.stats') }}" class="text-sm font-semibold text-primary hover:underline">See all stats →</a></p>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
    @if($overview['todo'] !== [])
        <div class="{{ $card }}">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">Finish your page</h2>
            <ul class="mt-3 space-y-2">
                @foreach($overview['todo'] as $item)
                    <li><a href="{{ $item['url'] }}" class="text-sm font-semibold text-primary hover:underline">{{ $item['label'] }} →</a></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="{{ $card }}">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">Your articles and releases</h2>
        @forelse($overview['submissions'] as $submission)
            <div class="mt-3">
                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $submission->title }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->creator_status }}</p>
            </div>
        @empty
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Got a new song, film, product, event or story? Send it to us for free.</p>
        @endforelse
        <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2">
            @if($overview['submissionsLeft'] > 0)
                <a href="{{ route('creator-submissions.create') }}" class="text-sm font-semibold text-primary hover:underline">Submit one →</a>
            @endif
            @if($overview['submissions']->isNotEmpty())
                <a href="{{ route('dashboard.articles') }}" class="text-sm font-semibold text-primary hover:underline">See all →</a>
            @endif
        </div>
    </div>

    @if($overview['stories']->isNotEmpty())
        <div class="{{ $card }}">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">Latest stories featuring you</h2>
            <ul class="mt-3 space-y-3">
                @foreach($overview['stories'] as $story)
                    <li>
                        <a href="{{ route('blog.show', $story->slug) }}" target="_blank" class="text-sm font-medium text-gray-900 dark:text-white hover:text-primary">{{ $story->title }}</a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $story->published_at->format('M j, Y') }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($overview['opportunities'])
        @include('dashboard.partials.perk-card', [
            'title' => 'Opportunities for you',
            'body' => $overview['opportunities'] === 1
                ? 'There is 1 open opportunity that fits your page.'
                : "There are {$overview['opportunities']} open opportunities that fit your page.",
            'action' => 'See opportunities',
            'url' => route('dashboard.opportunities'),
        ])
    @endif

    @if($overview['canBoost'])
        @include('dashboard.partials.perk-card', [
            'title' => 'Boost a release',
            'body' => 'Put a published piece in front of more people, on our homepage and social pages. This is a paid option.',
            'action' => 'See boost options',
            'url' => template_url('promote'),
        ])
    @endif

    @if($overview['live']->isNotEmpty())
        @include('dashboard.partials.perk-card', [
            'title' => 'Share your page',
            'body' => 'Download a QR card to print or post. Anyone who scans it lands on your creator page.',
            'action' => 'Get your QR card',
            'url' => $overview['live']->count() > 1
                ? route('dashboard.perks')
                : route('creators.show', $overview['live']->first()->slug).'#qr-card',
        ])
    @endif

    @include('dashboard.partials.perk-card', [
        'title' => 'Creator perks',
        'body' => 'Earn commission as a Postigniter partner, check your YouTube channel and use free writing tools.',
        'action' => 'See your perks',
        'url' => route('dashboard.perks'),
    ])
</div>
