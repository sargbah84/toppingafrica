<x-layouts.blog
    title="Contributor program"
    :metaDescription="'Apply to write for Topping Africa as a contributor.'"
    :noindex="true"
>

<section class="max-w-container mx-auto px-4 py-8">
    <div class="flex flex-col sm:flex-row gap-6">
        @include('dashboard.partials.sidebar')

        <div class="flex-1 min-w-0 max-w-3xl">
            <h1 class="text-2xl font-black text-gray-900 dark:text-white mb-1">Contributor program</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                Write for Topping Africa under your own name. Every application is screened by our editors.
                <a href="{{ route('landing.contributors') }}" class="text-primary hover:underline">How it works</a>
            </p>

            @if(session('success'))
                <div class="mb-5 rounded-md bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                    <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
                </div>
            @endif

            @if($application?->status === 'approved')
                <div class="rounded-lg border border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/20 p-6">
                    <h2 class="text-base font-bold text-green-800 dark:text-green-200 mb-1">You're a Topping Africa contributor</h2>
                    <p class="text-sm text-green-800 dark:text-green-200">
                        You can submit up to {{ $application->monthlyLimit() }} articles a month, published under your name after an editor reviews them.
                    </p>
                    <div class="mt-4 flex flex-wrap items-center gap-4">
                        <a href="{{ route('creator-submissions.create') }}"
                           class="inline-flex items-center px-4 py-2 bg-primary text-white text-sm font-semibold rounded-md hover:bg-primary-hover transition-colors">
                            Submit an article
                        </a>
                        <a href="{{ $user->contributorProfileUrl() }}" target="_blank" class="text-sm font-semibold text-green-800 dark:text-green-200 hover:underline">View your public page →</a>
                        <a href="{{ route('dashboard.settings') }}" class="text-sm font-semibold text-green-800 dark:text-green-200 hover:underline">Edit your bio</a>
                    </div>
                </div>
            @elseif($application?->status === 'pending')
                <div class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20 p-6">
                    <h2 class="text-base font-bold text-amber-800 dark:text-amber-200 mb-1">Your application is being reviewed</h2>
                    <p class="text-sm text-amber-800 dark:text-amber-200">
                        Reference {{ $application->reference }}, sent {{ $application->created_at->format('M j, Y') }}. We'll email you once an editor has reviewed it.
                    </p>
                </div>
            @elseif($application?->status === 'revoked')
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Contributor access has ended</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Your contributor access was removed by our editors. Reply to any of our emails if you have questions.
                    </p>
                </div>
            @elseif(! $canApply)
                <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white mb-1">Your last application wasn't accepted</h2>
                    @if(filled($application->review_note))
                        <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line mb-2">Editor's note: {{ $application->review_note }}</p>
                    @endif
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        You can apply again from {{ $application->canReapplyAt()->format('F j, Y') }}.
                    </p>
                </div>
            @else
                @if($application?->status === 'declined')
                    <p class="mb-6 text-sm text-gray-600 dark:text-gray-400">Your previous application wasn't accepted, but you're welcome to apply again.</p>
                @endif

                <div class="mb-6 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 p-5 text-sm text-gray-600 dark:text-gray-400">
                    <p class="font-semibold text-gray-900 dark:text-white mb-2">What we look for</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Clear, original writing. Show us links to things you've written: articles, blog posts or long social posts.</li>
                        <li>Knowledge of your topic and of Africa or the African diaspora.</li>
                        <li>Positive, forward-looking stories about creators, founders, innovation and culture.</li>
                    </ul>
                    <p class="mt-3">Approved contributors can submit up to {{ $defaultLimit }} articles a month. Every article is still reviewed by an editor, and links are marked nofollow.</p>
                </div>

                @if($errors->any())
                    <div class="mb-6 rounded-md bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4">
                        <p class="text-sm font-semibold text-red-700 dark:text-red-300 mb-1">Please fix the following:</p>
                        <ul class="list-disc list-inside text-sm text-red-700 dark:text-red-300 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @unless($user->hasVerifiedEmail())
                    <div class="mb-6 rounded-md bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200">
                        Please verify your email address before applying. Check your inbox for the verification link.
                    </div>
                @endunless

                <form action="{{ route('contributor.store') }}" method="POST" class="space-y-6"
                      x-data="{ submitting: false }" x-on:submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                    @csrf

                    <div>
                        <label for="bio" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">About you *</label>
                        <textarea id="bio" name="bio" rows="4" required minlength="80" maxlength="1000"
                                  placeholder="Who you are, what you do and why you want to write for Topping Africa. If approved, this can become your author bio."
                                  class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('bio') }}</textarea>
                    </div>

                    <fieldset>
                        <legend class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Topics you want to write about * <span class="font-normal text-gray-500">(up to 4)</span></legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($topics as $key => $label)
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="topics[]" value="{{ $key }}" @checked(in_array($key, old('topics', []), true))
                                           class="rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="space-y-2">
                        <legend class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Writing samples * <span class="font-normal text-gray-500">(at least one link)</span></legend>
                        @for($i = 0; $i < $maxSamples; $i++)
                            <input name="writing_samples[]" type="url" maxlength="500" value="{{ old("writing_samples.$i") }}" placeholder="https://"
                                   aria-label="Writing sample {{ $i + 1 }}"
                                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                        @endfor
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="website_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Website</label>
                            <input id="website_url" name="website_url" type="url" maxlength="500" value="{{ old('website_url') }}" placeholder="https://"
                                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                        </div>
                        <div>
                            <label for="social_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">LinkedIn or social profile</label>
                            <input id="social_url" name="social_url" type="url" maxlength="500" value="{{ old('social_url') }}" placeholder="https://"
                                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                        </div>
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Country</label>
                            <input id="country" name="country" type="text" maxlength="80" value="{{ old('country') }}"
                                   class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">
                        </div>
                    </div>

                    <div>
                        <label for="pitch" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Your first story idea *</label>
                        <textarea id="pitch" name="pitch" rows="5" required minlength="100" maxlength="2000"
                                  placeholder="A headline and a few sentences on what the story is, who it's about and why our readers will care."
                                  class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:border-primary focus:ring-primary">{{ old('pitch') }}</textarea>
                    </div>

                    <label class="flex items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
                        <input type="checkbox" name="guidelines_accepted" value="1" required @checked(old('guidelines_accepted'))
                               class="mt-0.5 rounded border-gray-300 dark:border-gray-600 text-primary focus:ring-primary">
                        <span>I'll submit only original work I have the right to publish, I understand editors review and may edit or decline every article,
                            and I won't use contributor articles for paid placements or undisclosed advertising.</span>
                    </label>

                    <x-turnstile action="contributor_application" />

                    <button type="submit" :disabled="submitting"
                            class="inline-flex items-center justify-center px-6 py-3 bg-primary text-white font-semibold rounded-md hover:bg-primary-hover disabled:opacity-60 transition-colors">
                        <span x-show="!submitting">Send application</span>
                        <span x-show="submitting" x-cloak>Sending…</span>
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>

</x-layouts.blog>
