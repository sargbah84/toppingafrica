<x-layouts.blog
    title="Submit an article or press release"
    :metaDescription="'Submit an article or press release about your work to Topping Africa.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-10">
    <a href="{{ route('dashboard.articles') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400 hover:text-primary mb-4">
        &larr; My articles
    </a>
    <h1 class="text-2xl md:text-3xl font-black text-gray-900 dark:text-white mb-2">Submit an article or press release</h1>

    @if($limit === 0)
        <div class="max-w-2xl rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6">
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Free submissions are for creators with a live Topping Africa page and for approved contributors.
                Set up (or claim) your creator page, or apply to write for us as a contributor.
            </p>
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                <a href="{{ route('creators.submit') }}" class="text-sm font-semibold text-primary hover:underline">Set up your creator page →</a>
                @include('contributor.partials.apply-link')
            </div>
            <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                Need it published now? <a href="{{ route('sponsored.create') }}" class="text-primary hover:underline">Submit a sponsored article</a> instead.
            </p>
        </div>
    @elseif($remaining === 0)
        <div class="max-w-2xl rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-6">
            <p class="text-sm text-amber-800 dark:text-amber-200">
                You've used your {{ $limit }} free submissions for this month. They reset on {{ now()->addMonthNoOverflow()->startOfMonth()->format('F j') }}.
            </p>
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
        </div>
    @else
        <p class="text-gray-600 dark:text-gray-400 mb-8 max-w-2xl">
            {{ $remaining }} of {{ $limit }} submissions left this month. Our editors review every piece and may edit it
            for length and style. {{ $isContributor ? 'Contributor pieces are published under your own name.' : 'Published pieces are linked to your creator page.' }}
            Want it on the homepage or shared on our socials?
            <a href="{{ template_url('promote') }}" class="text-primary hover:underline">See promotion packages</a>.
        </p>

        @if($errors->any())
            <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4">
                <p class="text-sm font-semibold text-red-700 dark:text-red-300 mb-1">Please fix the following:</p>
                <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-300 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('creator-submissions.partials.editor-script')

        {{-- creatorId: contributors' own byline is the empty value; creators default to their first page. --}}
        <form action="{{ route('creator-submissions.store') }}" method="POST" enctype="multipart/form-data"
              x-data="{ submitting: false, creatorId: @js((string) old('creator_id', $isContributor ? '' : (string) $creators->first()?->id)), kind: @js(old('kind', 'article')) }"
              x-init="$watch('creatorId', id => { if (id === '') kind = 'article' })"
              x-on:submit="if (submitting) { $event.preventDefault(); return; } submitting = true"
              class="max-w-3xl space-y-8">
            @csrf

            <fieldset class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    @if($creators->isNotEmpty())
                    <div>
                        <label for="creator_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ $isContributor ? 'Publish as *' : 'Creator page *' }}</label>
                        <select id="creator_id" name="creator_id" @required(! $isContributor) x-model="creatorId"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                            @if($isContributor)
                                <option value="">Contributor — byline {{ auth()->user()->name }}</option>
                            @endif
                            @foreach($creators as $creator)
                                <option value="{{ $creator->id }}">{{ $isContributor ? 'Creator page — '.$creator->name : $creator->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @else
                    <div>
                        <p class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Byline</p>
                        <p class="py-2 text-sm text-gray-900 dark:text-white">{{ auth()->user()->name }} <span class="text-gray-500 dark:text-gray-400">(contributor)</span></p>
                    </div>
                    @endif
                    <div>
                        <label for="kind" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type *</label>
                        <select id="kind" name="kind" required x-model="kind"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                            @foreach($kinds as $key => $label)
                                {{-- Press releases announce a creator's own work, so they need a creator page. --}}
                                @continue($key !== 'article' && $creators->isEmpty())
                                <option value="{{ $key }}" @if($key !== 'article') :disabled="creatorId === ''" @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($isContributor)
                            <p x-show="creatorId === ''" class="text-xs text-gray-500 dark:text-gray-400 mt-1">Contributors write articles. Press releases are for creator pages.</p>
                        @endif
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Headline *</label>
                    <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title') }}"
                           class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                </div>

                <div x-data="submissionEditor(@js(\App\Support\SubmissionHtml::fromInput((string) old('body', ''))))">
                    <label id="body-label" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Text *</label>
                    <div class="rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
                        <div class="flex flex-wrap items-center gap-1 border-b border-gray-200 dark:border-gray-700 px-2 py-1.5" role="toolbar" aria-label="Formatting">
                            @foreach([
                                ['bold', 'Bold', '<strong>B</strong>', "cmd('bold')"],
                                ['italic', 'Italic', '<em class="font-serif">I</em>', "cmd('italic')"],
                                ['h2', 'Heading', 'H2', "block('h2')"],
                                ['h3', 'Subheading', 'H3', "block('h3')"],
                                ['ul', 'Bulleted list', '&bull; List', "cmd('insertUnorderedList')"],
                                ['ol', 'Numbered list', '1. List', "cmd('insertOrderedList')"],
                                ['blockquote', 'Quote', '&ldquo; Quote', "block('blockquote')"],
                            ] as [$state, $title, $label, $action])
                                <button type="button" title="{{ $title }}" aria-label="{{ $title }}" @mousedown.prevent="{{ $action }}"
                                        :aria-pressed="active.{{ $state }} ? 'true' : 'false'"
                                        :class="active.{{ $state }} ? 'bg-gray-200 dark:bg-gray-600 text-gray-900 dark:text-white' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                                        class="px-2 py-1 rounded text-xs font-semibold">{!! $label !!}</button>
                            @endforeach
                            <button type="button" title="Clear formatting" aria-label="Clear formatting" @mousedown.prevent="clear()"
                                    class="ml-auto px-2 py-1 rounded text-xs text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">Clear</button>
                        </div>
                        <div class="relative">
                            <p x-show="words === 0" class="pointer-events-none absolute left-4 top-3 text-gray-400 dark:text-gray-500 text-sm sm:text-base">
                                Write or paste your text here. Use the toolbar for headings, lists and bold or italic text.
                            </p>
                            <div x-ref="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="body-label"
                                 @input="sync()" @paste="paste($event)" @keyup="refresh()" @mouseup="refresh()"
                                 class="prose prose-sm sm:prose-base dark:prose-invert max-w-none min-h-96 px-4 py-3 focus:outline-none"></div>
                        </div>
                    </div>
                    <input type="hidden" name="body" :value="html">
                    <p class="text-xs mt-1" :class="words < {{ $minWords }} || words > {{ $maxWords }} ? 'text-red-600 dark:text-red-400' : 'text-gray-500 dark:text-gray-400'">
                        <span x-text="words"></span> words — between {{ number_format($minWords) }} and {{ number_format($maxWords) }}.
                        Pasted text keeps its paragraphs but not its styling. Put web addresses in the Links fields below, not in the text.
                    </p>
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Links (up to {{ $maxLinks }})</legend>
                @for($i = 0; $i < $maxLinks; $i++)
                    <div class="grid gap-3 sm:grid-cols-3">
                        <input name="links[{{ $i }}][url]" type="url" maxlength="500" value="{{ old("links.$i.url") }}" placeholder="https://"
                               aria-label="Link {{ $i + 1 }} URL"
                               class="sm:col-span-2 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                        <input name="links[{{ $i }}][label]" type="text" maxlength="80" value="{{ old("links.$i.label") }}" placeholder="Label, e.g. Listen on Spotify"
                               aria-label="Link {{ $i + 1 }} label"
                               class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                    </div>
                @endfor
                <p class="text-xs text-gray-500 dark:text-gray-400">Shown at the end of your article.</p>
            </fieldset>

            <div>
                <label for="images" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Images (up to {{ $maxImages }}, JPG/PNG/WebP, 8 MB each)</label>
                <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-gray-600 dark:text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:text-sm file:font-semibold file:text-gray-700 dark:file:text-gray-200 hover:file:bg-gray-200">
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">The first image is used as the cover photo.</p>
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes for our editors</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"
                          class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('notes') }}</textarea>
            </div>

            <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="rights_confirmed" value="1" required @checked(old('rights_confirmed'))
                       class="mt-0.5 rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary">
                <span>The text is original or mine to publish, I own or have permission to use the images, and I understand Topping Africa may edit or decline it
                    (for example if it isn't relevant to Africa or its diaspora, or reads as an advert).</span>
            </label>

            <x-turnstile action="creator_submission" />

            <button type="submit" :disabled="submitting"
                    class="inline-flex items-center justify-center px-6 py-3 bg-primary text-white font-semibold rounded-md hover:bg-primary-hover disabled:opacity-60 transition-colors">
                <span x-show="!submitting">Submit for review</span>
                <span x-show="submitting" x-cloak>Sending…</span>
            </button>
        </form>
    @endif
</section>

</x-layouts.blog>
