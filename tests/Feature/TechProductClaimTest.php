<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ManageTechProducts;
use App\Livewire\EditOwnedTechProduct;
use App\Mail\TechProductClaimMail;
use App\Models\Page;
use App\Models\Setting;
use App\Models\TechProduct;
use App\Models\TechProductClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TechProductClaimTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private TechProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Page::where('template', 'tech')->firstOrFail()->update(['status' => 'published']);
        $this->product = TechProduct::create([
            'name' => 'FarmLink', 'tagline' => 'A tagline.', 'description' => str_repeat('Helps farmers sell. ', 10), 'type' => 'app',
            'category' => 'Agriculture', 'country' => 'Kenya', 'africa_connection' => 'african_built', 'founders' => 'Amina Otieno',
            'website_url' => 'https://www.farmlink.example', 'status' => 'published', 'published_at' => now(),
        ]);
    }

    private function claim(User $user): TechProductClaim
    {
        $this->actingAs($user)->post(route('tech.claim.store', 'farmlink'), ['role' => 'Co-founder', 'proof' => 'See our team page.']);

        return TechProductClaim::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_guests_are_sent_to_sign_up_and_hidden_products_cannot_be_claimed(): void
    {
        $this->get(route('tech.show', 'farmlink'))->assertSee('Is this your product?');
        $this->get(route('tech.claim', 'farmlink'))->assertRedirect(route('register'));

        $this->actingAs(User::factory()->unverified()->create())->get(route('tech.claim', 'farmlink'))->assertRedirect(route('verification.notice'));

        $this->product->update(['status' => 'pending']);
        $this->actingAs(User::factory()->create())->get(route('tech.claim', 'farmlink'))->assertNotFound();
    }

    public function test_an_email_on_the_products_domain_is_approved_at_once(): void
    {
        $user = User::factory()->create(['email' => 'amina@farmlink.example']);

        $this->actingAs($user)->get(route('tech.claim', 'farmlink'))->assertOk()->assertSee('approved right away');
        $this->post(route('tech.claim.store', 'farmlink'), ['role' => 'Founder'])->assertRedirect(route('tech.edit', $this->product));

        $this->assertSame($user->id, $this->product->fresh()->user_id);
        $this->get(route('dashboard'))->assertOk()->assertSee('FarmLink');
        $this->get(route('tech.show', 'farmlink'))->assertSee('Edit your product')->assertDontSee('Is this your product?');
    }

    public function test_viewed_products_show_in_the_dashboard_history(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('tech.show', 'farmlink'))->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee(route('tech.show', 'farmlink'));

        $this->product->update(['status' => 'draft']);
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('tech.show', 'farmlink'));
    }

    public function test_lookalike_and_unverified_emails_are_not_trusted(): void
    {
        foreach (['a@notfarmlink.example', 'a@farmlink.example.evil.com', 'a@mail.farmlink.example', 'a@gmail.com', 'a@example'] as $email) {
            $this->assertFalse(TechProductClaim::emailMatchesWebsite(User::factory()->make(['email' => $email]), $this->product), $email);
        }
        $this->assertFalse(TechProductClaim::emailMatchesWebsite(User::factory()->unverified()->make(['email' => 'a@farmlink.example']), $this->product));
    }

    public function test_other_claims_wait_for_an_editor_who_approves_one_owner(): void
    {
        config(['promotions.notify_email' => null]);
        Setting::set('contact_email', 'desk@example.com');
        [$owner, $rival] = User::factory()->count(2)->create();
        $claim = $this->claim($owner);
        $this->claim($rival);
        Mail::assertSent(TechProductClaimMail::class, fn ($mail) => $mail->type === 'admin' && $mail->hasTo('desk@example.com'));
        $this->assertNull($this->product->fresh()->user_id);

        // Sending it twice doesn't create a second claim.
        $this->claim($owner);
        $this->assertDatabaseCount('tech_product_claims', 2);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->assertSee('See our team page.')
            ->call('approveClaim', $claim->id)
            ->assertDontSee('See our team page.');

        $this->assertSame($owner->id, $this->product->fresh()->user_id);
        $this->assertSame('declined', TechProductClaim::where('user_id', $rival->id)->value('status'));
        Mail::assertSent(TechProductClaimMail::class, fn ($mail) => $mail->type === 'approved' && $mail->hasTo($owner->email));

        Mail::assertSent(TechProductClaimMail::class, fn ($mail) => $mail->type === 'declined' && $mail->hasTo($rival->email));

        $this->assertStringContainsString('managed by its team', $this->actingAs($rival)->get(route('tech.claim', 'farmlink'))->getContent());
    }

    public function test_an_editor_can_decline_with_a_note_and_the_person_can_try_again(): void
    {
        $user = User::factory()->create();
        $claim = $this->claim($user);

        Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->set("claimNotes.{$claim->id}", 'We could not find you on the site.')
            ->call('declineClaim', $claim->id);

        $this->assertSame('declined', $claim->fresh()->status);
        Mail::assertSent(TechProductClaimMail::class, fn ($mail) => $mail->type === 'declined' && str_contains($mail->render(), 'We could not find you'));
        $this->assertSame('pending', $this->claim($user)->status);
    }

    public function test_the_owner_edits_allowed_details_and_the_team_sees_it(): void
    {
        Storage::fake(config('media-library.disk_name'));
        $owner = User::factory()->create();
        $this->product->update(['user_id' => $owner->id]);

        $page = Livewire::actingAs($owner)->test(EditOwnedTechProduct::class, ['product' => $this->product])
            ->set('form.tagline', 'Sell your harvest from your phone.')
            ->set('form.name', 'Casino')->set('form.website_url', 'https://casino.example')
            ->call('save', self::PNG)->assertHasErrors('rightsConfirmed')
            ->set('form.play_store_url', 'https://evil.example')
            ->call('save')->assertHasErrors('form.play_store_url')
            ->set('form.play_store_url', '')->set('rightsConfirmed', true)
            ->call('save', self::PNG, [self::PNG])->assertHasNoErrors();

        $product = $this->product->fresh();
        $this->assertSame(['FarmLink', 'https://www.farmlink.example', 'Sell your harvest from your phone.'], [$product->name, $product->website_url, $product->tagline]);
        $this->assertCount(1, $product->getMedia('logo'));
        $this->assertStringContainsString('Uploaded by the owner', $product->image_source);
        $this->assertNotNull($product->owner_edited_at);

        $admin = Livewire::actingAs(User::factory()->create(['is_staff' => true]))->test(ManageTechProducts::class)
            ->assertSee('Edited by owner')
            ->call('markChecked', $product->id)->assertDontSee('Edited by owner')
            ->call('removeOwner', $product->id);
        $this->assertNull($product->fresh()->user_id);

        // Access ends with ownership, even in a tab that was already open.
        $this->actingAs($owner);
        $page->call('save')->assertForbidden();
    }

    public function test_only_the_owner_can_open_the_edit_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('tech.edit', $this->product))->assertForbidden();

        $owner = User::factory()->create();
        $this->product->update(['user_id' => $owner->id]);
        $this->actingAs($owner)->get(route('tech.edit', $this->product))->assertOk()->assertSee('FarmLink');
    }
}
