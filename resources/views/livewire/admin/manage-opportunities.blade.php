@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm';
    $label = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
    $hint = 'mt-1 text-xs text-gray-500 dark:text-gray-400';
    $link = 'font-medium text-indigo-600 dark:text-indigo-400 hover:underline';
    $check = 'rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500';
    $primary = 'rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50';
    $secondary = 'rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700';
@endphp

<div>
    <x-slot name="header">Opportunities</x-slot>

    @if(session('success'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-3 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-3 text-sm text-red-700 dark:text-red-300">{{ session('error') }}</div>
    @endif

    @if(! $isOpen)
        <div class="mb-6 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-300">
            <strong>Creators can't see this page yet.</strong>
            You have {{ $counts['live'] }} of the {{ config('opportunities.launch_target') }} live listings to aim for before opening it.
            <a href="{{ route('dashboard.opportunities') }}" target="_blank" class="font-semibold underline">Preview it</a>, then
            <button wire:click="setOpen(true)" wire:confirm="Show the Opportunities page to all creators?" class="font-semibold underline">open it to creators</button> when you are ready.
        </div>
    @endif

    @if($batch)
        <div wire:poll.10s class="mb-6 flex items-center justify-between gap-4 rounded-md bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-4 text-sm text-blue-800 dark:text-blue-300">
            <p><strong>Searching…</strong> {{ $batch->processedJobs() }} of {{ $batch->totalJobs }} steps done. You can leave this page; results appear under Suggested.</p>
            <button wire:click="stopFinding" wire:confirm="Stop the search? Suggestions found so far are kept." class="shrink-0 font-semibold underline">Stop</button>
        </div>
    @endif

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Things creators can apply for.
            {{ config('opportunities.weekly_search') ? 'New suggestions arrive every Monday.' : '' }}
            Open each link and check it before publishing.
            @if($isOpen)
                <button wire:click="setOpen(false)" wire:confirm="Hide the Opportunities page from creators?" class="{{ $link }}">Hide page from creators</button>
            @endif
        </p>
        <div class="flex flex-wrap items-center gap-3">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search…" aria-label="Search opportunities"
                   class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm w-48">
            <button wire:click="create" class="shrink-0 {{ $secondary }}">Add one</button>
            <button wire:click="openFinder" class="shrink-0 {{ $primary }}">Find with AI</button>
        </div>
    </div>

    <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex gap-x-6 overflow-x-auto" aria-label="Tabs">
            @foreach(\App\Livewire\Admin\ManageOpportunities::TABS as $key => $tab)
                <button wire:click="$set('filter', '{{ $key }}')"
                        class="whitespace-nowrap border-b-2 pb-3 px-1 text-sm font-medium transition {{ $filter === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700' }}">
                    {{ $tab }}
                    <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div class="space-y-4">
        @forelse($opportunities as $opportunity)
            <div wire:key="op-{{ $opportunity->id }}" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-sm text-gray-700 dark:text-gray-300">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $opportunity->title }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $opportunity->organizer }} · {{ $opportunity->type_label }} · {{ $opportunity->deadline ? 'Closes '.$opportunity->deadline->format('M j, Y') : 'No deadline' }}
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-4">
                        <button wire:click="edit({{ $opportunity->id }})" class="{{ $link }}">Edit</button>
                        @if($filter === 'live')
                            <button wire:click="unpublish({{ $opportunity->id }})" class="{{ $link }}">Unpublish</button>
                        @elseif($filter === 'dismissed')
                            <button wire:click="restore({{ $opportunity->id }})" class="{{ $link }}">Move to drafts</button>
                        @else
                            <button wire:click="publish({{ $opportunity->id }})" class="{{ $link }}">{{ $filter === 'ended' ? 'Publish again' : 'Publish' }}</button>
                            <button wire:click="dismiss({{ $opportunity->id }})" class="font-medium text-red-600 dark:text-red-400 hover:underline">Dismiss</button>
                        @endif
                    </div>
                </div>
                <p class="mt-2 whitespace-pre-line">{{ $opportunity->summary }}</p>
                <p class="mt-2 text-xs">
                    @if($opportunity->reward)<strong>Gets:</strong> {{ $opportunity->reward }} · @endif
                    <strong>For:</strong> {{ $opportunity->who_label }}, {{ $opportunity->where_label }}
                </p>
                <p class="mt-2 text-xs"><a href="{{ $opportunity->apply_url }}" target="_blank" rel="noopener nofollow" class="{{ $link }} break-all">{{ $opportunity->apply_url }}</a></p>
                @if($opportunity->discovery_note && in_array($filter, ['pending', 'dismissed'], true))
                    <p class="mt-2 rounded bg-gray-50 dark:bg-gray-900/50 p-2 text-xs">{{ $opportunity->discovery_note }}</p>
                @endif
            </div>
        @empty
            <p class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                {{ $search !== '' ? 'Nothing matches your search.' : 'Nothing here yet.' }}
            </p>
        @endforelse
    </div>

    <div class="mt-4">{{ $opportunities->links() }}</div>

    @if($showFinder)
        <div class="fixed inset-0 z-50 overflow-y-auto" wire:key="op-finder" x-data @keydown.escape.window="$wire.set('showFinder', false)">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/40" wire:click="$set('showFinder', false)"></div>
                <div class="relative w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 p-6 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="finder-title">
                    <h2 id="finder-title" class="text-lg font-bold text-gray-900 dark:text-white">Find opportunities with AI</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Searches the web for each type, reads each one's page and writes a listing for you to check. It runs in the background and uses AI credits.</p>
                    <fieldset class="mt-5 space-y-2">
                        <legend class="{{ $label }}">Types</legend>
                        @foreach(config('opportunities.types') as $key => $option)
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="findTypes" value="{{ $key }}" class="{{ $check }}">{{ $option['label'] }}</label>
                        @endforeach
                        <x-input-error :messages="$errors->get('findTypes')" class="mt-2" />
                    </fieldset>
                    <div class="mt-5">
                        <label for="find-country" class="{{ $label }}">Country</label>
                        <select id="find-country" wire:model="findCountry" class="{{ $input }}">
                            <option value="">All of Africa</option>
                            @foreach($countries as $country)<option value="{{ $country }}">{{ $country }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" wire:click="$set('showFinder', false)" class="{{ $secondary }}">Cancel</button>
                        <button type="button" wire:click="startFinding" wire:loading.attr="disabled" wire:target="startFinding" class="{{ $primary }}">Start search</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showForm)
        <div class="fixed inset-0 z-50 flex justify-end" wire:key="op-form-{{ $editingId ?? 'new' }}" x-data @keydown.escape.window="$wire.close()">
            <div class="absolute inset-0 bg-black/40" wire:click="close"></div>
            <div class="relative w-full max-w-2xl h-full flex flex-col bg-white dark:bg-gray-800 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="op-form-title">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h2 id="op-form-title" class="text-lg font-bold text-gray-900 dark:text-white">{{ $editingId ? 'Edit opportunity' : 'Add an opportunity' }}</h2>
                </div>
                <div class="flex-1 overflow-y-auto p-6 space-y-5">
                    <details class="rounded-md border border-gray-200 dark:border-gray-700 p-4 text-sm text-gray-700 dark:text-gray-300">
                        <summary class="cursor-pointer font-semibold text-gray-900 dark:text-white">What belongs on the list</summary>
                        <p class="mt-3 font-medium">List</p>
                        <ul class="mt-1 list-disc pl-5 space-y-1">@foreach(config('opportunities.listed') as $rule)<li>{{ $rule }}</li>@endforeach</ul>
                        <p class="mt-3 font-medium">Don't list</p>
                        <ul class="mt-1 list-disc pl-5 space-y-1">@foreach(config('opportunities.not_listed') as $rule)<li>{{ $rule }}</li>@endforeach</ul>
                    </details>
                    @foreach([
                        ['title', 'Title', 'text', 160, ''],
                        ['organizer', 'Organisation running it', 'text', 160, ''],
                        ['apply_url', 'Link to apply', 'url', 500, "The organisation's own page."],
                        ['reward', 'What they get (optional)', 'text', 160, 'For example: $5,000 grant and a week in Accra.'],
                        ['deadline', 'Deadline', 'date', null, 'Leave empty if there is none. It is then hidden '.config('opportunities.no_deadline_days').' days after publishing, so you can check it again.'],
                    ] as [$key, $text, $type, $max, $help])
                        <div>
                            <label for="op-{{ $key }}" class="{{ $label }}">{{ $text }}</label>
                            <input id="op-{{ $key }}" type="{{ $type }}" wire:model="form.{{ $key }}" @if($max) maxlength="{{ $max }}" @endif class="{{ $input }}">
                            @if($help)<p class="{{ $hint }}">{{ $help }}</p>@endif
                            <x-input-error :messages="$errors->get('form.'.$key)" class="mt-1" />
                        </div>
                    @endforeach
                    <div>
                        <label for="op-type" class="{{ $label }}">Type</label>
                        <select id="op-type" wire:model="form.type" class="{{ $input }}">
                            @foreach(config('opportunities.types') as $key => $option)<option value="{{ $key }}">{{ $option['label'] }}</option>@endforeach
                        </select>
                        <x-input-error :messages="$errors->get('form.type')" class="mt-1" />
                    </div>
                    <div>
                        <label for="op-summary" class="{{ $label }}">Summary</label>
                        <textarea id="op-summary" wire:model="form.summary" rows="5" maxlength="1000" class="{{ $input }}"></textarea>
                        <p class="{{ $hint }}">What it is, who can apply and what they need to send.</p>
                        <x-input-error :messages="$errors->get('form.summary')" class="mt-1" />
                    </div>
                    @foreach([['categories', 'Kinds of creators', 'Tick none if it suits everyone.', config('opportunities.categories')], ['countries', 'Countries', 'Tick none if all African countries can apply.', $countries]] as [$key, $text, $help, $options])
                        <fieldset>
                            <legend class="{{ $label }}">{{ $text }}</legend>
                            <p class="{{ $hint }}">{{ $help }}</p>
                            <div class="mt-2 max-h-48 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 gap-2 rounded-md border border-gray-200 dark:border-gray-700 p-3">
                                @foreach($options as $option)
                                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><input type="checkbox" wire:model="form.{{ $key }}" value="{{ $option }}" class="{{ $check }}">{{ $option }}</label>
                                @endforeach
                            </div>
                            <x-input-error :messages="collect($errors->get('form.'.$key.'.*'))->flatten()->all()" class="mt-1" />
                        </fieldset>
                    @endforeach
                </div>
                <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" wire:click="close" class="{{ $secondary }}">Cancel</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="{{ $secondary }}">Save</button>
                    <button type="button" wire:click="save(true)" wire:loading.attr="disabled" class="{{ $primary }}">Save and publish</button>
                </div>
            </div>
        </div>
    @endif
</div>
