<x-layouts.blog
    title="Edit and resubmit"
    :metaDescription="'Edit your submission and send it back to our editors.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-10">
    <a href="{{ route('dashboard.articles') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-primary mb-4">
        &larr; My articles
    </a>
    <h1 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-2">Edit and resubmit</h1>
    <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-2xl">
        {{ $submission->reference }} · {{ $submission->kind_label }}. Resubmitting doesn't use another of your free monthly submissions.
    </p>

    @if(filled($submission->review_note))
        <div class="max-w-3xl mb-8 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-200 mb-1">What our editors asked you to change</p>
            <p class="text-sm text-amber-800 dark:text-amber-200 whitespace-pre-line">{{ $submission->review_note }}</p>
        </div>
    @endif

    @include('creator-submissions.partials.form')
</section>

</x-layouts.blog>
