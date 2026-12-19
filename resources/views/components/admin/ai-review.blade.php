{{-- AI policy review box for the admin review panels. $review is the component's $aiReview array. --}}
@props(['review' => [], 'description', 'noteHint'])

<div class="rounded-md border border-gray-200 dark:border-gray-700 p-3 space-y-3">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h3 class="font-semibold text-gray-900 dark:text-white">AI policy review</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $description }}</p>
        </div>
        <button wire:click="runAiReview" wire:loading.attr="disabled" wire:target="runAiReview"
                class="shrink-0 inline-flex items-center px-3 py-1.5 rounded-md border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-50 dark:hover:bg-indigo-900/30 disabled:opacity-60">
            <span wire:loading.remove wire:target="runAiReview">{{ isset($review['verdict']) ? 'Review again' : 'Review with AI' }}</span>
            <span wire:loading wire:target="runAiReview">Reviewing…</span>
        </button>
    </div>

    @if(isset($review['error']))
        <p class="text-sm text-red-600 dark:text-red-400">{{ $review['error'] }}</p>
    @endif

    @if(isset($review['verdict']))
        @if($review['outdated'])
            <p class="text-sm text-amber-700 dark:text-amber-300">This was edited after the review below. Review again to check the new version.</p>
        @endif
        <div class="rounded-md px-3 py-2 {{ [
            'approve' => 'bg-green-50 text-green-800 dark:bg-green-900/30 dark:text-green-300',
            'approve_with_edits' => 'bg-blue-50 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
            'request_changes' => 'bg-amber-50 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300',
        ][$review['verdict']] ?? 'bg-red-50 text-red-800 dark:bg-red-900/30 dark:text-red-300' }}">
            <p class="font-semibold">{{ \App\Services\Blog\SubmissionReviewService::VERDICTS[$review['verdict']] }}</p>
            @if(filled($review['summary']))<p class="mt-0.5">{{ $review['summary'] }}</p>@endif
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400">Reviewed {{ \Illuminate\Support\Carbon::parse($review['reviewed_at'])->diffForHumans() }}{{ $review['reviewer'] ? ' by '.$review['reviewer'] : '' }}</p>
        @if($review['issues'])
            <ul class="space-y-2">
                @foreach($review['issues'] as $issue)
                    <li class="flex gap-2">
                        <span class="shrink-0 mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold uppercase {{ $issue['severity'] === 'blocker' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $issue['severity'] }}</span>
                        <span class="text-gray-700 dark:text-gray-300"><span class="font-medium">{{ \Illuminate\Support\Str::headline($issue['rule']) }}:</span> {{ $issue['detail'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        @if(filled($review['note']))
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $noteHint }}</p>
            <details class="text-sm text-gray-700 dark:text-gray-300">
                <summary class="cursor-pointer text-xs font-medium text-indigo-600 dark:text-indigo-400">Show the AI's original note</summary>
                <p class="mt-2 whitespace-pre-line">{{ $review['note'] }}</p>
            </details>
        @endif
    @endif
</div>
