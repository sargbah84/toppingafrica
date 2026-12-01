<div>
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-400 max-w-3xl">
            People named in external (SEOJama) articles whose web presence couldn't be confirmed automatically.
            That isn't proof they're made up &mdash; low-profile founders and musicians often fail the check.
            Search the name, then add them as a creator or dismiss.
            @if($showDismissed)
                <span class="block mt-1">Dismissed names &mdash; including creators deleted from the Creators list &mdash; are never created automatically again. Restore one to allow it.</span>
            @endif
        </p>
        <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <input wire:model.live="showDismissed" type="checkbox"
                   class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
            Show dismissed ({{ $dismissedCount }})
        </label>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900/50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Article says</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mentioned in</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($candidates as $candidate)
                        <tr wire:key="candidate-{{ $candidate->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition align-top">
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $candidate->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ collect([$candidate->category, $candidate->country])->filter()->implode(' · ') ?: '—' }}
                                </div>
                                <a href="https://www.google.com/search?q={{ urlencode('"'.$candidate->name.'" '.$candidate->known_for) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="mt-1 inline-block text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                    Search Google &rarr;
                                </a>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $candidate->known_for ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">
                                <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                    {{ $candidate->mention_count }} {{ Str::plural('article', $candidate->mention_count) }}
                                </div>
                                @foreach($candidate->posts()->take(3) as $post)
                                    <a href="{{ route('admin.blog.posts.edit', $post->id) }}"
                                       class="block max-w-xs truncate text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400">
                                        {{ $post->title }}
                                    </a>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($candidate->status === 'dismissed')
                                    <button wire:click="restore({{ $candidate->id }})"
                                            class="inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                        Restore
                                    </button>
                                @else
                                    <button wire:click="approve({{ $candidate->id }})" wire:loading.attr="disabled"
                                            class="inline-flex items-center px-3 py-1.5 bg-green-600 text-white text-xs font-semibold rounded-md hover:bg-green-700 transition disabled:opacity-50">
                                        Add as creator
                                    </button>
                                    <button wire:click="dismiss({{ $candidate->id }})"
                                            class="ml-1 inline-flex items-center px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                        Dismiss
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                {{ $showDismissed ? 'No dismissed names.' : 'Nothing to review. Rejected names from external articles will appear here.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($candidates->hasPages())
            <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                {{ $candidates->links() }}
            </div>
        @endif
    </div>
</div>
