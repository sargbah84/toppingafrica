{{-- Logo and screenshot inputs. Expects $product (or null) and the image-picker-data Alpine state. --}}
<div>
    <label for="tp-logo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Logo</label>
    <div class="mt-2 flex items-center gap-4">
        <template x-if="logo"><img :src="logo" alt="New logo" class="w-16 h-16 rounded-2xl object-contain bg-white border border-gray-200"></template>
        @if($product?->logo_url)
            <img x-show="! logo" src="{{ $product->logo_url }}" alt="Current logo" class="w-16 h-16 rounded-2xl object-contain bg-white border border-gray-200">
        @endif
        <input id="tp-logo" type="file" accept="image/jpeg,image/png,image/webp" @change="pick($event, true)" class="text-sm text-gray-600 dark:text-gray-300">
    </div>
    <x-input-error :messages="$errors->get('logo')" class="mt-1" />
</div>

<div>
    <label for="tp-shots" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Screenshots (up to {{ config('tech-showcase.max_screenshots') }})</label>
    <div class="mt-2 flex flex-wrap gap-3">
        @foreach($product?->getMedia('screenshots') ?? [] as $shot)
            <div class="relative" wire:key="shot-{{ $shot->id }}">
                <img src="{{ $shot->getUrl() }}" alt="Screenshot {{ $loop->iteration }}" class="h-28 w-auto rounded-md border border-gray-200 dark:border-gray-700">
                <button type="button" wire:click="deleteScreenshot({{ $shot->id }})" wire:confirm="Delete this screenshot?"
                        class="absolute top-1 right-1 rounded bg-black/70 px-1.5 py-0.5 text-xs text-white" aria-label="Delete screenshot {{ $loop->iteration }}">&times;</button>
            </div>
        @endforeach
        <template x-for="(shot, index) in shots" :key="index">
            <div class="relative">
                <img :src="shot" alt="New screenshot" class="h-28 w-auto rounded-md border border-gray-200 dark:border-gray-700">
                <button type="button" @click="shots.splice(index, 1)" class="absolute top-1 right-1 rounded bg-black/70 px-1.5 py-0.5 text-xs text-white" aria-label="Remove new screenshot">&times;</button>
            </div>
        </template>
    </div>
    <input id="tp-shots" type="file" multiple accept="image/jpeg,image/png,image/webp" @change="pick($event, false)" class="mt-2 text-sm text-gray-600 dark:text-gray-300">
    <x-input-error :messages="$errors->get('screenshots')" class="mt-1" />
</div>
<p x-show="imageError" x-text="imageError" x-cloak class="text-sm text-red-600 dark:text-red-400"></p>
