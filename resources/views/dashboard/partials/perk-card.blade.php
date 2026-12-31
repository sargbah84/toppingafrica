{{-- One perk. Expects $title, $body, $action, $url; $external opens a sponsor-safe new tab. --}}
<div class="flex flex-col bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
    <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $title }}</h3>
    <p class="mt-1 mb-4 text-sm text-gray-600 dark:text-gray-300">{{ $body }}</p>
    <a href="{{ $url }}" @if($external ?? false) target="_blank" rel="nofollow sponsored noopener" @endif
       class="mt-auto text-sm font-semibold text-primary hover:underline">
        {{ $action }} →
    </a>
</div>
