{{-- Product card for the tech showcase. Expects $product with media loaded. --}}
<a href="{{ route('tech.show', $product->slug) }}"
   class="group relative flex flex-col bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-5">
    <div class="flex items-start gap-4">
        @include('tech.partials.logo', ['product' => $product, 'size' => 'w-14 h-14 text-xl'])
        <div class="min-w-0 flex-1">
            <h3 class="text-base font-bold text-gray-900 dark:text-white group-hover:text-primary transition-colors truncate">{{ $product->name }}</h3>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate">{{ $product->category }} &middot; {{ $product->country }}</p>
        </div>
    </div>
    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300 line-clamp-3">{{ $product->tagline }}</p>
    <div class="mt-auto pt-4 flex flex-wrap items-center gap-1.5">
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">{{ $product->type_label }}</span>
        @if($product->is_featured)
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-50 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">Featured</span>
        @endif
    </div>
</a>
