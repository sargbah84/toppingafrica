@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm';
    $label = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
    $hint = 'mt-1 text-xs text-gray-500 dark:text-gray-400';
    $link = 'font-medium text-indigo-600 dark:text-indigo-400 hover:underline';
@endphp

<div>
    <x-slot name="header">Tech Showcase</x-slot>

    @if(session('success'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-3 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-3 text-sm text-red-700 dark:text-red-300">{{ session('error') }}</div>
    @endif

    @if($showcasePage && ! $showcasePage->isPublished())
        <div class="mb-6 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-300">
            <strong>The showcase is hidden from visitors.</strong>
            You have {{ $counts['published'] }} of the {{ config('tech-showcase.launch_target') }} published products to aim for before opening it.
            <a href="{{ url('/'.$showcasePage->slug) }}" target="_blank" class="font-semibold underline">Preview it</a>,
            then <a href="{{ route('admin.pages.edit', $showcasePage) }}" class="font-semibold underline">publish the page</a> when you are ready.
        </div>
    @endif

    @if($batch)
        <div wire:poll.10s class="mb-6 rounded-md bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-4 text-sm text-blue-800 dark:text-blue-300">
            <div class="flex items-center justify-between gap-4">
                <p><strong>Finding products…</strong> {{ $batch->processedJobs() }} of {{ $batch->totalJobs }} steps done. You can leave this page; results appear under Found.</p>
                <button wire:click="stopFinding" wire:confirm="Stop the search? Products found so far are kept." class="shrink-0 font-semibold underline">Stop</button>
            </div>
            <div class="mt-3 h-1.5 rounded-full bg-blue-100 dark:bg-blue-900" role="progressbar" aria-valuenow="{{ $batch->progress() }}" aria-valuemin="0" aria-valuemax="100" aria-label="Search progress">
                <div class="h-1.5 rounded-full bg-blue-600" style="width: {{ $batch->progress() }}%"></div>
            </div>
        </div>
    @endif

    @if($claims->isNotEmpty())
        <div class="mb-6 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
            <h2 class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-700">Claims to review</h2>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($claims as $claim)
                    <li wire:key="claim-{{ $claim->id }}" class="p-4 text-sm text-gray-700 dark:text-gray-300">
                        <p><strong class="text-gray-900 dark:text-white">{{ $claim->user->name }}</strong> ({{ $claim->user->email }}) says they are <strong>{{ $claim->role }}</strong> at
                            <a href="{{ route('tech.show', $claim->product->slug) }}" target="_blank" class="{{ $link }}">{{ $claim->product->name }}</a>.</p>
                        <p class="mt-2 whitespace-pre-line break-words">{{ $claim->proof }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <input type="text" wire:model="claimNotes.{{ $claim->id }}" maxlength="1000" placeholder="Note to include if you decline (optional)" aria-label="Note for {{ $claim->user->name }}" class="{{ $input }} sm:max-w-sm">
                            <button wire:click="approveClaim({{ $claim->id }})" wire:confirm="Let {{ $claim->user->name }} edit this product, and email them?" class="rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Approve</button>
                            <button wire:click="declineClaim({{ $claim->id }})" wire:confirm="Decline this claim and email them?" class="font-medium text-red-600 dark:text-red-400 hover:underline">Decline</button>
                        </div>
                        <x-input-error :messages="$errors->get('claimNotes.'.$claim->id)" class="mt-1" />
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">Working tech products built by African or diaspora teams, or made mainly for African users.</p>
        <div class="flex flex-wrap items-center gap-3">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search products…" aria-label="Search products"
                   class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm w-64">
            <button wire:click="fetchImages" wire:loading.attr="disabled" wire:target="fetchImages" title="Adds each product's own site icon and a homepage screenshot" class="shrink-0 rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Get missing images</button>
            <button wire:click="create" class="shrink-0 rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Add product</button>
            <button wire:click="openFinder" class="shrink-0 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Find products</button>
        </div>
    </div>

    <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex gap-x-6 overflow-x-auto" aria-label="Tabs">
            @foreach(['all' => 'All', 'pending' => 'Found', 'published' => 'Published', 'draft' => 'Drafts', 'dismissed' => 'Dismissed'] as $key => $tab)
                <button wire:click="$set('filter', '{{ $key }}')"
                        class="whitespace-nowrap border-b-2 pb-3 px-1 text-sm font-medium transition {{ $filter === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300' }}">
                    {{ $tab }}
                    <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    @if($filter !== 'dismissed' && $products->isNotEmpty())
        <div class="mb-4 flex min-h-9 flex-wrap items-center gap-4 text-sm">
            @if($selected)
                <span class="font-medium text-gray-900 dark:text-white">{{ count($selected) }} selected</span>
                @if($filter !== 'published')
                    <button wire:click="publishSelected" wire:confirm="Publish the selected products?" class="rounded-md bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-500">Publish selected</button>
                @endif
                @if(in_array($filter, ['all', 'published'], true))
                    <button wire:click="unpublishSelected" wire:confirm="Move the selected products to drafts?" class="{{ $link }}">Unpublish selected</button>
                @endif
                @if($filter === 'pending')
                    <button wire:click="dismissSelected" wire:confirm="Dismiss the selected products? They won't be suggested again." class="font-medium text-red-600 dark:text-red-400 hover:underline">Dismiss selected</button>
                @endif
                <button wire:click="$set('selected', [])" class="{{ $link }}">Clear</button>
            @elseif($readyCount && in_array($filter, ['all', 'pending'], true))
                <button wire:click="publishAllReady" wire:confirm="Publish all {{ $readyCount }} products that passed every check?" class="rounded-md bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-500">Publish all {{ $readyCount }} ready</button>
                <button wire:click="selectReady" class="{{ $link }}">Select them instead</button>
                <span class="text-gray-500 dark:text-gray-400">Ready means every detail is filled in and the website works.</span>
            @else
                <span class="text-gray-500 dark:text-gray-400">Tick products to publish or change several at once.</span>
            @endif
        </div>
    @endif

    <div class="relative overflow-x-auto bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    @if($filter !== 'dismissed')<th class="pl-4 py-3 w-8"><input type="checkbox" wire:click="toggleSelection(@js($products->pluck('id')))" @checked($products->isNotEmpty() && $products->pluck('id')->diff($selected)->isEmpty()) aria-label="Select all on this page" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500"></th>@endif
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Views</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($products as $product)
                    <tr wire:key="tp-{{ $product->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        @if($filter !== 'dismissed')
                            <td class="pl-4 py-3"><input type="checkbox" wire:model.live="selected" value="{{ $product->id }}" aria-label="Select {{ $product->name }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500"></td>
                        @endif
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @include('tech.partials.logo', ['product' => $product, 'size' => 'w-10 h-10 text-base'])
                                <div class="min-w-0">
                                    <div class="font-medium text-gray-900 dark:text-white truncate max-w-xs">{{ $product->name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">{{ $product->tagline }}</div>
                                    @if(in_array($product->status, ['pending', 'dismissed'], true))
                                        <div class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                            {{ $product->founders }}@if($product->founders && $product->website_url) · @endif
                                            @if($product->website_url)<a href="{{ $product->website_url }}" target="_blank" rel="noopener nofollow" class="{{ $link }}">{{ \App\Services\TechProductDiscovery::host($product->website_url) ?? 'Website' }}</a>@endif
                                        </div>
                                        @if($product->discovery_note)<div class="mt-1 text-xs text-gray-500 dark:text-gray-400 max-w-md">{{ $product->discovery_note }}</div>@endif
                                    @endif
                                    @if($product->owner)
                                        <div class="mt-1 text-xs text-gray-600 dark:text-gray-300">Managed by {{ $product->owner->name }}
                                            · <button wire:click="removeOwner({{ $product->id }})" wire:confirm="Remove {{ $product->owner->name }} as owner? They won't be able to edit this product." class="{{ $link }}">Remove</button></div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $product->category }}
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $product->type_label }} · {{ $product->country }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' => $product->isPublished(),
                                'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' => $product->status === 'pending',
                                'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => in_array($product->status, ['draft', 'dismissed'], true),
                            ])>{{ ['pending' => 'Found', 'published' => 'Published', 'dismissed' => 'Dismissed'][$product->status] ?? 'Draft' }}</span>
                            @if($product->status === 'pending' && ! $product->site_read_at)
                                <div class="mt-1 text-xs text-amber-700 dark:text-amber-400">Check the website: it didn't load properly for us</div>
                            @endif
                            @if($product->owner_edited_at)
                                <div class="mt-1 text-xs text-amber-700 dark:text-amber-400">Edited by owner · <button wire:click="markChecked({{ $product->id }})" class="underline">Mark as checked</button></div>
                            @endif
                            @if($product->is_featured)
                                <span class="ml-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">Featured</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ number_format($product->views_count) }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4 whitespace-nowrap">
                                <button wire:click="edit({{ $product->id }})" class="{{ $link }}">Edit</button>
                                <a href="{{ route('tech.show', $product->slug) }}" target="_blank" class="{{ $link }}">View</a>
                                @if($product->status === 'dismissed')
                                    <button wire:click="restore({{ $product->id }})" class="{{ $link }}">Restore</button>
                                @else
                                    @if($product->status !== 'pending')
                                        <button wire:click="toggleFeatured({{ $product->id }})" class="{{ $link }}">{{ $product->is_featured ? 'Unfeature' : 'Feature' }}</button>
                                    @endif
                                    <button wire:click="togglePublished({{ $product->id }})" class="{{ $link }}">{{ $product->isPublished() ? 'Unpublish' : 'Publish' }}</button>
                                @endif
                                @if($product->status === 'pending')
                                    <button wire:click="dismiss({{ $product->id }})" class="font-medium text-red-600 dark:text-red-400 hover:underline">Dismiss</button>
                                @elseif($product->status !== 'dismissed')
                                    <button wire:click="delete({{ $product->id }})" wire:confirm="Delete this product and its images? This cannot be undone."
                                            class="font-medium text-red-600 dark:text-red-400 hover:underline">Delete</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">{{ $search !== '' ? 'No products match your search.' : 'No products here yet. Use Find products to search the web for them.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>

    @if($showFinder)
        <div class="fixed inset-0 z-50 overflow-y-auto" wire:key="tech-finder" x-data @keydown.escape.window="$wire.set('showFinder', false)">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="fixed inset-0 bg-black/40" wire:click="$set('showFinder', false)"></div>
                <div class="relative w-full max-w-2xl rounded-lg bg-white dark:bg-gray-800 p-6 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="finder-title">
                    <h2 id="finder-title" class="text-lg font-bold text-gray-900 dark:text-white">Find products</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Searches the web for up to {{ config('tech-showcase.discovery.per_category') }} products per category, checks each one against our guidelines and writes its listing. It runs in the background, about a minute per category. Nothing is published until you approve it.</p>

                    <fieldset class="mt-5">
                        <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Categories</legend>
                        <div class="mt-1 flex gap-4 text-xs">
                            <button type="button" @click="$wire.findCategories = @js(config('tech-showcase.categories'))" class="{{ $link }}">Select all</button>
                            <button type="button" @click="$wire.findCategories = []" class="{{ $link }}">Clear</button>
                        </div>
                        <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach(config('tech-showcase.categories') as $text)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" wire:model="findCategories" value="{{ $text }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">{{ $text }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('findCategories')" class="mt-2" />
                    </fieldset>

                    <div class="mt-5">
                        <label for="find-country" class="{{ $label }}">Country</label>
                        <select id="find-country" wire:model="findCountry" class="{{ $input }}">
                            <option value="">All of Africa</option>
                            @foreach(array_diff(config('tech-showcase.countries'), ['Pan-African']) as $text)<option value="{{ $text }}">{{ $text }}</option>@endforeach
                        </select>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" wire:click="$set('showFinder', false)" class="rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">Cancel</button>
                        <button type="button" wire:click="startFinding" wire:loading.attr="disabled" wire:target="startFinding" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50">Start search</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($showForm)
        <div class="fixed inset-0 z-50 flex justify-end" wire:key="tech-form-{{ $editing?->id ?? 'new' }}"
             x-data="@include('tech.partials.image-picker-data')"
             @keydown.escape.window="$wire.close()">
            <div class="absolute inset-0 bg-black/40" wire:click="close"></div>
            <div class="relative w-full max-w-2xl h-full flex flex-col bg-white dark:bg-gray-800 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="tech-form-title">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h2 id="tech-form-title" class="text-lg font-bold text-gray-900 dark:text-white">{{ $editing ? 'Edit '.$editing->name : 'Add product' }}</h2>
                    <button type="button" wire:click="close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Close">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-5">
                    <details class="rounded-md border border-gray-200 dark:border-gray-700 p-4 text-sm text-gray-700 dark:text-gray-300" @if(! $editing) open @endif>
                        <summary class="cursor-pointer font-semibold text-gray-900 dark:text-white">What belongs in the showcase</summary>
                        <p class="mt-3 font-medium">List</p>
                        <ul class="mt-1 list-disc pl-5 space-y-1">@foreach(config('tech-showcase.listed') as $rule)<li>{{ $rule }}</li>@endforeach</ul>
                        <p class="mt-3 font-medium">Don't list</p>
                        <ul class="mt-1 list-disc pl-5 space-y-1">@foreach(config('tech-showcase.not_listed') as $rule)<li>{{ $rule }}</li>@endforeach</ul>
                    </details>

                    <div>
                        <label for="tp-name" class="{{ $label }}">Product name</label>
                        <input id="tp-name" type="text" wire:model="form.name" maxlength="120" class="{{ $input }}">
                        <x-input-error :messages="$errors->get('form.name')" class="mt-1" />
                    </div>
                    <div>
                        <label for="tp-tagline" class="{{ $label }}">Short summary</label>
                        <input id="tp-tagline" type="text" wire:model="form.tagline" maxlength="160" class="{{ $input }}">
                        <p class="{{ $hint }}">One sentence on what it does, up to 160 characters.</p>
                        <x-input-error :messages="$errors->get('form.tagline')" class="mt-1" />
                    </div>
                    <div>
                        <label for="tp-description" class="{{ $label }}">Description</label>
                        <textarea id="tp-description" wire:model="form.description" rows="7" maxlength="5000" class="{{ $input }}"></textarea>
                        <p class="{{ $hint }}">Plain text, in our own words. Leave a blank line between paragraphs.</p>
                        <x-input-error :messages="$errors->get('form.description')" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="tp-type" class="{{ $label }}">Type</label>
                            <select id="tp-type" wire:model="form.type" class="{{ $input }}">
                                @foreach(config('tech-showcase.types') as $key => $text)<option value="{{ $key }}">{{ $text }}</option>@endforeach
                            </select>
                            <x-input-error :messages="$errors->get('form.type')" class="mt-1" />
                        </div>
                        <div>
                            <label for="tp-category" class="{{ $label }}">Category</label>
                            <select id="tp-category" wire:model="form.category" class="{{ $input }}">
                                <option value="">Choose a category</option>
                                @foreach(config('tech-showcase.categories') as $text)<option value="{{ $text }}">{{ $text }}</option>@endforeach
                            </select>
                            <x-input-error :messages="$errors->get('form.category')" class="mt-1" />
                        </div>
                        <div>
                            <label for="tp-connection" class="{{ $label }}">Link to Africa</label>
                            <select id="tp-connection" wire:model="form.africa_connection" class="{{ $input }}">
                                @foreach(config('tech-showcase.connections') as $key => $text)<option value="{{ $key }}">{{ $text }}</option>@endforeach
                            </select>
                            <x-input-error :messages="$errors->get('form.africa_connection')" class="mt-1" />
                        </div>
                        <div>
                            <label for="tp-country" class="{{ $label }}">African country</label>
                            <select id="tp-country" wire:model="form.country" class="{{ $input }}">
                                <option value="">Choose a country</option>
                                @foreach(config('tech-showcase.countries') as $text)<option value="{{ $text }}">{{ $text }}</option>@endforeach
                            </select>
                            <p class="{{ $hint }}">For diaspora teams, the country they come from.</p>
                            <x-input-error :messages="$errors->get('form.country')" class="mt-1" />
                        </div>
                        <div>
                            <label for="tp-founders" class="{{ $label }}">Founder or team</label>
                            <input id="tp-founders" type="text" wire:model="form.founders" maxlength="255" class="{{ $input }}">
                            <x-input-error :messages="$errors->get('form.founders')" class="mt-1" />
                        </div>
                        <div>
                            <label for="tp-year" class="{{ $label }}">Launch year (optional)</label>
                            <input id="tp-year" type="number" wire:model="form.launched_year" min="1980" max="{{ now()->year }}" class="{{ $input }}">
                            <x-input-error :messages="$errors->get('form.launched_year')" class="mt-1" />
                        </div>
                    </div>

                    <fieldset class="space-y-4">
                        <legend class="text-sm font-semibold text-gray-900 dark:text-white">Links (at least one)</legend>
                        @foreach(['website_url' => 'Website', 'app_store_url' => 'App Store', 'play_store_url' => 'Google Play'] as $key => $text)
                            <div>
                                <label for="tp-{{ $key }}" class="{{ $label }}">{{ $text }}</label>
                                <input id="tp-{{ $key }}" type="url" wire:model="form.{{ $key }}" placeholder="https://" class="{{ $input }}">
                                <x-input-error :messages="$errors->get('form.'.$key)" class="mt-1" />
                            </div>
                        @endforeach
                    </fieldset>

                    <fieldset class="space-y-4">
                        <legend class="text-sm font-semibold text-gray-900 dark:text-white">Images (optional)</legend>
                        <p class="{{ $hint }}">Only use images the owner gave us or that we are licensed to use. Don't copy them from Google, news sites or the app stores.</p>

                        @include('tech.partials.image-fields', ['product' => $editing])
                        @if($editing?->logo_url)
                            <button type="button" wire:click="deleteLogo" wire:confirm="Remove this logo?" class="text-sm font-medium text-red-600 dark:text-red-400 hover:underline">Remove current logo</button>
                        @endif

                        <div>
                            <label for="tp-source" class="{{ $label }}">Where the images came from</label>
                            <input id="tp-source" type="text" wire:model="form.image_source" maxlength="500" placeholder="Example: sent by the founder by email, 19 Dec 2026" class="{{ $input }}">
                            <p class="{{ $hint }}">Required with images. Kept as our record of permission and never shown to visitors.</p>
                            <x-input-error :messages="$errors->get('form.image_source')" class="mt-1" />
                        </div>
                    </fieldset>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    @if($errors->any())
                        <p class="mr-auto text-sm text-red-600 dark:text-red-400" role="alert">Please fix the highlighted fields.</p>
                    @endif
                    <button type="button" @click="$wire.save(false, logo, shots)" wire:loading.attr="disabled" wire:target="save"
                            class="rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50">
                        {{ $editing?->isPublished() ? 'Save changes' : 'Save draft' }}
                    </button>
                    @unless($editing?->isPublished())
                        <button type="button" @click="$wire.save(true, logo, shots)" wire:loading.attr="disabled" wire:target="save"
                                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-50">Save and publish</button>
                    @endunless
                </div>
            </div>
        </div>
    @endif
</div>
