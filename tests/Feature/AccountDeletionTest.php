<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ContributorApplication;
use App\Models\Creator;
use App\Models\CreatorSubmission;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake(config('media-library.disk_name'));
    }

    public function test_deleting_an_account_erases_personal_details_and_keeps_published_posts(): void
    {
        $user = User::factory()->create(['name' => 'Kofi Mensah', 'email' => 'kofi@example.com', 'bio' => 'Accra writer bio', 'username' => 'kofi-mensah', 'provider' => 'google', 'provider_id' => '123']);
        $user->addMediaFromString('x')->usingFileName('me.txt')->toMediaCollection('avatar');
        ContributorApplication::create(['user_id' => $user->id, 'status' => 'approved', 'bio' => 'x', 'topics' => ['tech'], 'writing_samples' => ['https://example.com'], 'pitch' => 'x']);
        $post = $this->makePost($user, 'Written by Kofi');
        $this->submission($user, ['post_id' => $post->id, 'status' => 'approved']);
        $this->submission($user);

        $this->get(route('blog.show', $post->slug))->assertSee('Kofi Mensah');
        $this->deleteAccount($user);

        $this->assertGuest();
        $row = User::withTrashed()->find($user->id);
        $this->assertTrue($row->trashed());
        foreach (['bio', 'username', 'provider', 'provider_id', 'avatar', 'website', 'social_links'] as $field) {
            $this->assertNull($row->$field, $field);
        }
        $this->assertStringNotContainsString('Kofi', $row->toJson());
        $this->assertCount(0, $row->getMedia('avatar'));
        $this->assertSame(0, ContributorApplication::count());
        $this->assertSame([$post->id], CreatorSubmission::pluck('post_id')->all(), 'only the published submission stays');
        $this->assertFalse(Activity::where('properties', 'like', '%kofi@example.com%')->orWhere('properties', 'like', '%Kofi Mensah%')->exists());

        $this->get(route('blog.show', $post->slug))->assertOk()
            ->assertSee('Former contributor')->assertDontSee('Kofi Mensah')->assertDontSee('Accra writer bio');
        $this->get('/contributors/kofi-mensah')->assertNotFound();

        // The address can sign up again.
        $this->assertNotSame($user->id, User::factory()->create(['email' => 'kofi@example.com'])->id);
    }

    public function test_creator_pages_come_down_and_their_posts_lose_the_name(): void
    {
        $user = User::factory()->create();
        $creator = Creator::create(['user_id' => $user->id, 'name' => 'Ada Beats', 'bio' => 'x', 'country' => 'Ghana', 'category' => 'Music', 'status' => 'published', 'contact_email' => 'ada@example.com', 'claimed_by_email' => 'ada@example.com']);
        $post = $this->makePost(User::factory()->create(['is_staff' => true]), 'New single');
        $this->submission($user, ['creator_id' => $creator->id, 'post_id' => $post->id, 'status' => 'approved']);
        $this->assertSame('Ada Beats', $post->fresh()->byline['name']);

        $this->deleteAccount($user);

        $creator->refresh();
        $this->assertNull($creator->user_id);
        $this->assertNull($creator->contact_email);
        $this->assertNull($creator->claimed_by_email);
        $this->get(route('creators.show', $creator->slug))->assertNotFound();
        $this->assertSame('Former contributor', $post->fresh()->byline['name']);
        $this->assertFalse(Activity::where('properties', 'like', '%ada@example.com%')->exists());
    }

    public function test_posts_by_deleted_staff_still_say_staff(): void
    {
        $staff = User::factory()->create(['is_staff' => true]);
        $post = $this->makePost($staff, 'Staff story');
        $staff->delete();

        $this->assertSame('Staff', $post->fresh()->byline['name']);
    }

    public function test_the_only_super_admin_cannot_delete_their_account(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin);
        Volt::test('profile.delete-user-form')->set('password', 'password')->call('deleteUser')->assertHasErrors('password');

        $this->assertNotNull($admin->fresh());
    }

    public function test_google_accounts_without_a_password_confirm_with_their_email(): void
    {
        $user = User::factory()->create(['email' => 'Ama@example.com', 'password' => null, 'provider' => 'google', 'provider_id' => '9']);
        $this->actingAs($user);

        $form = Volt::test('profile.delete-user-form')->assertSee('type your email address')->assertDontSee('enter your password');
        $form->call('deleteUser')->assertHasErrors('email');
        $form->set('email', 'someone@example.com')->call('deleteUser')->assertHasErrors('email');
        $this->assertNotNull($user->fresh());
        $this->assertFalse($user->fresh()->trashed());

        $form->set('email', ' ama@example.com ')->call('deleteUser')->assertHasNoErrors()->assertRedirect('/');
        $this->assertGuest();
        $this->assertTrue(User::withTrashed()->find($user->id)->trashed());
    }

    public function test_accounts_with_a_password_cannot_confirm_with_their_email(): void
    {
        // Linked to Google, but still has a password.
        $user = User::factory()->create(['provider' => 'google', 'provider_id' => '10']);
        $this->actingAs($user);

        Volt::test('profile.delete-user-form')->assertSee('enter your password')
            ->set('email', $user->email)->call('deleteUser')->assertHasErrors('password');

        $this->assertFalse($user->fresh()->trashed());
    }

    public function test_deleting_a_user_in_the_admin_erases_their_details_too(): void
    {
        $user = User::factory()->create(['name' => 'Kofi Mensah', 'email' => 'kofi@example.com']);
        $post = $this->makePost($user, 'Written by Kofi');

        $this->actingAs($this->admin())
            ->delete(route('admin.users.destroy', $user))->assertRedirect(route('admin.users.index'));

        $row = User::withTrashed()->find($user->id);
        $this->assertTrue($row->trashed());
        $this->assertStringNotContainsString('Kofi', $row->toJson());
        $this->assertSame('Former contributor', $post->fresh()->byline['name']);
    }

    public function test_only_a_super_admin_can_delete_a_super_admin(): void
    {
        $staff = User::factory()->create(['is_staff' => true]);
        $staff->givePermissionTo(Permission::findOrCreate('manage users'));
        $admins = User::factory()->count(2)->create(['is_super_admin' => true]);

        $this->actingAs($staff)->delete(route('admin.users.destroy', $admins[0]))->assertSessionHas('error');

        $this->assertNotNull($admins[0]->fresh());
        $this->assertFalse($admins[0]->fresh()->trashed());
    }

    public function test_names_cannot_break_out_into_scripts(): void
    {
        $name = "Eve');alert(1);//</script><script>alert(2)</script>";
        $author = User::factory()->create(['name' => $name]);
        $post = $this->makePost($author, 'Hello</script><script>alert(3)</script>');

        $page = html_entity_decode($this->actingAs($this->admin())
            ->get(route('admin.users.index'))->assertOk()->getContent(), ENT_QUOTES);
        $this->assertStringNotContainsString("confirm('Impersonate Eve')", $page);

        $this->get(route('blog.show', $post->slug))->assertOk()
            ->assertDontSee('<script>alert(', false);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $admin->givePermissionTo(Permission::findOrCreate('manage users'));

        return $admin;
    }

    private function deleteAccount(User $user): void
    {
        $this->actingAs($user);
        Volt::test('profile.delete-user-form')->set('password', 'password')->call('deleteUser')->assertHasNoErrors()->assertRedirect('/');
    }

    private function makePost(User $author, string $title): Post
    {
        return Post::create(['author_id' => $author->id, 'title' => $title, 'content' => '<p>Body</p>', 'post_type' => 'article', 'status' => 'published', 'published_at' => now()->subHour(), 'is_contributed' => true]);
    }

    private function submission(User $user, array $attributes = []): CreatorSubmission
    {
        return CreatorSubmission::create($attributes + ['user_id' => $user->id, 'kind' => 'article', 'title' => 'T', 'body' => 'B', 'links' => [], 'status' => 'pending']);
    }
}
