{{-- Ranked bars with their numbers. Expects $title and $rows (label, count, share). --}}
<div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-5">
    <h2 class="text-base font-bold text-gray-900 dark:text-white">{{ $title }}</h2>
    <ul class="mt-3 space-y-3">
        @foreach($rows as $row)
            <li>
                <div class="flex justify-between gap-4 text-sm">
                    <span class="truncate text-gray-600 dark:text-gray-300">{{ $row['label'] }}</span>
                    <span class="flex-shrink-0 font-semibold text-gray-900 dark:text-white">{{ number_format($row['count']) }} <span class="font-normal text-gray-500 dark:text-gray-400">({{ $row['share'] }}%)</span></span>
                </div>
                <div class="mt-1 h-2 rounded-r bg-primary dark:bg-rose-500" style="width: {{ max(1, $row['share']) }}%"></div>
            </li>
        @endforeach
    </ul>
</div>
