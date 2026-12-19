{{-- Product logo, or its first letter when there is none. Expects $product and $size. --}}
@if($product->logo_url)
    <img src="{{ $product->logo_url }}" alt="{{ $product->name }} logo" loading="lazy"
         class="{{ $size }} shrink-0 rounded-2xl object-contain bg-white border border-gray-100 dark:border-gray-700">
@else
    <div class="{{ $size }} shrink-0 rounded-2xl flex items-center justify-center font-black bg-primary/10 text-primary dark:bg-gray-700 dark:text-white" aria-hidden="true">{{ Str::upper(Str::substr($product->name, 0, 1)) }}</div>
@endif
