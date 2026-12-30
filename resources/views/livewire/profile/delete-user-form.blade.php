<?php

use App\Livewire\Actions\Logout;
use App\Models\User;
use App\Services\AccountEraser;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    public string $email = '';

    /**
     * People who signed up with Google have no password, so they confirm
     * with their email address instead.
     */
    public function confirmsWith(): string
    {
        return Auth::user()?->password ? 'password' : 'email';
    }

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout, AccountEraser $eraser): void
    {
        $user = Auth::user();
        $field = $this->confirmsWith();

        if ($field === 'password') {
            $this->validate(['password' => ['required', 'string', 'current_password']]);
        } else {
            $this->validate(['email' => ['required', 'string']]);

            if (strtolower(trim($this->email)) !== strtolower($user->email)) {
                $this->addError('email', 'That is not the email address on this account.');

                return;
            }
        }

        // Same rule as the admin users page.
        if ($user->is_super_admin && User::where('is_super_admin', true)->count() <= 1) {
            $this->addError($field, 'You are the only super admin, so this account cannot be deleted.');

            return;
        }

        $logout();
        $eraser->erase($user);

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Your login, personal details and contributor profile will be permanently deleted, along with any articles or releases that aren\'t published yet. Any creator page you own will be taken offline. Published articles stay on the site, credited to "Former contributor", and your comments stay without your name. We keep records of paid orders, and newsletter subscriptions are separate.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable>
        <form wire:submit="deleteUser" class="p-6">

            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                @if ($this->confirmsWith() === 'password')
                    {{ __('This cannot be undone. Please enter your password to confirm you would like to permanently delete your account.') }}
                @else
                    {{ __('This cannot be undone. Please type your email address, :email, to confirm you would like to permanently delete your account.', ['email' => auth()->user()?->email]) }}
                @endif
            </p>

            <div class="mt-6">
                @if ($this->confirmsWith() === 'password')
                    <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                    <x-text-input
                        wire:model="password"
                        id="password"
                        name="password"
                        type="password"
                        class="mt-1 block w-3/4"
                        placeholder="{{ __('Password') }}"
                    />

                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                @else
                    <x-input-label for="delete_account_email" value="{{ __('Email address') }}" class="sr-only" />

                    <x-text-input
                        wire:model="email"
                        id="delete_account_email"
                        name="email"
                        type="email"
                        autocomplete="off"
                        class="mt-1 block w-3/4"
                        placeholder="{{ __('Email address') }}"
                    />

                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                @endif
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
