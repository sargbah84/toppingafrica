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

{{-- creatorId: contributors' own byline is the empty value; creators default to their first page, and so do releases.
     kind: a creator page starts on Release, a contributor byline can only be an article. --}}
@php
    $startAsRelease = ! $submission && ($startAsRelease ?? false) && $creators->isNotEmpty();
    $defaultCreatorId = $isContributor && ! $startAsRelease ? '' : (string) $creators->first()?->id;
@endphp
<form action="{{ $submission ? route('creator-submissions.update', $submission) : route('creator-submissions.store') }}" method="POST" enctype="multipart/form-data"
      x-data="{ submitting: false, creatorId: @js((string) old('creator_id', $submission ? (string) $submission->creator_id : $defaultCreatorId)), kind: @js(old('kind', $submission?->kind ?? ($defaultCreatorId !== '' ? 'release' : 'article'))) }"
      x-init="$watch('creatorId', (id, old) => { if (id === '') kind = 'article'; else if (old === '') kind = 'release' })"
      x-on:submit="if (submitting) { $event.preventDefault(); return; } submitting = true"
      class="max-w-3xl space-y-8">
    @csrf
    @if($submission) @method('PUT') @endif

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
                        {{-- Releases announce a creator's own work, so they need a creator page. --}}
                        @continue($key !== 'article' && $creators->isEmpty())
                        <option value="{{ $key }}" @if($key !== 'article') :disabled="creatorId === ''" @endif>{{ $label }}</option>
                    @endforeach
                </select>
                @if($isContributor)
                    <p x-show="creatorId === ''" class="text-xs text-gray-500 dark:text-gray-400 mt-1">Contributors write articles. Releases are for creator pages.</p>
                @endif
                <p x-show="kind === 'release'" x-cloak class="text-xs text-gray-500 dark:text-gray-400 mt-1">Announce something new you've made or done: a song, film, product, book, event or milestone.</p>
            </div>
        </div>

        @if($creators->isNotEmpty())
        <div x-show="kind === 'release'" x-cloak class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="release_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">What are you releasing? *</label>
                <select id="release_type" name="release_type" :required="kind === 'release'" :disabled="kind !== 'release'"
                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                    <option value="">Choose…</option>
                    @foreach($releaseTypes as $key => $type)
                        <option value="{{ $key }}" @selected(old('release_type', $submission?->release_type) === $key)>{{ $type['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="release_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Release date *</label>
                <input id="release_date" name="release_date" type="date" min="2000-01-01" max="{{ now()->addYear()->toDateString() }}"
                       :required="kind === 'release'" :disabled="kind !== 'release'"
                       value="{{ old('release_date', $submission?->release_date?->toDateString()) }}"
                       class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
            </div>
            <div class="sm:col-span-2">
                <label for="release_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Release link</label>
                <input id="release_url" name="release_url" type="url" maxlength="500" placeholder="https://" :disabled="kind !== 'release'"
                       value="{{ old('release_url', $submission?->release_url) }}"
                       class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Where people can listen, watch, buy or find out more. Shown as a button on your release.</p>
            </div>
        </div>
        @endif

        <div>
            <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Headline *</label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title', $submission?->title) }}"
                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
        </div>

        <div x-data="submissionEditor(@js(\App\Support\SubmissionHtml::fromInput((string) old('body', $submission?->body ?? ''))))">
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
                <input name="links[{{ $i }}][url]" type="url" maxlength="500" value="{{ old("links.$i.url", $submission?->links[$i]['url'] ?? '') }}" placeholder="https://"
                       aria-label="Link {{ $i + 1 }} URL"
                       class="sm:col-span-2 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                <input name="links[{{ $i }}][label]" type="text" maxlength="80" value="{{ old("links.$i.label", $submission?->links[$i]['label'] ?? '') }}" placeholder="Label, e.g. Listen on Spotify"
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
    @if($submission?->getMedia('images')->isNotEmpty())
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Leave this empty to keep your current {{ $submission->getMedia('images')->count() }} image(s). Uploading new images replaces them.</p>
        <div class="mt-2 flex gap-2">
            @foreach($submission->getMedia('images') as $media)
                <img src="{{ $media->getUrl() }}" alt="" class="h-16 w-16 rounded object-cover">
            @endforeach
        </div>
    @endif
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes for our editors</label>
        <textarea id="notes" name="notes" rows="3" maxlength="2000"
                  class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('notes', $submission?->notes) }}</textarea>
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
        <span x-show="!submitting">{{ $submission ? 'Resubmit for review' : 'Submit for review' }}</span>
        <span x-show="submitting" x-cloak>Sending…</span>
    </button>
</form>
