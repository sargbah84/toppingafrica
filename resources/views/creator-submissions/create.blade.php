<x-layouts.blog
    title="Submit an article or release"
    :metaDescription="'Submit an article or release about your work to Topping Africa.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-10">
    <a href="{{ route('dashboard.articles') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-primary mb-4">
        &larr; My articles
    </a>
    <h1 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-2">Submit an article or release</h1>

    @php($isCreator = auth()->user()->hasRole('creator'))
    @if($limit === 0)
        <div class="max-w-2xl rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                @if($isCreator)
                    You can submit for free once your creator page is live.
                @else
                    Free submissions are for creators with a live Topping Africa page and for approved contributors.
                    Set up (or claim) your creator page, or apply to write for us as a contributor.
                @endif
            </p>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                <a href="{{ route('creators.submit') }}" class="text-sm font-semibold text-primary hover:underline">Set up your creator page →</a>
                @include('contributor.partials.apply-link')
            </div>
            @unless($isCreator)
                <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                    Need it published now? <a href="{{ route('sponsored.create') }}" class="text-primary hover:underline">Submit a sponsored article</a> instead.
                </p>
            @endunless
        </div>
    @elseif($remaining === 0)
        <div class="max-w-2xl rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-6">
            <p class="text-sm text-amber-800 dark:text-amber-200">
                You've used your {{ $limit }} free submissions for this month. They reset on {{ now()->addMonthNoOverflow()->startOfMonth()->format('F j') }}.
            </p>
            @if($isCreator)
                <p class="mt-2 text-sm text-amber-800 dark:text-amber-200">
                    Until then, you can boost a piece we've already published.
                    <a href="{{ template_url('promote') }}" class="font-semibold text-primary hover:underline">See boost options →</a>
                </p>
            @else
            <p class="mt-2 text-sm text-amber-800 dark:text-amber-200">
                Want to publish more now? A <strong>sponsored article</strong> is reviewed within 2 business days and you only pay if it's approved.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('sponsored.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2 bg-primary text-white text-sm font-semibold rounded-md hover:bg-primary-hover transition-colors">
                    Submit a sponsored article
                </a>
                <a href="{{ template_url('promote') }}#sponsored" class="inline-flex items-center text-sm font-semibold text-primary hover:underline">See pricing</a>
            </div>
            @endif
        </div>
    @else
        <p class="text-gray-600 dark:text-gray-400 mb-8 max-w-2xl">
            {{ $remaining }} of {{ $limit }} submissions left this month. Our editors review every piece and may edit it
            for length and style. {{ $isContributor ? 'Contributor pieces are published under your own name.' : 'Published pieces are linked to your creator page.' }}
            Want it on the homepage or shared on our socials?
            <a href="{{ template_url('promote') }}" class="text-primary hover:underline">See promotion packages</a>.
        </p>

        @include('creator-submissions.partials.form', ['submission' => null])
    @endif
</section>

</x-layouts.blog>
