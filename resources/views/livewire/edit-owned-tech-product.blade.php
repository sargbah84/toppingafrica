@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white shadow-sm focus:border-primary focus:ring-primary text-sm';
    $label = 'block text-sm font-medium text-gray-700 dark:text-gray-300';
@endphp

<section class="max-w-container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('dashboard') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-primary">&larr; Dashboard</a>
        <div class="mt-4 flex items-center justify-between gap-4">
            <h1 class="text-3xl font-black text-gray-900 dark:text-white">{{ $product->name }}</h1>
            @if($product->isPublished())
                <a href="{{ route('tech.show', $product->slug) }}" class="text-sm font-semibold text-primary hover:underline">View page</a>
            @endif
        </div>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Your changes go live right away, and our team checks them afterwards. To change the name, website, country or category, <a href="mailto:{{ config('mail.from.address') }}" class="text-primary hover:underline">email us</a>.</p>

        @if(session('success'))
            <div class="mt-6 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300" role="status">{{ session('success') }}</div>
        @endif

        <div class="mt-6 space-y-5" x-data="@include('tech.partials.image-picker-data')">
            <div>
                <label for="op-tagline" class="{{ $label }}">Short summary</label>
                <input id="op-tagline" type="text" wire:model="form.tagline" maxlength="160" class="{{ $input }}">
                <x-input-error :messages="$errors->get('form.tagline')" class="mt-1" />
            </div>
            <div>
                <label for="op-description" class="{{ $label }}">Description</label>
                <textarea id="op-description" wire:model="form.description" rows="8" maxlength="5000" class="{{ $input }}"></textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Plain text. Say what it does and who it's for, rather than advertising.</p>
                <x-input-error :messages="$errors->get('form.description')" class="mt-1" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @foreach(['founders' => ['Founder or team', 'text'], 'launched_year' => ['Launch year (optional)', 'number'], 'app_store_url' => ['App Store link (optional)', 'url'], 'play_store_url' => ['Google Play link (optional)', 'url']] as $key => [$text, $type])
                    <div>
                        <label for="op-{{ $key }}" class="{{ $label }}">{{ $text }}</label>
                        <input id="op-{{ $key }}" type="{{ $type }}" wire:model="form.{{ $key }}" class="{{ $input }}">
                        <x-input-error :messages="$errors->get('form.'.$key)" class="mt-1" />
                    </div>
                @endforeach
            </div>

            @include('tech.partials.image-fields', ['product' => $product])

            <div x-show="logo || shots.length" x-cloak>
                <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="rightsConfirmed" class="mt-0.5 rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary">
                    We own these images or have permission to use them, and Topping Africa may show them on this page.
                </label>
            </div>
            <x-input-error :messages="$errors->get('rightsConfirmed')" class="mt-1" />

            <button type="button" @click="$wire.save(logo, shots)" wire:loading.attr="disabled" wire:target="save"
                    class="px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition-colors disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Save changes</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </div>
</section>
