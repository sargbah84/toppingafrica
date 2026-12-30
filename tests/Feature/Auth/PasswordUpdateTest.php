<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-password-form')
            ->set('current_password', 'password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-password-form')
            ->set('current_password', 'wrong-password')
            ->set('password', 'new-password')
            ->set('password_confirmation', 'new-password')
            ->call('updatePassword');

        $component
            ->assertHasErrors(['current_password'])
            ->assertNoRedirect();
    }

    public function test_google_accounts_can_set_a_first_password_then_need_it_to_change_it(): void
    {
        $user = User::factory()->create(['password' => null, 'provider' => 'google', 'provider_id' => '1']);
        $this->actingAs($user);

        $form = Volt::test('profile.update-password-form')
            ->assertSee('Set a Password')->assertDontSee('Current Password')
            ->set('password', 'first-password')
            ->set('password_confirmation', 'first-password')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSee('Current Password');

        $this->assertTrue(Hash::check('first-password', $user->refresh()->password));

        $form->set('password', 'second-password')
            ->set('password_confirmation', 'second-password')
            ->call('updatePassword')
            ->assertHasErrors('current_password');

        $this->assertTrue(Hash::check('first-password', $user->refresh()->password));
    }
}
