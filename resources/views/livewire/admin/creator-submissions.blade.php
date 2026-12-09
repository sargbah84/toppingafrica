<div>
    <x-slot name="header">Creator Submissions</x-slot>

    @if(session('success'))
        <div class="mb-4 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-3 text-sm text-green-700 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-3 text-sm text-red-700 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Free articles and press releases from creators with a live page ({{ config('creator-submissions.monthly_limit') }}/month each)
            and approved contributors. Approving creates a draft post (linked to the creator, or under the contributor's byline); its outbound links render <code>rel="ugc nofollow"</code>.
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
                            <div class="rounded-md border border-gray-200 dark:border-gray-700 p-3 space-y-3">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold text-gray-900 dark:text-white">AI policy review</h3>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Checks the text, links and images against the submission policy. Advisory only.</p>
                                    </div>
                                    <button wire:click="runAiReview" wire:loading.attr="disabled" wire:target="runAiReview"
                                            class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-md border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-50 dark:hover:bg-indigo-900/30 disabled:opacity-60">
                                        <span wire:loading.remove wire:target="runAiReview">{{ $aiReview ? 'Review again' : 'Review with AI' }}</span>
                                        <span wire:loading wire:target="runAiReview">Reviewing…</span>
                                    </button>
                                </div>

                                @if(isset($aiReview['error']))
                                    <p class="text-sm text-red-600 dark:text-red-400">{{ $aiReview['error'] }}</p>
                                @elseif(isset($aiReview['verdict']))
                                    <div class="rounded-md px-3 py-2 {{ [
                                        'approve' => 'bg-green-50 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                                        'approve_with_edits' => 'bg-blue-50 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                                        'request_changes' => 'bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
                                    ][$aiReview['verdict']] ?? 'bg-red-50 text-red-800 dark:bg-red-900/30 dark:text-red-300' }}">
                                        <p class="font-semibold">{{ \App\Services\Blog\SubmissionReviewService::VERDICTS[$aiReview['verdict']] }}</p>
                                        @if(filled($aiReview['summary']))<p class="mt-0.5">{{ $aiReview['summary'] }}</p>@endif
                                    </div>
                                    @if($aiReview['issues'])
                                        <ul class="space-y-2">
                                            @foreach($aiReview['issues'] as $issue)
                                                <li class="flex gap-2">
                                                    <span class="shrink-0 mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $issue['severity'] === 'blocker' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $issue['severity'] }}</span>
                                                    <span class="text-gray-700 dark:text-gray-300"><span class="font-medium">{{ \Illuminate\Support\Str::headline($issue['rule']) }}:</span> {{ $issue['detail'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if(filled($aiReview['note_to_creator']))
                                        <p class="text-xs text-gray-500 dark:text-gray-400">A suggested note has been put in the box below. Edit it, then use Request changes.</p>
                                    @endif
                                @endif
                            </div>

                            <div>
                                <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Note to the {{ $selected->creator_id ? 'creator' : 'contributor' }} <span class="font-normal text-gray-500">(sent with Request changes or Decline)</span></label>
                                <textarea wire:model="reviewNote" rows="3" maxlength="2000"
                                          class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                                @error('reviewNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex flex-wrap gap-3">
                                <button wire:click="approve" wire:loading.attr="disabled"
                                        class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 disabled:opacity-60">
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
                                Approving creates a draft post ({{ $selected->creator_id ? 'creator attached' : 'contributor byline' }}, cover image set{{ $selected->kind === 'press_release' ? ', filed under Press Releases' : '' }}) and opens the editor. The creator is emailed automatically when you publish it. Request changes emails your note with a link to edit and resubmit, without using another free slot.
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
