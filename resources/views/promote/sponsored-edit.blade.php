<x-layouts.blog
    title="Edit your sponsored article"
    :metaDescription="'Edit your sponsored article and send it back to our editors.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-10">
    <a href="{{ route('dashboard.sponsored') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-primary mb-4">
        &larr; My sponsored articles
    </a>
    <h1 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-2">Edit and resubmit</h1>
    <p class="text-gray-600 dark:text-gray-400 mb-6 max-w-2xl">
        {{ $promotion->reference }} · {{ $promotion->package_name }} · {{ $promotion->formatted_amount }}.
        Nothing is charged until your article is approved.
    </p>

    @if(filled($promotion->review_note))
        <div class="max-w-3xl mb-8 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
            <p class="text-sm font-semibold text-amber-800 dark:text-amber-200 mb-1">What our editors asked you to change</p>
            <p class="text-sm text-amber-800 dark:text-amber-200 whitespace-pre-line">{{ $promotion->review_note }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-3xl mb-6 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4">
            <p class="text-sm font-semibold text-red-700 dark:text-red-300 mb-1">Please fix the following:</p>
            <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-300 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('sponsored.update', $promotion) }}" method="POST" enctype="multipart/form-data"
          x-data="{ submitting: false, body: @js(old('article_body', $promotion->article_body)), get words() { return this.body.trim() ? this.body.trim().split(/\s+/).length : 0 } }"
          x-on:submit="if (submitting) { $event.preventDefault(); return; } submitting = true"
          class="max-w-3xl space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="subject_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Company / brand name *</label>
            <input id="subject_name" name="subject_name" type="text" required maxlength="150" value="{{ old('subject_name', $promotion->subject_name) }}"
                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
        </div>
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Headline *</label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title', $promotion->title) }}"
                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
        </div>
        <div>
            <label for="article_body" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Article text *</label>
            <textarea id="article_body" name="article_body" rows="18" required maxlength="30000" x-model="body"
                      class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary"></textarea>
            <p class="text-xs mt-1" :class="words < {{ $minWords }} || words > {{ $maxWords }} ? 'text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400'">
                <span x-text="words"></span> words — between {{ number_format($minWords) }} and {{ number_format($maxWords) }} for this package.
                Plain text only; leave a blank line between paragraphs.
            </p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="primary_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link to include *</label>
                <input id="primary_url" name="primary_url" type="url" required maxlength="500" value="{{ old('primary_url', $promotion->primary_url) }}"
                       class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
            </div>
            <div>
                <label for="anchor_text" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link text *</label>
                <input id="anchor_text" name="anchor_text" type="text" required maxlength="120" value="{{ old('anchor_text', $promotion->anchor_text) }}"
                       class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
            </div>
        </div>
        <div>
            <label for="assets" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Images (up to 3, JPG/PNG/WebP, 8 MB each)</label>
            <input id="assets" name="assets[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                   class="block w-full text-sm text-gray-600 dark:text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:text-sm file:font-semibold file:text-gray-700 dark:file:text-gray-200 hover:file:bg-gray-200">
            @if($promotion->getMedia('assets')->isNotEmpty())
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Leave this empty to keep your current {{ $promotion->getMedia('assets')->count() }} image(s). Uploading new images replaces them.</p>
                <div class="mt-2 flex gap-2">
                    @foreach($promotion->getMedia('assets') as $media)
                        <img src="{{ $media->getUrl() }}" alt="" class="h-16 w-16 rounded object-cover">
                    @endforeach
                </div>
            @endif
        </div>
        <div>
            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes for our editors</label>
            <textarea id="description" name="description" rows="3" maxlength="2000"
                      class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('description', $promotion->description) }}</textarea>
        </div>

        <x-turnstile action="sponsored_article" />

        <button type="submit" :disabled="submitting"
                class="inline-flex items-center justify-center px-6 py-3 bg-primary text-white font-semibold rounded-md hover:bg-primary-hover disabled:opacity-60 transition-colors">
            <span x-show="!submitting">Resubmit for review</span>
            <span x-show="submitting" x-cloak>Sending…</span>
        </button>
    </form>
</section>

</x-layouts.blog>
