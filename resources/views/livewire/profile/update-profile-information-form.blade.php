<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $bio = '';
    public string $website = '';
    public bool $isContributor = false;

    /** New profile photo as a base64 data URL (project upload pattern). */
    public ?string $photoData = null;
    public ?string $photoName = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->bio = (string) Auth::user()->bio;
        $this->website = (string) Auth::user()->website;
        $this->isContributor = Auth::user()->hasContributorProfile();
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        // Contributors also edit what shows on their public bio page.
        if ($user->hasContributorProfile()) {
            $validated += $this->validate([
                'bio' => ['nullable', 'string', 'max:1000'],
                'website' => ['nullable', 'url:http,https', 'max:255'],
            ]);
            $validated['bio'] = filled($validated['bio']) ? plain_text($validated['bio']) : null;
            $validated['website'] = $validated['website'] ?: null;
        }

        if ($this->photoData) {
            $this->validate(['photoData' => ['string', 'max:7500000']], ['photoData.max' => 'Please use an image under 5 MB.']);

            try {
                $user->setAvatarFromBase64($this->photoData, $this->photoName);
            } catch (\InvalidArgumentException $e) {
                $this->addError('photoData', $e->getMessage());

                return;
            }

            $this->photoData = null;
            $this->photoName = null;
        }

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function removePhoto(): void
    {
        Auth::user()->clearMediaCollection('avatar');
        $this->photoData = null;
        $this->photoName = null;
        $this->dispatch('profile-updated', name: Auth::user()->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form wire:submit="updateProfileInformation" class="mt-6 space-y-6">
        {{-- Profile photo: read in the browser as base64, saved via Media Library on Save. --}}
        <div x-data="{
                preview: null,
                error: null,
                pick(event) {
                    const file = event.target.files[0];
                    this.error = null;
                    if (! file) return;
                    if (! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) { this.error = 'Please choose a JPG, PNG or WebP image.'; return; }
                    if (file.size > 5 * 1024 * 1024) { this.error = 'Please use an image under 5 MB.'; return; }
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.preview = e.target.result;
                        $wire.set('photoData', e.target.result, false);
                        $wire.set('photoName', file.name, false);
                    };
                    reader.readAsDataURL(file);
                },
             }">
            <x-input-label :value="__('Profile photo')" />
            <div class="mt-2 flex items-center gap-4">
                <img :src="preview || @js(auth()->user()->avatar_url)" alt="" class="w-16 h-16 rounded-full object-cover bg-gray-100 dark:bg-gray-700">
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <button type="button" @click="$refs.photo.click()"
                            class="px-3 py-1.5 rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                        {{ __('Choose photo') }}
                    </button>
                    @if (auth()->user()->getFirstMedia('avatar'))
                        <button type="button" wire:click="removePhoto" wire:confirm="Remove your profile photo?" class="text-gray-500 dark:text-gray-400 hover:text-red-600">
                            {{ __('Remove') }}
                        </button>
                    @endif
                    <span x-show="preview" x-cloak class="text-xs text-gray-500 dark:text-gray-400">{{ __('Click Save to keep it.') }}</span>
                </div>
                <input type="file" x-ref="photo" class="hidden" accept="image/jpeg,image/png,image/webp" @change="pick($event)">
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('JPG, PNG or WebP, up to 5 MB. A square photo works best.') }}</p>
            <p x-show="error" x-text="error" x-cloak class="mt-2 text-sm text-red-600"></p>
            <x-input-error class="mt-2" :messages="$errors->get('photoData')" />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800 dark:text-gray-200">
                        {{ __('Your email address is unverified.') }}

                        <button wire:click.prevent="sendVerification" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600 dark:text-green-400">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @if ($isContributor)
            <div>
                <x-input-label for="bio" :value="__('Author bio')" />
                <textarea wire:model="bio" id="bio" rows="4" maxlength="1000"
                          class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"></textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Shown on your <a href="{{ auth()->user()->contributorProfileUrl() }}" target="_blank" class="underline">public contributor page</a> and under your articles.
                </p>
                <x-input-error class="mt-2" :messages="$errors->get('bio')" />
            </div>

            <div>
                <x-input-label for="website" :value="__('Website')" />
                <x-text-input wire:model="website" id="website" type="url" class="mt-1 block w-full" placeholder="https://" />
                <x-input-error class="mt-2" :messages="$errors->get('website')" />
            </div>
        @endif

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            <x-action-message class="me-3" on="profile-updated">
                {{ __('Saved.') }}
            </x-action-message>
        </div>
    </form>
</section>
