<div>
    <x-slot name="header">Manage Creators</x-slot>

    {{-- Filter Tabs --}}
    <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex gap-x-6" aria-label="Tabs">
            @foreach([
                'all' => 'All',
                'pending' => 'Pending',
                'published' => 'Published',
                'claimed' => 'Claimed',
                'pending_edits' => 'Pending Edits',
                'rejected' => 'Rejected Names',
                'duplicates' => 'Possible Duplicates',
            ] as $key => $label)
                <button wire:click="$set('filter', '{{ $key }}')"
                        class="whitespace-nowrap border-b-2 pb-3 px-1 text-sm font-medium transition {{ $filter === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300' }}">
                    {{ $label }}
                    <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">
                        {{ $counts[$key] }}
                    </span>
                </button>
            @endforeach
        </nav>
    </div>

    @if($filter === 'rejected')
        {{-- Names from external posts that failed web verification --}}
        <livewire:admin.creator-candidates />
    @elseif($filter === 'duplicates')
        {{-- Records that are probably the same person --}}
        <livewire:admin.creator-duplicates />
    @else
    {{-- Search + Actions Bar --}}
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-3">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search creators..."
                   class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm w-64">

            <select wire:model.live="countryFilter"
                    class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All countries</option>
                @foreach($availableCountries as $country)
                    <option value="{{ $country }}">{{ $country }}</option>
                @endforeach
            </select>

            <select wire:model.live="followerFilter"
                    class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All followers</option>
                <option value="none">No followers</option>
                <option value="1k">1K – 10K</option>
                <option value="10k">10K – 50K</option>
                <option value="50k">50K – 100K</option>
                <option value="100k">100K – 500K</option>
                <option value="500k">500K+</option>
            </select>

            <select wire:model.live="perPage"
                    class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="10">10 / page</option>
                <option value="20">20 / page</option>
                <option value="50">50 / page</option>
                <option value="100">100 / page</option>
                <option value="200">200 / page</option>
            </select>

            @if(count($selected) > 0 && $filter !== 'claimed')
                <button type="button" @click="window.tcModal.confirm(@js('Approve '.count($selected).' selected creators?'), {variant:'default', confirmText:'Approve'}).then(ok => ok && $wire.bulkApprove())"
                        class="inline-flex items-center px-3 py-1.5 bg-green-600 text-white text-xs font-semibold rounded-md hover:bg-green-700 transition">
                    Approve {{ count($selected) }} selected
                </button>
            @endif

            @if(count($selected) > 0)
                <button type="button" @click="window.tcModal.confirm(@js('Re-pull '.count($selected).' selected creators from AI? This dispatches background jobs and may take a while.'), {variant:'default', confirmText:'Re-pull'}).then(ok => ok && $wire.bulkRepull())"
                        class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700 transition">
                    Re-pull {{ count($selected) }} selected
                </button>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <button wire:click="openAddModal"
                    class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Add Creator
            </button>
            <button wire:click="openGenerateModal"
                    class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700 transition">
                <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 00-2.455 2.456z"/>
                </svg>
                Generate New
            </button>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr>
                    <th class="w-10 px-4 py-3">
                        <input wire:model.live="selectAll" type="checkbox"
                               class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Creator</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Country</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Followers</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($creators as $creator)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition">
                        <td class="px-4 py-3">
                            <input wire:model.live="selected" type="checkbox" value="{{ $creator->id }}"
                                   class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if($creator->profile_image_url)
                                    <img src="{{ $creator->profile_image_url }}" alt="{{ $creator->name }}"
                                         class="w-9 h-9 rounded-full object-cover">
                                @else
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold"
                                         style="background-color: {{ $creator->avatar_color }}">
                                        {{ $creator->initials }}
                                    </div>
                                @endif
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $creator->name }}</div>
                                    @if($creator->contact_email)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $creator->contact_email }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $creator->country }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400">
                                {{ $creator->category }}
                            </span>
                            @if($creator->is_rising)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400">Rising</span>
                            @endif
                            @if($creator->is_trending)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-pink-100 text-pink-700 dark:bg-pink-900/30 dark:text-pink-400">Trending</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($creator->follower_count)
                                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ \App\Support\FollowerFormat::short($creator->follower_count) }}</span>
                                @if($creator->follower_platform)
                                    <span class="text-xs text-gray-400 dark:text-gray-500 ml-0.5">{{ ucfirst($creator->follower_platform) }}</span>
                                @endif
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500">&mdash;</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusClasses = match($creator->status) {
                                    'published' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                    'claimed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                    'changes_requested' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
                                    default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusClasses }}">
                                {{ \Illuminate\Support\Str::headline($creator->status) }}
                            </span>
                            @if(in_array($creator->status, ['pending', 'changes_requested'], true) && $creator->user_id)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">{{ $creator->isResubmission() ? 'Resubmitted' : 'User submitted' }}</span>
                            @endif
                            @if($creator->pending_claim_edit)
                                <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                    Edits pending
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" wire:click="openPreview({{ $creator->id }})" title="Preview" aria-label="Preview {{ $creator->name }}"
                                        class="p-1.5 rounded text-gray-500 hover:text-gray-800 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-gray-200 dark:hover:bg-gray-700">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                </button>
                                @if(in_array($creator->status, ['pending', 'changes_requested'], true))
                                    <button type="button" wire:click="approve({{ $creator->id }})" title="Approve" aria-label="Approve {{ $creator->name }}"
                                            class="p-1.5 rounded text-green-600 hover:text-green-800 hover:bg-green-50 dark:text-green-400 dark:hover:text-green-300 dark:hover:bg-green-900/20">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                    </button>
                                    @if($creator->user_id)
                                        <button type="button" wire:click="openProfileDecision({{ $creator->id }})" title="Review: AI check, approve, request changes or reject" aria-label="Review {{ $creator->name }}"
                                                class="p-1.5 rounded text-orange-600 hover:text-orange-800 hover:bg-orange-50 dark:text-orange-400 dark:hover:text-orange-300 dark:hover:bg-orange-900/20">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>
                                        </button>
                                    @endif
                                @elseif(in_array($creator->status, ['published', 'claimed']))
                                    <button type="button" title="Unpublish" aria-label="Unpublish {{ $creator->name }}"
                                            @click="window.tcModal.confirm(@js('Unpublish '.$creator->name.'? The profile will be hidden from the site and moved back to pending.'), {variant:'warning', confirmText:'Unpublish'}).then(ok => ok && $wire.unpublish({{ $creator->id }}))"
                                            class="p-1.5 rounded text-amber-600 hover:text-amber-800 hover:bg-amber-50 dark:text-amber-400 dark:hover:text-amber-300 dark:hover:bg-amber-900/20">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg>
                                    </button>
                                @endif
                                @if($creator->pending_claim_edit)
                                    @if(in_array($creator->status, ['published', 'claimed'], true))
                                        <button type="button" wire:click="approveEdits({{ $creator->id }})" title="Approve edits" aria-label="Approve edits by {{ $creator->name }}"
                                                class="p-1.5 rounded text-green-600 hover:text-green-800 hover:bg-green-50 dark:text-green-400 dark:hover:text-green-300 dark:hover:bg-green-900/20">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                                        </button>
                                    @endif
                                    <button type="button" wire:click="openReviewModal({{ $creator->id }})" title="Review pending edits" aria-label="Review pending edits for {{ $creator->name }}"
                                            class="p-1.5 rounded text-blue-600 hover:text-blue-800 hover:bg-blue-50 dark:text-blue-400 dark:hover:text-blue-300 dark:hover:bg-blue-900/20">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m5.231 13.481L15 17.25m-4.5-15H5.625c-.621 0-1.125.504-1.125 1.125v16.5c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Zm3.75 11.625a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                                    </button>
                                @endif
                                <button type="button" wire:click="edit({{ $creator->id }})" title="Edit" aria-label="Edit {{ $creator->name }}"
                                        class="p-1.5 rounded text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:text-indigo-300 dark:hover:bg-indigo-900/20">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125"/></svg>
                                </button>
                                <button type="button" title="Delete" aria-label="Delete {{ $creator->name }}"
                                        @click="window.tcModal.confirm(@js('Delete '.$creator->name.'? This cannot be undone.'), {variant:'danger', confirmText:'Delete'}).then(ok => ok && $wire.delete({{ $creator->id }}))"
                                        class="p-1.5 rounded text-red-600 hover:text-red-800 hover:bg-red-50 dark:text-red-400 dark:hover:text-red-300 dark:hover:bg-red-900/20">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.134-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.067-2.09 1.02-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                            No creators found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($creators->hasPages())
            <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                {{ $creators->links() }}
            </div>
        @endif
    </div>
    @endif

    {{-- Edit Modal --}}
    @if($showEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
        <div class="flex items-start justify-center min-h-screen px-4 pt-16 pb-20">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity" wire:click="$set('showEditModal', false)"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-2xl w-full p-6 z-10">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Creator</h3>
                    <div class="flex items-center gap-3">
                        <button type="button"
                                @click="window.tcModal.confirm(@js('Re-pull AI data for '.$editName.'? This will refresh the bio, social links, and image in the form. You can then review and save.'), {variant:'warning', confirmText:'Re-pull'}).then(ok => ok && $wire.repullIntoForm())"
                                wire:loading.attr="disabled"
                                wire:target="repullIntoForm"
                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-purple-600 text-white text-xs font-semibold rounded-md hover:bg-purple-700 disabled:opacity-50 transition">
                            <svg wire:loading.remove wire:target="repullIntoForm" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 00-2.455 2.456z"/>
                            </svg>
                            <svg wire:loading wire:target="repullIntoForm" class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="repullIntoForm">Re-pull from AI</span>
                            <span wire:loading wire:target="repullIntoForm">Re-pulling...</span>
                        </button>
                        <button wire:click="$set('showEditModal', false)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <form wire:submit="saveEdit" class="space-y-4 max-h-[70vh] overflow-y-auto pr-2">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
                            <input wire:model="editName" type="text" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('editName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Country</label>
                            <input wire:model="editCountry" type="text" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('editCountry') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <select wire:model="editCategory" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Email</label>
                            <input wire:model="editContactEmail" type="email" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            @error('editContactEmail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Read-only AI-estimated followers --}}
                    <div class="rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 px-3 py-2">
                        <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Estimated Followers (AI)</div>
                        @if($editFollowerCount)
                            <div class="mt-0.5 text-sm text-gray-900 dark:text-white">
                                <span class="font-semibold">{{ \App\Support\FollowerFormat::short($editFollowerCount) }}</span>
                                @if($editFollowerPlatform)
                                    <span class="text-gray-500 dark:text-gray-400">on {{ ucfirst($editFollowerPlatform) }}</span>
                                @endif
                            </div>
                        @else
                            <div class="mt-0.5 text-sm text-gray-500 dark:text-gray-400 italic">No estimate — use Re-pull to fetch from AI.</div>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bio</label>
                            <button type="button"
                                    wire:click="enhanceBio"
                                    wire:loading.attr="disabled"
                                    wire:target="enhanceBio"
                                    class="inline-flex items-center gap-1 px-2 py-1 bg-purple-600 text-white text-[11px] font-semibold rounded-md hover:bg-purple-700 disabled:opacity-50 transition">
                                <svg wire:loading.remove wire:target="enhanceBio" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 00-2.455 2.456z"/>
                                </svg>
                                <svg wire:loading wire:target="enhanceBio" class="animate-spin w-3 h-3" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span wire:loading.remove wire:target="enhanceBio">Enhance</span>
                                <span wire:loading wire:target="enhanceBio">Enhancing...</span>
                            </button>
                        </div>
                        <textarea wire:model="editBio" rows="3" class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                        @error('editBio') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Search Google Images (Serper) for an avatar --}}
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Find avatar on Google Images</label>
                            @if($showAvatarPicker)
                                <button type="button" wire:click="closeAvatarPicker"
                                        class="text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                    Cancel
                                </button>
                            @endif
                        </div>

                        @if(! $showAvatarPicker)
                            <button type="button" wire:click="openAvatarPicker"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-medium text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/30 rounded-md hover:bg-indigo-100 dark:hover:bg-indigo-900/50">
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                                Search Google Images
                            </button>
                            <p class="mt-1 text-xs text-gray-400">Looks up a fresh portrait via Serper and downloads it to S3 when you pick one.</p>
                        @else
                            <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-gray-50 dark:bg-gray-900/40">
                                <div class="flex items-center gap-2">
                                    <input wire:model="avatarSearchQuery" type="text"
                                           wire:keydown.enter.prevent="searchAvatarFromGoogle"
                                           placeholder="e.g. Burna Boy Nigeria portrait"
                                           class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <button type="button" wire:click="searchAvatarFromGoogle"
                                            wire:loading.attr="disabled" wire:target="searchAvatarFromGoogle"
                                            class="inline-flex items-center px-3 py-1.5 text-xs font-medium bg-indigo-600 text-white rounded-md hover:bg-indigo-700 disabled:opacity-50">
                                        <span wire:loading.remove wire:target="searchAvatarFromGoogle">Search</span>
                                        <span wire:loading wire:target="searchAvatarFromGoogle">Searching...</span>
                                    </button>
                                </div>

                                @if($avatarPickerError)
                                    <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $avatarPickerError }}</p>
                                @endif

                                @if(! empty($avatarCandidates))
                                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Click an image to set it as the avatar. It will be downloaded to S3 immediately.</p>
                                    <div class="grid grid-cols-4 sm:grid-cols-6 gap-2 mt-2">
                                        @foreach($avatarCandidates as $i => $cand)
                                            <button type="button"
                                                    wire:click="pickAvatarCandidate({{ $i }})"
                                                    wire:loading.attr="disabled" wire:target="pickAvatarCandidate"
                                                    class="relative aspect-square rounded-md overflow-hidden border border-gray-200 dark:border-gray-700 hover:border-indigo-500 dark:hover:border-indigo-400 hover:ring-2 hover:ring-indigo-200 dark:hover:ring-indigo-900 transition group disabled:opacity-50 disabled:cursor-wait">
                                                <img src="{{ $cand['thumb'] }}" alt="{{ $cand['title'] }}" class="w-full h-full object-cover" loading="lazy" referrerpolicy="no-referrer">
                                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition"></div>
                                            </button>
                                        @endforeach
                                    </div>
                                    <div wire:loading wire:target="pickAvatarCandidate" class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                        Downloading to S3...
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Profile Photo Upload (base64 — Livewire temp uploads are unreliable on Laragon) --}}
                    <div x-data="{
                        preview: null,
                        error: null,
                        async handleFile(e) {
                            this.error = null;
                            const file = e.target.files[0];
                            if (!file) return;
                            if (!file.type.startsWith('image/')) { this.error = 'Please choose an image file.'; return; }
                            if (file.size > 5 * 1024 * 1024) { this.error = 'Image is larger than 5MB.'; return; }
                            const reader = new FileReader();
                            reader.onload = async (ev) => {
                                this.preview = ev.target.result;
                                await $wire.set('editPhotoData', ev.target.result, false);
                                await $wire.set('editPhotoName', file.name, false);
                            };
                            reader.onerror = () => { this.error = 'Failed to read file.'; };
                            reader.readAsDataURL(file);
                        }
                    }">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Profile Photo</label>
                        <div class="flex items-center gap-3">
                            @php $existingCreator = \App\Models\Creator::find($editingCreatorId); @endphp
                            <div class="w-14 h-14 rounded-full overflow-hidden flex-shrink-0">
                                <template x-if="preview">
                                    <img :src="preview" class="w-full h-full object-cover" alt="Preview">
                                </template>
                                <template x-if="!preview">
                                    <div class="w-full h-full">
                                        @if($existingCreator && $existingCreator->profile_image_url)
                                            <img src="{{ $existingCreator->profile_image_url }}" class="w-full h-full object-cover" alt="{{ $editName }}">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-white text-sm font-bold bg-gray-400">
                                                {{ strtoupper(substr($editName, 0, 1)) }}
                                            </div>
                                        @endif
                                    </div>
                                </template>
                            </div>
                            <input type="file" accept="image/*" @change="handleFile($event)"
                                   class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-900/30 dark:file:text-indigo-400 file:cursor-pointer">
                        </div>
                        <p class="mt-1 text-xs text-gray-400">JPG, PNG or WebP. Max 5MB. Uploads to S3.</p>
                        <p x-show="error" x-text="error" x-cloak class="mt-1 text-xs text-red-600"></p>
                        @error('editPhotoData') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    {{-- Badges (radio — single selection) --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Badge</label>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input wire:model="editBadge" type="radio" value="" class="border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                None
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input wire:model="editBadge" type="radio" value="rising" class="border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                Rising
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input wire:model="editBadge" type="radio" value="trending" class="border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                Trending
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input wire:model="editBadge" type="radio" value="featured" class="border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                Featured
                            </label>
                        </div>
                    </div>

                    {{-- Social Links --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Social Links</label>
                            <button type="button" wire:click="addSocialLink"
                                    class="text-xs text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-medium">
                                + Add link
                            </button>
                        </div>
                        <div class="space-y-2">
                            @foreach($editSocialLinks as $index => $link)
                                <div class="flex items-center gap-2">
                                    <select wire:model="editSocialLinks.{{ $index }}.platform"
                                            class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs w-28">
                                        <option value="youtube">YouTube</option>
                                        <option value="instagram">Instagram</option>
                                        <option value="tiktok">TikTok</option>
                                        <option value="twitter">Twitter/X</option>
                                        <option value="facebook">Facebook</option>
                                        <option value="website">Website</option>
                                    </select>
                                    <input wire:model="editSocialLinks.{{ $index }}.url" type="url" placeholder="URL"
                                           class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                    <input wire:model="editSocialLinks.{{ $index }}.handle" type="text" placeholder="Handle"
                                           class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                    <input wire:model="editSocialLinks.{{ $index }}.follower_count" type="number" min="0" placeholder="Followers"
                                           class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                    <button type="button" wire:click="removeSocialLink({{ $index }})"
                                            class="text-red-500 hover:text-red-700 dark:text-red-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" wire:click="$set('showEditModal', false)"
                                class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-600">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- Add Creator (search) Modal --}}
    @if($showAddModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
        <div class="flex items-start justify-center min-h-screen px-4 pt-16 pb-20">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity" wire:click="closeAddModal"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-2xl w-full p-6 z-10">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Add Creator</h3>
                    <button wire:click="closeAddModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                    Enter a creator's name or social handle (e.g. <span class="font-mono">@username</span>). The AI will search for matching profiles — pick the right one to add as pending.
                </p>

                <form wire:submit="searchForCreator" class="flex items-center gap-2 mb-4">
                    <input wire:model="addSearchQuery" type="text" placeholder="e.g. Khaby Lame or @khaby.lame"
                           class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    <button type="submit" wire:loading.attr="disabled" wire:target="searchForCreator"
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="searchForCreator">Search</span>
                        <span wire:loading wire:target="searchForCreator">
                            <svg class="animate-spin h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                        </span>
                    </button>
                </form>
                @error('addSearchQuery') <p class="-mt-3 mb-3 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <div wire:loading wire:target="searchForCreator" class="text-center py-6 text-sm text-gray-500 dark:text-gray-400">
                    Searching the AI for matches...
                </div>

                @if(! empty($addCandidates))
                    <div wire:loading.remove wire:target="searchForCreator" class="space-y-3 max-h-[50vh] overflow-y-auto pr-1">
                        @foreach($addCandidates as $i => $c)
                            <label class="flex items-start gap-3 p-3 rounded-lg border border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-600 {{ in_array((string)$i, $addSelected, true) ? 'bg-indigo-50 dark:bg-indigo-900/20 border-indigo-400 dark:border-indigo-500' : '' }} {{ $c['already_exists'] ? 'opacity-60' : 'cursor-pointer' }}">
                                <input type="checkbox" wire:model.live="addSelected" value="{{ $i }}"
                                       @if($c['already_exists']) disabled @endif
                                       class="mt-1 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $c['name'] }}</span>
                                        @if($c['country'])
                                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $c['country'] }}</span>
                                        @endif
                                        @if($c['category'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400">{{ $c['category'] }}</span>
                                        @endif
                                        @if($c['follower_count'])
                                            <span class="text-xs text-gray-600 dark:text-gray-300">
                                                {{ \App\Support\FollowerFormat::short($c['follower_count']) }}
                                                @if($c['follower_platform'])
                                                    <span class="text-gray-400 dark:text-gray-500">{{ ucfirst($c['follower_platform']) }}</span>
                                                @endif
                                            </span>
                                        @endif
                                        @if($c['already_exists'])
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300">Already added</span>
                                        @endif
                                    </div>
                                    @if($c['bio_summary'])
                                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400 line-clamp-2">{{ $c['bio_summary'] }}</p>
                                    @endif
                                    <div class="mt-1 flex items-center gap-2 flex-wrap text-xs text-gray-500 dark:text-gray-400">
                                        @if($c['instagram_handle']) <span>IG: &#64;{{ $c['instagram_handle'] }}</span> @endif
                                        @if($c['tiktok_handle']) <span>TikTok: &#64;{{ $c['tiktok_handle'] }}</span> @endif
                                        @if($c['twitter_handle']) <span>X: &#64;{{ $c['twitter_handle'] }}</span> @endif
                                        @if($c['youtube_channel_url']) <span>YouTube</span> @endif
                                        @if($c['website_url']) <span>Website</span> @endif
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @endif

                @if($addStatus)
                    <div class="mt-3 p-3 rounded-md text-sm bg-yellow-50 dark:bg-yellow-900/20 text-yellow-700 dark:text-yellow-400">
                        {{ $addStatus }}
                    </div>
                @endif

                {{-- Manual entry fallback: offer it when no candidates came back, and let admins open it any time --}}
                @if(! $showManualForm)
                    <div class="mt-4 flex items-center justify-between gap-3 rounded-md border border-dashed border-gray-300 dark:border-gray-600 px-3 py-2">
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            @if($addSearched && empty($addCandidates))
                                Can't find them? You can add the creator manually.
                            @else
                                Creator not listed above? Add them manually instead.
                            @endif
                        </p>
                        <button type="button" wire:click="openManualForm"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700 rounded-md hover:bg-indigo-100 dark:hover:bg-indigo-900/50">
                            + Add manually
                        </button>
                    </div>
                @endif

                @if($showManualForm)
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Add creator manually</h4>
                            <button type="button" wire:click="cancelManualForm"
                                    class="text-xs text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">
                                Back to search
                            </button>
                        </div>

                        <form wire:submit="saveManualCreator" class="space-y-4 max-h-[60vh] overflow-y-auto pr-1">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name <span class="text-red-500">*</span></label>
                                    <input wire:model="manualName" type="text"
                                           class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    @error('manualName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Country <span class="text-red-500">*</span></label>
                                    <input wire:model="manualCountry" type="text" list="manual-country-list"
                                           class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <datalist id="manual-country-list">
                                        @foreach($africanCountries as $c)
                                            <option value="{{ $c }}"></option>
                                        @endforeach
                                    </datalist>
                                    @error('manualCountry') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category <span class="text-red-500">*</span></label>
                                    <select wire:model="manualCategory"
                                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                        <option value="">Select a category...</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}">{{ $cat }}</option>
                                        @endforeach
                                    </select>
                                    @error('manualCategory') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Email <span class="text-gray-400 text-xs font-normal">(optional)</span></label>
                                    <input wire:model="manualContactEmail" type="email"
                                           class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    @error('manualContactEmail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bio <span class="text-red-500">*</span></label>
                                <textarea wire:model="manualBio" rows="3" placeholder="A short 2-3 sentence bio describing the creator..."
                                          class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                                <p class="mt-1 text-xs text-gray-400">You can polish this later with the "Enhance" button on the Edit modal.</p>
                                @error('manualBio') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Social Links <span class="text-gray-400 text-xs font-normal">(optional)</span></label>
                                    <button type="button" wire:click="addManualSocialLink"
                                            class="text-xs text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-medium">
                                        + Add link
                                    </button>
                                </div>
                                <div class="space-y-2">
                                    @foreach($manualSocialLinks as $index => $link)
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <select wire:model="manualSocialLinks.{{ $index }}.platform"
                                                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs w-28">
                                                    <option value="instagram">Instagram</option>
                                                    <option value="tiktok">TikTok</option>
                                                    <option value="youtube">YouTube</option>
                                                    <option value="twitter">Twitter/X</option>
                                                    <option value="facebook">Facebook</option>
                                                    <option value="website">Website</option>
                                                </select>
                                                <input wire:model="manualSocialLinks.{{ $index }}.url" type="url" placeholder="https://..."
                                                       class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                                <input wire:model="manualSocialLinks.{{ $index }}.handle" type="text" placeholder="Handle"
                                                       class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                                <input wire:model="manualSocialLinks.{{ $index }}.follower_count" type="number" min="0" placeholder="Followers"
                                                       class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-xs">
                                                <button type="button" wire:click="removeManualSocialLink({{ $index }})"
                                                        class="text-red-500 hover:text-red-700 dark:text-red-400">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            @error('manualSocialLinks.'.$index.'.url') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-4 border-t border-gray-200 dark:border-gray-700">
                                <button type="submit" wire:loading.attr="disabled" wire:target="saveManualCreator"
                                        class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                    <span wire:loading wire:target="saveManualCreator">
                                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                    </span>
                                    <span wire:loading.remove wire:target="saveManualCreator">Save Creator</span>
                                    <span wire:loading wire:target="saveManualCreator">Saving...</span>
                                </button>
                                <button type="button" wire:click="cancelManualForm"
                                        class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                @if(! $showManualForm)
                    <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" wire:click="saveSelectedCandidates" wire:loading.attr="disabled" wire:target="saveSelectedCandidates"
                                @if(empty($addSelected)) disabled @endif
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <span wire:loading wire:target="saveSelectedCandidates">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </span>
                            <span wire:loading.remove wire:target="saveSelectedCandidates">
                                Save{{ count($addSelected) > 0 ? ' ('.count($addSelected).')' : '' }}
                            </span>
                            <span wire:loading wire:target="saveSelectedCandidates">Saving...</span>
                        </button>
                        <button type="button" wire:click="closeAddModal"
                                class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">
                            Cancel
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- Generate Modal --}}
    @if($showGenerateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true"
         @if($generateBatchId && !$generateBatchFinished) wire:poll.3s="refreshBatchStatus" @endif>
        <div class="flex items-start justify-center min-h-screen px-4 pt-16 pb-20">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity" wire:click="$set('showGenerateModal', false)"></div>

            <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-2xl w-full p-6 z-10">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Discover African Creators</h3>
                    <button wire:click="$set('showGenerateModal', false)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @if(!$generateBatchId)
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">
                    Select niches and countries to discover creators in batch. Each combination is queued as a background job — you can close this modal and check back later.
                </p>

                <form wire:submit="generate" class="space-y-5">
                    {{-- Niches --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Niches</label>
                            <button type="button" wire:click="toggleAllNiches" class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 font-medium">
                                {{ count($generateNiches) === count($categories) ? 'Deselect all' : 'Select all' }}
                            </button>
                        </div>
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2">
                            @foreach($categories as $cat)
                                <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                    <input wire:model="generateNiches" type="checkbox" value="{{ $cat }}"
                                           class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
                                    <span class="text-gray-700 dark:text-gray-300">{{ $cat }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('generateNiches') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    {{-- Countries --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Countries</label>
                            <button type="button" wire:click="toggleAllCountries" class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 font-medium">
                                {{ count($generateCountries) === count($africanCountries) ? 'Deselect all' : 'Select all' }}
                            </button>
                        </div>
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                            @foreach($africanCountries as $country)
                                <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                    <input wire:model="generateCountries" type="checkbox" value="{{ $country }}"
                                           class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 h-3.5 w-3.5">
                                    <span class="text-gray-700 dark:text-gray-300">{{ $country }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('generateCountries') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    {{-- Selection summary --}}
                    @php $totalCombinations = count($generateNiches) * count($generateCountries); @endphp
                    @if($totalCombinations > 0)
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ count($generateNiches) }} niche(s) x {{ count($generateCountries) }} country/countries = {{ $totalCombinations }} batch(es) to search
                        </p>
                    @endif

                    {{-- Run mode --}}
                    <div class="rounded-md bg-gray-50 dark:bg-gray-900/50 p-3 border border-gray-200 dark:border-gray-700">
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input wire:model.live="useQueue" type="checkbox" class="mt-0.5 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs">
                                <span class="block font-semibold text-gray-700 dark:text-gray-300">Run in background (recommended for large batches)</span>
                                <span class="block text-gray-500 dark:text-gray-400 mt-0.5">
                                    Queues each combination as a background job. You can close this modal and check back later. Requires the queue worker to be running.
                                </span>
                            </span>
                        </label>
                        @if(!$useQueue && $totalCombinations > 5)
                            <p class="mt-2 text-xs text-yellow-700 dark:text-yellow-400">
                                ⚠ Running {{ $totalCombinations }} combinations synchronously may time out. Consider enabling background mode.
                            </p>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <button type="submit" wire:loading.attr="disabled" wire:target="generate"
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150 disabled:opacity-50 disabled:cursor-not-allowed">
                            <span wire:loading wire:target="generate">
                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </span>
                            <span wire:loading.remove wire:target="generate">{{ $useQueue ? 'Queue Generation' : 'Generate Now' }}</span>
                            <span wire:loading wire:target="generate">{{ $useQueue ? 'Queueing...' : 'Discovering...' }}</span>
                        </button>
                        <button type="button" wire:click="$set('showGenerateModal', false)"
                                class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">
                            Cancel
                        </button>
                    </div>
                </form>

                {{-- Synchronous status --}}
                @if($generateStatus)
                    <div class="mt-4 p-3 rounded-md text-sm {{ !$generating && $generatedCount > 0 ? 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400' : ($generating ? 'bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-400' : 'bg-yellow-50 dark:bg-yellow-900/20 text-yellow-700 dark:text-yellow-400') }}">
                        {{ $generateStatus }}
                        @if($generating && $generateTotal > 0)
                            <div class="mt-2 w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5">
                                <div class="bg-indigo-600 h-1.5 rounded-full transition-all duration-300" style="width: {{ ($generateProgress / $generateTotal) * 100 }}%"></div>
                            </div>
                        @endif
                    </div>
                @endif

                @else
                {{-- Queued batch progress view --}}
                <div class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ $generateBatchFinished ? 'Generation complete' : 'Generation in progress...' }}
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $this->batchProcessed }} / {{ $generateBatchTotal }} batches
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-indigo-600 h-2 rounded-full transition-all duration-500" style="width: {{ $this->batchProgressPercent }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $this->batchProgressPercent }}% complete</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-md bg-green-50 dark:bg-green-900/20 p-3">
                            <p class="text-xs text-green-700 dark:text-green-400 font-medium">Creators added so far</p>
                            <p class="text-2xl font-bold text-green-800 dark:text-green-300">{{ $this->creatorsAdded }}</p>
                        </div>
                        <div class="rounded-md {{ $generateBatchFailed > 0 ? 'bg-red-50 dark:bg-red-900/20' : 'bg-gray-50 dark:bg-gray-900/30' }} p-3">
                            <p class="text-xs {{ $generateBatchFailed > 0 ? 'text-red-700 dark:text-red-400' : 'text-gray-500 dark:text-gray-400' }} font-medium">Failed jobs</p>
                            <p class="text-2xl font-bold {{ $generateBatchFailed > 0 ? 'text-red-800 dark:text-red-300' : 'text-gray-700 dark:text-gray-300' }}">{{ $generateBatchFailed }}</p>
                        </div>
                    </div>

                    @if($generateBatchFinished)
                        <div class="rounded-md bg-green-50 dark:bg-green-900/20 p-3 text-sm text-green-700 dark:text-green-400">
                            All batches finished. {{ $this->creatorsAdded }} new creators added to the pending queue.
                        </div>
                    @else
                        <div class="rounded-md bg-blue-50 dark:bg-blue-900/20 p-3 text-xs text-blue-700 dark:text-blue-400">
                            You can safely close this modal. Progress is saved and will continue in the background. Make sure your queue worker is running (<code class="font-mono">php artisan queue:work</code>).
                        </div>
                    @endif

                    <div class="flex items-center justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        @if($generateBatchFinished)
                            <button type="button" wire:click="clearBatch"
                                    class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-indigo-700">
                                Run Another
                            </button>
                        @else
                            <span class="text-xs text-gray-400">Auto-refreshing every 3s...</span>
                        @endif
                        <button type="button" wire:click="$set('showGenerateModal', false)"
                                class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">
                            Close
                        </button>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- Preview Modal — read-only view of a profile, works for pending ones too --}}
    @if($previewCreator = $this->previewCreator)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="preview-modal-title" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity" wire:click="closePreview"></div>
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-start justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            @if($previewCreator->profile_image_url)
                                <img src="{{ $previewCreator->profile_image_url }}" alt="{{ $previewCreator->name }}" class="w-16 h-16 rounded-full object-cover flex-shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-full flex items-center justify-center text-white text-lg font-bold flex-shrink-0"
                                     style="background-color: {{ $previewCreator->avatar_color }}">
                                    {{ $previewCreator->initials }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white truncate" id="preview-modal-title">{{ $previewCreator->name }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium {{ match($previewCreator->status) {
                                        'published' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                        'claimed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                        default => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                    } }}">{{ \Illuminate\Support\Str::headline($previewCreator->status) }}</span>
                                    @if($previewCreator->category)
                                        <span class="text-gray-500 dark:text-gray-400">{{ $previewCreator->category }}</span>
                                    @endif
                                    @if($previewCreator->country)
                                        <span class="text-gray-400">&middot;</span>
                                        <span class="text-gray-500 dark:text-gray-400">{{ $previewCreator->country }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <button type="button" wire:click="closePreview" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" aria-label="Close preview">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="px-6 py-5 max-h-[60vh] overflow-y-auto space-y-5 text-sm">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Bio</div>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $previewCreator->bio ?: '—' }}</p>
                        </div>

                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Social links</div>
                            @forelse($previewCreator->socialLinks as $link)
                                <div class="flex items-center gap-2 py-0.5 min-w-0">
                                    <span class="w-20 flex-shrink-0 text-gray-500 dark:text-gray-400">{{ ucfirst($link->platform) }}</span>
                                    @if(str_starts_with($link->url, 'http://') || str_starts_with($link->url, 'https://'))
                                        <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer nofollow" class="text-indigo-600 dark:text-indigo-400 hover:underline truncate">{{ $link->url }}</a>
                                    @else
                                        <span class="text-gray-700 dark:text-gray-300 truncate">{{ $link->url }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-gray-400 italic">No social links.</p>
                            @endforelse
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Contact email</dt>
                                <dd class="text-gray-900 dark:text-white break-all">{{ $previewCreator->contact_email ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Followers (estimate)</dt>
                                <dd class="text-gray-900 dark:text-white">
                                    {{ $previewCreator->follower_count ? number_format($previewCreator->follower_count).($previewCreator->follower_platform ? ' on '.ucfirst($previewCreator->follower_platform) : '') : '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Tagged posts</dt>
                                <dd class="text-gray-900 dark:text-white">{{ number_format($previewCreator->posts_count) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Site followers</dt>
                                <dd class="text-gray-900 dark:text-white">{{ number_format($previewCreator->followers_count) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Created</dt>
                                <dd class="text-gray-900 dark:text-white">{{ $previewCreator->created_at?->format('M j, Y') }} <span class="text-gray-500 dark:text-gray-400">({{ $previewCreator->created_at?->diffForHumans() }})</span></dd>
                            </div>
                            @if($previewCreator->claimed_by_email)
                                <div>
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Claimed by</dt>
                                    <dd class="text-gray-900 dark:text-white break-all">{{ $previewCreator->claimed_by_email }}</dd>
                                </div>
                            @endif
                        </dl>

                        {{-- Owner account — the main signal when vetting user submissions --}}
                        <div class="rounded-md border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 p-3">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Owner account</div>
                            @if($owner = $previewCreator->user)
                                <div class="text-gray-900 dark:text-white">{{ $owner->name }} <span class="text-gray-500 dark:text-gray-400 break-all">&lt;{{ $owner->email }}&gt;</span></div>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Registered {{ $owner->created_at?->diffForHumans() }}
                                    &middot;
                                    @if($owner->email_verified_at)
                                        <span class="text-green-700 dark:text-green-400">email verified</span>
                                    @else
                                        <span class="text-red-700 dark:text-red-400">email not verified</span>
                                    @endif
                                    &middot; role: {{ $owner->getRoleNames()->implode(', ') ?: 'none' }}
                                </div>
                            @else
                                <p class="text-gray-500 dark:text-gray-400">No linked account (added by staff or AI discovery).</p>
                            @endif
                        </div>
                    </div>

                    <div class="px-6 py-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="window.tcModal.confirm(@js('Re-pull AI data for '.$previewCreator->name.'? This will overwrite the bio, image, and social links.'), {variant:'warning', confirmText:'Re-pull'}).then(ok => ok && $wire.repullCreator({{ $previewCreator->id }}))"
                                    wire:loading.attr="disabled" wire:target="repullCreator"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-purple-700 dark:text-purple-300 bg-purple-100 dark:bg-purple-900/30 rounded hover:bg-purple-200 dark:hover:bg-purple-900/50 disabled:opacity-50">
                                <svg class="w-4 h-4" wire:loading.class="animate-spin" wire:target="repullCreator" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                <span wire:loading.remove wire:target="repullCreator">Re-pull</span>
                                <span wire:loading wire:target="repullCreator">Re-pulling…</span>
                            </button>
                            @if(in_array($previewCreator->status, ['published', 'claimed']))
                                <a href="{{ $previewCreator->public_url }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">
                                    View on site
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                </a>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if(in_array($previewCreator->status, ['pending', 'changes_requested'], true))
                                @if($previewCreator->user_id)
                                    <button type="button" wire:click="openProfileDecision({{ $previewCreator->id }})"
                                            class="px-3 py-1.5 text-xs font-semibold text-orange-800 dark:text-orange-300 bg-orange-100 dark:bg-orange-900/30 rounded hover:bg-orange-200 dark:hover:bg-orange-900/50">Review</button>
                                @endif
                                <button type="button" wire:click="approve({{ $previewCreator->id }})"
                                        class="px-3 py-1.5 text-xs font-semibold text-white bg-green-600 rounded hover:bg-green-700">Approve</button>
                            @elseif(in_array($previewCreator->status, ['published', 'claimed']))
                                <button type="button"
                                        @click="window.tcModal.confirm(@js('Unpublish '.$previewCreator->name.'? The profile will be hidden from the site and moved back to pending.'), {variant:'warning', confirmText:'Unpublish'}).then(ok => ok && $wire.unpublish({{ $previewCreator->id }}))"
                                        class="px-3 py-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300 bg-amber-100 dark:bg-amber-900/30 rounded hover:bg-amber-200 dark:hover:bg-amber-900/50">Unpublish</button>
                                @if($previewCreator->pending_claim_edit)
                                    <button type="button" wire:click="openReviewModal({{ $previewCreator->id }})"
                                            class="px-3 py-1.5 text-xs font-semibold text-orange-800 dark:text-orange-300 bg-orange-100 dark:bg-orange-900/30 rounded hover:bg-orange-200 dark:hover:bg-orange-900/50">Review edits</button>
                                    <button type="button" wire:click="approveEdits({{ $previewCreator->id }})"
                                            class="px-3 py-1.5 text-xs font-semibold text-white bg-green-600 rounded hover:bg-green-700">Approve edits</button>
                                @endif
                            @endif
                            <button type="button" wire:click="edit({{ $previewCreator->id }})"
                                    class="px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded hover:bg-indigo-700">Edit</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Request changes / reject a user-submitted profile --}}
    @if($decidingCreator)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="decision-modal-title">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80" wire:click="closeProfileDecision"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl rounded-lg bg-white dark:bg-gray-800 shadow-xl text-left">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                        <h3 id="decision-modal-title" class="text-lg font-semibold text-gray-900 dark:text-white">{{ $decidingCreator->name }}</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Submitted by {{ $decidingCreator->user?->name }} · {{ $decidingCreator->user?->email }}</p>
                    </div>
                    <div class="px-6 py-4 space-y-3 text-sm">
                        @if($decidingCreator->awaitingChanges())
                            <p class="rounded-md bg-orange-50 dark:bg-orange-900/20 p-3 text-orange-800 dark:text-orange-300">Already waiting for the creator to make changes. Sending again replaces the note and emails them again.</p>
                        @endif
                        <x-admin.ai-review :review="$aiReview"
                            description="Checks the profile, links and photo against the creator profile guidelines, including whether it is a creator or a business. Advisory only."
                            note-hint="The AI also suggested a note for the box below. Edit it, then Request changes or Reject." />

                        <label for="profile-note" class="block font-medium text-gray-700 dark:text-gray-300">Note to the creator</label>
                        <textarea id="profile-note" wire:model="profileNote" rows="5" maxlength="2000"
                                  placeholder="e.g. Please add a clear photo of yourself and links to your main social accounts."
                                  class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                        @error('profileNote') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <strong>Request changes</strong> emails the note with a link to edit their bio, photo and social links; saving sends it back here.
                            <strong>Reject</strong> emails the note and deletes the profile, so they can submit a new one.
                        </p>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex flex-wrap justify-end gap-2">
                        <button type="button" wire:click="closeProfileDecision"
                                class="px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded hover:bg-gray-200 dark:hover:bg-gray-600">Cancel</button>
                        <button type="button" wire:loading.attr="disabled"
                                @click="window.tcModal.confirm(@js('Reject '.$decidingCreator->name.'? The creator is emailed and the profile is deleted.'), {variant:'danger', confirmText:'Reject'}).then(ok => ok && $wire.rejectProfile())"
                                class="px-3 py-1.5 text-xs font-semibold text-white bg-red-600 rounded hover:bg-red-700 disabled:opacity-60">Reject</button>
                        <button type="button" wire:click="approveFromDecision" wire:loading.attr="disabled"
                                class="px-3 py-1.5 text-xs font-semibold text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-60">Approve</button>
                        <button type="button" wire:click="requestProfileChanges" wire:loading.attr="disabled"
                                class="px-3 py-1.5 text-xs font-semibold text-white bg-orange-600 rounded hover:bg-orange-700 disabled:opacity-60">{{ $decidingCreator->awaitingChanges() ? 'Send note again' : 'Request changes' }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Review Pending Edits Modal --}}
    @if($showReviewModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="review-modal-title" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75 dark:bg-gray-900/80 transition-opacity" wire:click="closeReviewModal"></div>
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-3xl">
                    <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white" id="review-modal-title">
                            Review changes to {{ $reviewingCreatorName }}
                        </h3>
                        <button wire:click="closeReviewModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="px-6 py-4 max-h-[60vh] overflow-y-auto">
                        <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                            These changes are already live. Approve to keep them, or roll back what you don't want first.
                        </p>
                        @forelse($this->reviewActivities as ['activity' => $activity, 'changes' => $changes])
                            <div class="mb-4 rounded-md border border-gray-200 dark:border-gray-700 p-4 bg-gray-50 dark:bg-gray-800/50">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                        {{ $activity->created_at->diffForHumans() }} &middot; by {{ $activity->causer?->name ?? 'someone using the claim link' }}
                                    </div>
                                    @if(array_diff(array_keys($changes), ['photo']))
                                        <button type="button"
                                                @click="window.tcModal.confirm(@js('Roll back this edit? The previous values will be restored.'), {variant:'warning', confirmText:'Roll back'}).then(ok => ok && $wire.rollbackActivity({{ $activity->id }}))"
                                                class="px-2.5 py-1 text-xs font-semibold text-orange-700 dark:text-orange-300 bg-orange-100 dark:bg-orange-900/30 rounded hover:bg-orange-200 dark:hover:bg-orange-900/50 transition-colors">
                                            Roll back
                                        </button>
                                    @endif
                                </div>

                                <div class="space-y-2">
                                    @foreach($changes as $field => $change)
                                        <div class="text-xs">
                                            <div class="font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $field)) }}</div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                @foreach(['old' => 'Before', 'new' => 'After'] as $side => $label)
                                                    <div class="rounded border px-2 py-1.5 {{ $side === 'old' ? 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800' : 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800' }}">
                                                        <div class="text-[10px] uppercase tracking-wide font-semibold mb-0.5 {{ $side === 'old' ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ $label }}</div>
                                                        <div class="text-gray-700 dark:text-gray-300 break-words whitespace-pre-line">{{ (is_array($change[$side]) ? collect($change[$side])->map(fn ($link) => ucfirst($link['platform'] ?? '').': '.($link['url'] ?? ''))->implode("\n") : $change[$side]) ?: '—' }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-center text-sm text-gray-500 dark:text-gray-400 py-8">
                                No recorded text changes. Link and photo changes made before December 31, 2026 weren't recorded, so check the profile itself.
                            </p>
                        @endforelse
                    </div>

                    <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-2">
                        <button type="button" wire:click="closeReviewModal"
                                class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-600">
                            Close
                        </button>
                        <button type="button" wire:click="approveEdits({{ $reviewingCreatorId }})"
                                class="px-4 py-2 text-sm font-semibold text-white bg-green-600 hover:bg-green-700 rounded-md">
                            Approve edits
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
