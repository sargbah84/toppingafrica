{{-- Showcase products this user manages or has claimed. Shown only when there are any. --}}
@if($techProducts->isNotEmpty() || $techClaims->isNotEmpty())
    <div class="mb-8">
        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-4">Your products</h2>
        <div class="space-y-3">
            @foreach($techProducts as $product)
                <div class="flex items-center gap-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                    @include('tech.partials.logo', ['product' => $product, 'size' => 'w-12 h-12 text-lg'])
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-gray-900 dark:text-white truncate">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $product->isPublished() ? $product->tagline : 'Not published at the moment' }}</p>
                    </div>
                    <a href="{{ route('tech.edit', $product) }}" class="px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded-md hover:bg-primary-hover transition-colors">Edit</a>
                </div>
            @endforeach
            @foreach($techClaims as $claim)
                <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 text-sm text-gray-600 dark:text-gray-300">
                    <span class="font-bold text-gray-900 dark:text-white">{{ $claim->product->name }}</span>: we're checking your claim and will email you.
                </div>
            @endforeach
        </div>
    </div>
@endif
