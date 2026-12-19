<div>
    <x-slot name="header">Contributors</x-slot>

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
            Screen writers who apply to the contributor program. Approved contributors submit articles into
            <a href="{{ route('admin.creator-submissions.index') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Creator Submissions</a>,
            published under their own byline. Default allowance: {{ $defaultLimit }}/month
            (<a href="{{ route('admin.settings.index') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">change in Settings</a>).
        </p>
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name, email, reference…"
               class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm w-64">
    </div>

    <div class="mb-4 border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex gap-x-6 overflow-x-auto" aria-label="Tabs">
            @foreach(['pending' => 'Pending review', 'approved' => 'Contributors', 'declined' => 'Declined', 'revoked' => 'Revoked', 'all' => 'All'] as $key => $label)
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
                    <th class="px-4 py-3">Applicant</th>
                    <th class="px-4 py-3">Topics</th>
                    <th class="px-4 py-3">Allowance</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($applications as $application)
                    <tr wire:key="ca-{{ $application->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <td class="px-4 py-3">
                            <div class="font-mono font-semibold text-gray-900 dark:text-white">{{ $application->reference }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $application->created_at->format('M j, Y') }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900 dark:text-white">{{ $application->user?->name }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $application->user?->email }}{{ $application->country ? ' · '.$application->country : '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300 max-w-xs">{{ implode(', ', $application->topic_labels) }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ $application->monthlyLimit() }}/mo
                            @if($application->monthly_limit !== null)
                                <span class="text-xs text-indigo-600 dark:text-indigo-400">custom</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span @class([
                                'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' => $application->status === 'pending',
                                'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' => $application->status === 'approved',
                                'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' => $application->status === 'declined',
                                'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300' => $application->status === 'revoked',
                            ])>{{ $application->status_label }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="open('{{ $application->reference }}')" class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Open</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">No applications here.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $applications->links() }}</div>

    @if($selected)
        <div class="fixed inset-0 z-50 flex justify-end" wire:key="detail-{{ $selected->reference }}">
            <div class="absolute inset-0 bg-black/40" wire:click="close"></div>
            <div class="relative w-full max-w-2xl h-full overflow-y-auto bg-white dark:bg-gray-800 shadow-xl">
                <div class="sticky top-0 z-10 flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $selected->user?->name }}</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            <span class="font-mono">{{ $selected->reference }}</span> · {{ $selected->status_label }}
                            @if($selected->reviewed_at) · reviewed {{ $selected->reviewed_at->diffForHumans() }}{{ $selected->reviewer ? ' by '.$selected->reviewer->name : '' }} @endif
                        </p>
                    </div>
                    <button wire:click="close" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Close">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-6 text-sm">
                    <dl class="grid grid-cols-3 gap-x-4 gap-y-2">
                        <dt class="text-gray-500 dark:text-gray-400">Account</dt>
                        <dd class="col-span-2 text-gray-900 dark:text-white">
                            <a href="mailto:{{ $selected->user?->email }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $selected->user?->email }}</a>
                            · joined {{ $selected->user?->created_at?->format('M Y') }}
                            @if($previousApplications) · {{ $previousApplications }} earlier {{ \Illuminate\Support\Str::plural('application', $previousApplications) }} @endif
                        </dd>
                        <dt class="text-gray-500 dark:text-gray-400">Country</dt>
                        <dd class="col-span-2 text-gray-900 dark:text-white">{{ $selected->country ?: '—' }}</dd>
                        <dt class="text-gray-500 dark:text-gray-400">Topics</dt>
                        <dd class="col-span-2 text-gray-900 dark:text-white">{{ implode(', ', $selected->topic_labels) }}</dd>
                        <dt class="text-gray-500 dark:text-gray-400">Writing samples</dt>
                        <dd class="col-span-2 space-y-1">
                            @foreach($selected->writing_samples ?? [] as $url)
                                <a href="{{ $url }}" target="_blank" rel="noopener nofollow" class="block text-indigo-600 dark:text-indigo-400 hover:underline break-all">{{ $url }}</a>
                            @endforeach
                        </dd>
                        @foreach(['website_url' => 'Website', 'social_url' => 'Social profile'] as $field => $label)
                            @if($selected->$field)
                                <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                                <dd class="col-span-2"><a href="{{ $selected->$field }}" target="_blank" rel="noopener nofollow" class="text-indigo-600 dark:text-indigo-400 hover:underline break-all">{{ $selected->$field }}</a></dd>
                            @endif
                        @endforeach
                        @if($selected->status === 'approved' || $submissionCount)
                            <dt class="text-gray-500 dark:text-gray-400">Contributor articles</dt>
                            <dd class="col-span-2 text-gray-900 dark:text-white">{{ $submissionCount }} submitted</dd>
                        @endif
                    </dl>

                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white mb-2">About them</h3>
                        <p class="whitespace-pre-line text-gray-700 dark:text-gray-300 rounded-md bg-gray-50 dark:bg-gray-900/50 p-3">{{ $selected->bio }}</p>
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-white mb-2">First story idea</h3>
                        <p class="whitespace-pre-line text-gray-700 dark:text-gray-300 rounded-md bg-gray-50 dark:bg-gray-900/50 p-3">{{ $selected->pitch }}</p>
                    </div>

                    <hr class="border-gray-200 dark:border-gray-700">

                    <div>
                        <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Monthly allowance</label>
                        <div class="flex items-center gap-3">
                            <input wire:model="monthlyLimit" type="number" min="1" max="100" placeholder="{{ $defaultLimit }}"
                                   class="w-24 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                            <span class="text-xs text-gray-500 dark:text-gray-400">articles a month. Leave empty to use the site default ({{ $defaultLimit }}).</span>
                            @if($selected->status === 'approved')
                                <button wire:click="saveLimit" class="ml-auto text-indigo-600 dark:text-indigo-400 hover:underline font-medium">Save</button>
                            @endif
                        </div>
                        @error('monthlyLimit') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if($selected->status === 'pending')
                        <x-admin.ai-review :review="$aiReview"
                            description="Screens the bio, story idea and samples against what we look for. It can't open the sample links. Advisory only."
                            note-hint="The AI also suggested a note for the box below. Edit it before declining, and clear it if you approve." />
                    @endif

                    @if($selected->status !== 'approved')
                        <div>
                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1">Note to the applicant <span class="font-normal text-gray-500">(included in the email)</span></label>
                            <textarea wire:model="reviewNote" rows="3" maxlength="2000"
                                      class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                            @error('reviewNote') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3">
                        @if($selected->status !== 'approved')
                            <button wire:click="approve" wire:loading.attr="disabled"
                                    wire:confirm="Approve {{ $selected->user?->name }} as a contributor and email them?"
                                    class="inline-flex items-center px-4 py-2 rounded-md bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-500 disabled:opacity-60">
                                {{ $selected->status === 'pending' ? 'Approve' : 'Approve after all' }}
                            </button>
                        @endif
                        @if($selected->status === 'pending')
                            <button wire:click="decline" wire:loading.attr="disabled"
                                    wire:confirm="Decline this application and email the applicant?"
                                    class="inline-flex items-center px-4 py-2 rounded-md bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-sm font-semibold hover:bg-gray-200 dark:hover:bg-gray-600 disabled:opacity-60">
                                Decline
                            </button>
                        @endif
                        @if($selected->status === 'approved')
                            <button wire:click="revoke" wire:loading.attr="disabled"
                                    wire:confirm="Remove {{ $selected->user?->name }}'s contributor access? They won't be able to submit new articles. They are not emailed."
                                    class="inline-flex items-center px-4 py-2 rounded-md bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-300 text-sm font-semibold hover:bg-red-100 dark:hover:bg-red-900/50 disabled:opacity-60">
                                Revoke access
                            </button>
                        @endif
                    </div>

                    @if($selected->status !== 'pending' && filled($selected->review_note))
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white mb-2">Note sent to applicant</h3>
                            <p class="whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $selected->review_note }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
