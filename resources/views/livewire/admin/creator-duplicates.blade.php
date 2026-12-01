<div>
    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400 max-w-3xl">
        Creator records that may be the same person. <strong class="font-medium text-gray-800 dark:text-gray-200">Keep this one</strong>
        merges the other record into it (posts, social links, followers and avatar move over, and the other profile page is deleted).
        A shared link can also mean a link was attached to the wrong person &mdash; remove it from the record it doesn't belong to.
    </p>

    <div class="space-y-4">
        @forelse($pairs as $pair)
            @php($sides = [['me' => $pair['left'], 'other' => $pair['right']], ['me' => $pair['right'], 'other' => $pair['left']]])
            <div wire:key="pair-{{ $pair['a'] }}-{{ $pair['b'] }}" class="bg-white dark:bg-gray-800 rounded-lg shadow">
                <div class="px-4 pt-3 flex flex-wrap gap-1.5">
                    @foreach($pair['reasons'] as $reason)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400 break-all">
                            {{ $reason }}
                        </span>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-px bg-gray-200 dark:bg-gray-700 mt-3">
                    @foreach($sides as $side)
                        @php($c = $side['me'])
                        <div class="bg-white dark:bg-gray-800 p-4 flex flex-col">
                            <div class="flex items-start gap-3">
                                @if($c->profile_image_url)
                                    <img src="{{ $c->profile_image_url }}" alt="" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                                @else
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                                         style="background-color: {{ $c->avatar_color }}">{{ $c->initials }}</div>
                                @endif
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $c->name }} <span class="font-normal text-xs text-gray-400">#{{ $c->id }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ ucfirst($c->status) }} · {{ $c->country }} · {{ $c->category }}
                                        @if($c->user_id) · <span class="text-green-600 dark:text-green-400 font-medium">Claimed</span> @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $c->posts_count }} {{ Str::plural('post', $c->posts_count) }} ·
                                        {{ $c->followers_count }} {{ Str::plural('follower', $c->followers_count) }} ·
                                        {{ number_format($c->views_count) }} {{ Str::plural('view', $c->views_count) }} ·
                                        added {{ $c->created_at?->format('M j, Y') }}
                                    </div>
                                    @if($c->status === 'published')
                                        <a href="{{ url('/creators/'.$c->slug) }}" target="_blank" rel="noopener noreferrer"
                                           class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">/creators/{{ $c->slug }} &rarr;</a>
                                    @endif
                                </div>
                            </div>

                            @if($c->bio)
                                <p class="mt-2 text-xs text-gray-600 dark:text-gray-300 line-clamp-3">{{ $c->bio }}</p>
                            @endif

                            @if($c->socialLinks->isNotEmpty())
                                <ul class="mt-2 space-y-1">
                                    @foreach($c->socialLinks as $link)
                                        <li wire:key="link-{{ $link->id }}" class="flex items-center gap-2 text-xs">
                                            <span class="w-16 flex-shrink-0 text-gray-400">{{ $link->platform }}</span>
                                            <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer"
                                               class="truncate text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400">{{ $link->url }}</a>
                                            <button type="button"
                                                    @click="window.tcModal.confirm(@js('Remove this '.$link->platform.' link from '.$c->name.'?'), {variant:'danger', confirmText:'Remove'}).then(ok => ok && $wire.removeLink({{ $link->id }}))"
                                                    class="flex-shrink-0 text-red-500 hover:text-red-700" title="Remove this link from {{ $c->name }}">
                                                Remove
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="mt-auto pt-3">
                                <button type="button" wire:click="startMerge({{ $c->id }}, {{ $side['other']->id }})"
                                        class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700 transition">
                                    Keep this one
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($mergeKeepId !== null && in_array($mergeKeepId, [$pair['a'], $pair['b']], true) && in_array($mergeOtherId, [$pair['a'], $pair['b']], true))
                    @php($keepC = $mergeKeepId === $pair['left']->id ? $pair['left'] : $pair['right'])
                    @php($otherC = $mergeKeepId === $pair['left']->id ? $pair['right'] : $pair['left'])
                    <div class="px-4 py-4 border-t border-gray-200 dark:border-gray-700 bg-indigo-50/60 dark:bg-indigo-900/10">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                            Keep <span class="text-indigo-700 dark:text-indigo-300">{{ $keepC->name }} #{{ $keepC->id }}</span>
                            and merge {{ $otherC->name }} #{{ $otherC->id }} into it
                        </p>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                            Moves over: {{ $otherC->posts_count }} {{ Str::plural('post', $otherC->posts_count) }},
                            {{ number_format($otherC->views_count) }} {{ Str::plural('view', $otherC->views_count) }},
                            {{ $otherC->followers_count }} {{ Str::plural('follower', $otherC->followers_count) }}
                            and any social links {{ $keepC->name }} doesn't already have.
                            /creators/{{ $otherC->slug }} will stop working.
                        </p>

                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <fieldset>
                                <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Photo</legend>
                                @foreach(['keep' => $keepC, 'other' => $otherC] as $val => $who)
                                    <label class="flex items-center gap-2 py-0.5 text-gray-700 dark:text-gray-300 {{ $this::hasPhoto($who) ? '' : 'opacity-50' }}">
                                        <input type="radio" wire:model="photoFrom" value="{{ $val }}" @disabled(! $this::hasPhoto($who))
                                               class="border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                        @if($this::hasPhoto($who))
                                            <img src="{{ $who->profile_image_url }}" alt="" class="w-7 h-7 rounded-full object-cover">
                                        @endif
                                        {{ $who->name }} #{{ $who->id }}{{ $this::hasPhoto($who) ? '' : ' (no photo)' }}
                                    </label>
                                @endforeach
                            </fieldset>
                            <fieldset>
                                <legend class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Bio</legend>
                                @foreach(['keep' => $keepC, 'other' => $otherC] as $val => $who)
                                    <label class="flex items-start gap-2 py-0.5 text-gray-700 dark:text-gray-300 {{ filled($who->bio) ? '' : 'opacity-50' }}">
                                        <input type="radio" wire:model="bioFrom" value="{{ $val }}" @disabled(blank($who->bio))
                                               class="mt-0.5 border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                        <span>{{ $who->name }} #{{ $who->id }}{{ filled($who->bio) ? '' : ' (no bio)' }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </div>

                        <div class="mt-4 flex gap-2">
                            <button type="button" wire:click="confirmMerge" wire:loading.attr="disabled"
                                    class="inline-flex items-center px-3 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-md hover:bg-indigo-700 transition disabled:opacity-50">
                                Merge
                            </button>
                            <button type="button" wire:click="cancelMerge"
                                    class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                Cancel
                            </button>
                        </div>
                    </div>
                @endif

                <div class="px-4 py-2 border-t border-gray-200 dark:border-gray-700 text-right">
                    <button wire:click="notDuplicates({{ $pair['a'] }}, {{ $pair['b'] }})"
                            class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        Not duplicates
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                No possible duplicates found.
            </div>
        @endforelse
    </div>

    @if($pairs->hasPages())
        <div class="mt-4">{{ $pairs->links() }}</div>
    @endif
</div>
