<div>
    <x-slot name="header">Creator Submissions</x-slot>

    @if(session('success'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-3 text-sm text-green-700 dark:text-green-300">
            {{ session('success') }}
            @if(session('published_url'))
                <a href="{{ session('published_url') }}" target="_blank" rel="noopener" class="font-semibold underline">View post</a>
            @endif
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-3 text-sm text-red-700 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Free articles and releases from creators with a live page ({{ config('creator-submissions.monthly_limit') }}/month each)
            and approved contributors. Approving creates a post (linked to the creator, or under the contributor's byline), live or as a draft; its outbound links render <code>rel="ugc nofollow"</code>.
        </p>
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search submissions…"
               class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm w-64">
    </div>

    <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex gap-x-6 overflow-x-auto" aria-label="Tabs">
            @foreach(['pending' => 'Pending review', 'changes_requested' => 'Changes requested', 'approved' => 'Approved', 'declined' => 'Declined', 'all' => 'All'] as $key => $label)
                <button wire:click="$set('filter', '{{ $key }}')"
                        class="whitespace-nowrap border-b-2 pb-3 px-1 text-sm font-medium transition {{ $filter === $key ? 'border-indigo-500 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 dark:text-gray-400 hover:border-gray-300 hover:text-gray-700 dark:hover:text-gray-300' }}">
                    {{ $label }}
                    <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div class="overflow-x-auto bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-900/50">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    <th class="px-4 py-3">Reference</th>
                    <th class="px-4 py-3">Submission</th>
                    <th class="px-4 py-3">Creator</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($submissions as $submission)
                    <tr wire:key="cs-{{ $submission->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <td class="px-4 py-3">
                            <div class="font-mono font-semibold text-gray-900 dark:text-white">{{ $submission->reference }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->created_at->format('M j, Y') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 dark:text-white truncate max-w-sm">{{ $submission->title }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->kind_label }} · {{ number_format(\App\Models\CreatorSubmission::wordCount($submission->body)) }} words</div>
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            @if($submission->creator)
                                {{ $submission->creator->name }}
                            @else
                                {{ $submission->user?->name }} <span class="text-xs text-gray-500 dark:text-gray-400">(contributor)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' => $submission->status === 'pending',
                                'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' => $submission->status === 'changes_requested',
                                'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' => $submission->status === 'approved',
                                'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => $submission->status === 'declined',
                            ])>{{ $submission->isPublished() ? 'Published' : $submission->status_label }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="open('{{ $submission->reference }}')" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Open</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">No submissions here.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $submissions->links() }}</div>

    @if($selected)
        <div class="fixed inset-0 z-50 flex justify-end" wire:key="detail-{{ $selected->reference }}">
            <div class="absolute inset-0 bg-black/40" wire:click="close"></div>
            <div class="relative w-full max-w-2xl h-full overflow-y-auto bg-white dark:bg-gray-800 shadow-xl">
                <div class="sticky top-0 z-10 flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $selected->title }}</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-mono">{{ $selected->reference }}</span> · {{ $selected->kind_label }} · {{ $selected->status_label }}
                            @if($selected->reviewed_at) · reviewed {{ $selected->reviewed_at->diffForHumans() }}{{ $selected->reviewer ? ' by '.$selected->reviewer->name : '' }} @endif
                        </p>
                    </div>
                    <button wire:click="close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Close">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-6 text-sm">
                    <dl class="grid grid-cols-3 gap-x-4 gap-y-2">
                        <dt class="text-gray-500 dark:text-gray-400">Creator</dt>
                        <dd class="col-span-2 text-gray-900 dark:text-white">
                            @if($selected->creator)
                                <a href="{{ $selected->creator->public_url }}" target="_blank" rel="noopener" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $selected->creator->name }}</a>
                            @else
                                None — contributor piece, byline <strong>{{ $selected->user?->name }}</strong>
                            @endif
                        </dd>
                        <dt class="text-gray-500 dark:text-gray-400">Account</dt>
                        <dd class="col-span-2 text-gray-900 dark:text-white">
                            {{ $selected->user?->name }} · <a href="mailto:{{ $selected->user?->email }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $selected->user?->email }}</a>
                        </dd>
                        @if($selected->release_type)
                            <dt class="text-gray-500 dark:text-gray-400">Release</dt>
                            <dd class="col-span-2 text-gray-900 dark:text-white">
                                {{ $selected->release_type_label }} · {{ $selected->release_date_label }}
                                @if($selected->release_url)
                                    <a href="{{ $selected->release_url }}" target="_blank" rel="noopener nofollow" class="block text-indigo-600 dark:text-indigo-400 hover:underline break-all">{{ $selected->release_url }}</a>
                                @endif
                            </dd>
                        @endif
                        <dt class="text-gray-500 dark:text-gray-400">Links</dt>
                        <dd class="col-span-2 space-y-1">
                            @forelse($selected->links ?? [] as $link)
                                <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="block text-indigo-600 dark:text-indigo-400 hover:underline break-all">
                                    @if(filled($link['label'] ?? null))<span class="text-gray-500 dark:text-gray-400">{{ $link['label'] }}:</span>@endif {{ $link['url'] }}
                                </a>
                            @empty
                                <span class="text-gray-500 dark:text-gray-400">—</span>
                            @endforelse
                        </dd>
                        @if($selected->post)
                            <dt class="text-gray-500 dark:text-gray-400">Post</dt>
                            <dd class="col-span-2">
                                <a href="{{ route('admin.blog.posts.edit', $selected->post_id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">#{{ $selected->post_id }} ({{ $selected->post->status }})</a>
                            </dd>
                        @endif
                    </dl>

                    @if($selected->creator_id && $selected->status !== 'declined')
                        @php $input = 'w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm'; @endphp
                        <form wire:submit="saveType" class="rounded-md border border-gray-200 dark:border-gray-700 p-3 space-y-3">
                            <div>
                                <label for="submission-kind" class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Type <span class="font-normal text-gray-500">(releases are listed on the Releases page)</span></label>
                                <select id="submission-kind" wire:model.live="kind" class="{{ $input }}">
                                    @foreach(config('creator-submissions.kinds') as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('kind') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            @if($kind === 'release')
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="submission-release-type" class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Release type</label>
                                        <select id="submission-release-type" wire:model="releaseType" class="{{ $input }}">
                                            <option value="">Choose…</option>
                                            @foreach(config('creator-submissions.release_types') as $key => $option)
                                                <option value="{{ $key }}">{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                        @error('releaseType') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="submission-release-date" class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Release date</label>
                                        <input id="submission-release-date" type="date" wire:model="releaseDate" class="{{ $input }}">
                                        @error('releaseDate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div>
                                    <label for="submission-release-url" class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Release link <span class="font-normal text-gray-500">(optional, shown as a button)</span></label>
                                    <input id="submission-release-url" type="url" wire:model="releaseUrl" maxlength="500" placeholder="https://" class="{{ $input }}">
                                    @error('releaseUrl') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @endif
                            <div class="flex items-center gap-3">
                                <button type="submit" wire:loading.attr="disabled"
                                        class="inline-flex items-center px-4 py-2 rounded-md border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-50 dark:hover:bg-indigo-900/30 disabled:opacity-60">Save type</button>
                                @if(session('type_saved')) <span class="text-green-700 dark:text-green-300">{{ session('type_saved') }}</span> @endif
                            </div>
                        </form>
                    @endif

                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white mb-2">
                            Their text
                            <span class="font-normal text-xs text-gray-500 dark:text-gray-400">· {{ number_format(\App\Models\CreatorSubmission::wordCount($selected->body)) }} words</span>
                        </h3>
                        {{-- bodyHtml() is sanitized (allowlisted tags, no attributes) / escaped for older plain-text bodies. --}}
                        <div class="prose prose-sm dark:prose-invert max-w-none text-gray-700 dark:text-gray-300 rounded-md bg-gray-50 dark:bg-gray-900/50 p-3 max-h-96 overflow-y-auto">{!! $selected->bodyHtml() !!}</div>
                    </div>

                    @if(filled($selected->notes))
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Notes for editors</h3>
                            <p class="whitespace-pre-line text-gray-700 dark:text-gray-300 rounded-md bg-gray-50 dark:bg-gray-900/50 p-3">{{ $selected->notes }}</p>
                        </div>
                    @endif

                    @if($selected->getMedia('images')->isNotEmpty())
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Images <span class="font-normal text-xs text-gray-500 dark:text-gray-400">· first becomes the cover</span></h3>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach($selected->getMedia('images') as $media)
                                    <a href="{{ $media->getUrl() }}" target="_blank" rel="noopener" class="block aspect-square overflow-hidden rounded-md bg-gray-100 dark:bg-gray-700">
                                        <img src="{{ $media->getUrl() }}" alt="{{ $media->file_name }}" class="w-full h-full object-cover">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <hr class="border-gray-200 dark:border-gray-700">

                    @if($selected->isResubmission())
                        <div class="rounded-md bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3">
                            <p class="font-semibold text-blue-800 dark:text-blue-300">Resubmitted after changes</p>
                            @if(filled($selected->review_note))
                                <p class="mt-1 text-blue-800 dark:text-blue-300 whitespace-pre-line"><span class="font-medium">You asked:</span> {{ $selected->review_note }}</p>
                            @endif
                        </div>
                    @elseif($selected->awaitingChanges())
                        <div class="rounded-md bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 text-blue-800 dark:text-blue-300">
                            Waiting for the {{ $selected->creator_id ? 'creator' : 'contributor' }} to edit and resubmit. You can still approve or decline it as it is.
                        </div>
                    @endif

                    @if(in_array($selected->status, ['pending', 'changes_requested'], true))
                        <div class="space-y-4">
                            <x-admin.ai-review :review="$aiReview"
                                description="Checks the text, links and images against the submission policy. Advisory only."
                                note-hint="The AI also suggested a note for the box below. Edit it, then use Request changes." />

                            <div>
                                <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Note to the {{ $selected->creator_id ? 'creator' : 'contributor' }} <span class="font-normal text-gray-500">(sent with Request changes or Decline)</span></label>
                                <textarea wire:model="reviewNote" rows="3" maxlength="2000"
                                          class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                                @error('reviewNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="submission-category" class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Category <span class="font-normal text-gray-500">(needed to publish)</span></label>
                                <select id="submission-category" wire:model="categoryId"
                                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option value="">Choose a category…</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @if($aiCategory) <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">AI review picked: {{ $aiCategory }}</p> @endif
                                @error('categoryId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button wire:click="approveAndPublish" wire:loading.attr="disabled"
                                        wire:confirm="Publish this now and email the {{ $selected->creator_id ? 'creator' : 'contributor' }}?{{ $selected->getMedia('images')->isEmpty() ? ' It has no cover image.' : '' }}"
                                        class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 disabled:opacity-60">
                                    Approve &amp; publish
                                </button>
                                <button wire:click="approve" wire:loading.attr="disabled"
                                        class="inline-flex items-center px-4 py-2 rounded-md border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-50 dark:hover:bg-indigo-900/30 disabled:opacity-60">
                                    Approve &amp; open as draft
                                </button>
                                <button wire:click="requestChanges" wire:loading.attr="disabled"
                                        wire:confirm="Send this note and ask the {{ $selected->creator_id ? 'creator' : 'contributor' }} to edit and resubmit?"
                                        class="inline-flex items-center px-4 py-2 rounded-md border border-indigo-300 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-50 dark:hover:bg-indigo-900/30 disabled:opacity-60">
                                    {{ $selected->awaitingChanges() ? 'Send note again' : 'Request changes' }}
                                </button>
                                <button wire:click="decline" wire:loading.attr="disabled"
                                        wire:confirm="Decline this submission and email the creator?"
                                        class="inline-flex items-center px-4 py-2 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-sm font-semibold hover:bg-gray-200 dark:hover:bg-gray-600 disabled:opacity-60">
                                    Decline
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Approving creates a post ({{ $selected->creator_id ? 'creator attached' : 'contributor byline' }}, cover image set). Publish puts it live as submitted; open as draft takes you to the editor first. The {{ $selected->creator_id ? 'creator' : 'contributor' }} is emailed automatically when it goes live. Request changes emails your note with a link to edit and resubmit, without using another free slot.
                            </p>
                        </div>
                    @elseif($selected->status === 'approved' && $selected->post_id)
                        <a href="{{ route('admin.blog.posts.edit', $selected->post_id) }}"
                           class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500">
                            Open post in editor
                        </a>
                    @elseif(filled($selected->review_note))
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Note sent to creator</h3>
                            <p class="whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $selected->review_note }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
