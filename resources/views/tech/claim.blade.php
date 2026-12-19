<x-layouts.blog :title="'Claim '.$product->name" :noindex="true">

<section class="max-w-container mx-auto px-4 py-8">
    <div class="max-w-xl mx-auto">
        <a href="{{ route('tech.show', $product->slug) }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-primary">&larr; Back to {{ $product->name }}</a>

        <div class="mt-6 flex items-center gap-4">
            @include('tech.partials.logo', ['product' => $product, 'size' => 'w-16 h-16 text-2xl'])
            <h1 class="text-3xl font-black text-gray-900 dark:text-white">Claim {{ $product->name }}</h1>
        </div>

        @if(session('success'))
            <div class="mt-6 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300" role="status">{{ session('success') }}</div>
        @elseif($product->user_id !== null)
            <p class="mt-6 text-gray-700 dark:text-gray-300">This product is already managed by its team. If you think that's a mistake, <a href="mailto:{{ config('mail.from.address') }}" class="text-primary hover:underline">contact us</a>.</p>
        @elseif($pending)
            <p class="mt-6 text-gray-700 dark:text-gray-300">We're checking your claim and will email you at {{ auth()->user()->email }}.</p>
        @else
            <p class="mt-4 text-gray-600 dark:text-gray-400">Once approved, you can update the description, links, logo and screenshots. It's free.</p>

            <form method="POST" action="{{ route('tech.claim.store', $product->slug) }}" class="mt-6 space-y-5">
                @csrf
                <div>
                    <label for="role" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Your role</label>
                    <input id="role" name="role" type="text" required maxlength="120" value="{{ old('role') }}" placeholder="Example: Co-founder"
                           class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </div>

                @if($instant)
                    <p class="rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">Your email address matches the product's website, so your claim will be approved right away.</p>
                @else
                    <div>
                        <label for="proof" class="block text-sm font-medium text-gray-700 dark:text-gray-300">How can we confirm you work on it?</label>
                        <textarea id="proof" name="proof" rows="4" required maxlength="2000"
                                  class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('proof') }}</textarea>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">For example, a link to a team page or a LinkedIn profile that names you. An account with an email address on the product's own domain is approved right away.</p>
                        <x-input-error :messages="$errors->get('proof')" class="mt-1" />
                    </div>
                @endif

                <x-turnstile action="tech_product_claim" />
                <x-input-error :messages="$errors->get('turnstile')" class="mt-1" />

                <button type="submit" class="px-5 py-2.5 bg-primary text-white text-sm font-semibold rounded-lg hover:bg-primary-hover transition-colors">Claim this product</button>
            </form>
        @endif
    </div>
</section>

</x-layouts.blog>
