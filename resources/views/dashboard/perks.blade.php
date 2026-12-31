<x-layouts.blog
    title="Perks"
    :metaDescription="'Free perks for creators on Topping Africa.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0">
            <div class="mb-6">
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Perks</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Free things you can use as a Topping Africa creator.</p>
            </div>

            {{-- Featured --}}
            <div class="bg-primary/5 dark:bg-primary/10 rounded-xl border border-primary/20 p-5 mb-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $featured['title'] }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">{{ $featured['body'] }}</p>
                <ul class="mt-3 space-y-1 list-disc pl-5 text-sm text-gray-600 dark:text-gray-300">
                    @foreach($featured['points'] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
                <a href="{{ $featured['url'] }}" target="_blank" rel="nofollow sponsored noopener"
                   class="inline-flex items-center justify-center mt-4 px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">
                    {{ $featured['action'] }}
                </a>
            </div>

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">With your creator page</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                @include('dashboard.partials.perk-card', [
                    'title' => 'Free articles and releases',
                    'body' => $submissionLimit > 0
                        ? "Send us up to {$submissionLimit} a month. Our editors review each one before it is published. You have {$submissionsLeft} left this month."
                        : 'Once your creator page is live, you can send us articles and releases for free.',
                    'action' => $submissionsLeft > 0 ? 'Submit one' : 'See my articles',
                    'url' => $submissionsLeft > 0 ? route('creator-submissions.create') : route('dashboard.articles'),
                ])
                @foreach($creators as $creator)
                    @include('dashboard.partials.perk-card', [
                        'title' => $creators->count() > 1 ? "QR card for {$creator->name}" : 'Your QR card',
                        'body' => 'Download a card to print or share. Anyone who scans it lands on your creator page.',
                        'action' => 'Get the card',
                        'url' => route('creators.show', $creator->slug).'#qr-card',
                    ])
                @endforeach
            </div>

            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">Free tools from Postigniter</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($tools as $tool)
                    @include('dashboard.partials.perk-card', $tool + ['external' => true])
                @endforeach
            </div>

            <p class="mt-6 text-xs text-gray-500 dark:text-gray-400">Disclosure: Topping Africa and Postigniter have the same owner.</p>
        </div>
    </div>
</section>

</x-layouts.blog>
