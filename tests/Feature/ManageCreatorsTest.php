<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ManageCreators;
use App\Mail\CreatorClaimInvite;
use App\Mail\CreatorProfileLive;
use App\Models\Creator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManageCreatorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('creator', 'web');
        Role::findOrCreate('regular', 'web');
    }

    private function staff(): User
    {
        return User::factory()->create(['is_staff' => true]);
    }

    private function makeCreator(array $attributes): Creator
    {
        return Creator::create($attributes + ['bio' => 'Test bio.', 'country' => 'Nigeria', 'category' => 'Tech']);
    }

    public function test_unpublish_moves_user_submitted_creator_back_to_pending_and_demotes_owner(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['creator']);

        $creator = $this->makeCreator([
            'user_id' => $owner->id,
            'name' => 'Suspicious Profile',
            'status' => 'published',
            'claim_token' => 'abc',
            'claim_token_expires_at' => now()->addDay(),
        ]);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('unpublish', $creator->id);

        $creator->refresh();
        $this->assertSame('pending', $creator->status);
        $this->assertNull($creator->claim_token);
        $this->assertTrue($owner->fresh()->hasRole('regular'));
        $this->assertFalse($owner->fresh()->hasRole('creator'));
    }

    public function test_unpublish_keeps_creator_role_when_owner_has_another_live_profile(): void
    {
        $owner = User::factory()->create();
        $owner->syncRoles(['creator']);

        $target = $this->makeCreator(['user_id' => $owner->id, 'name' => 'First One', 'status' => 'published']);
        $this->makeCreator(['user_id' => $owner->id, 'name' => 'Second One', 'status' => 'claimed']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('unpublish', $target->id);

        $this->assertSame('pending', $target->fresh()->status);
        $this->assertTrue($owner->fresh()->hasRole('creator'));
    }

    public function test_preview_shows_pending_submission_with_owner_details(): void
    {
        $owner = User::factory()->create(['name' => 'Submitter Person', 'email' => 'submitter@example.com']);
        $creator = $this->makeCreator(['user_id' => $owner->id, 'name' => 'Pending Hopeful', 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->assertDontSee('Owner account')
            ->call('openPreview', $creator->id)
            ->assertSet('previewingCreatorId', $creator->id)
            ->assertSee('Owner account')
            ->assertSee('submitter@example.com')
            ->assertSee('Test bio.')
            ->assertSee('Re-pull')
            ->call('closePreview')
            ->assertSet('previewingCreatorId', null)
            ->assertDontSee('Owner account');
    }

    public function test_editing_from_preview_closes_the_preview(): void
    {
        $creator = $this->makeCreator(['name' => 'Editable One', 'status' => 'published']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('openPreview', $creator->id)
            ->call('edit', $creator->id)
            ->assertSet('previewingCreatorId', null)
            ->assertSet('showEditModal', true);
    }

    public function test_unpublish_ignores_pending_creators(): void
    {
        $creator = $this->makeCreator(['name' => 'Already Pending', 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('unpublish', $creator->id);

        $this->assertSame('pending', $creator->fresh()->status);
    }

    public function test_approving_user_submitted_profile_emails_the_owner_once(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['name' => 'Ama Owner']);
        $creator = $this->makeCreator(['user_id' => $owner->id, 'name' => 'Ama <Beats>', 'status' => 'pending', 'contact_email' => 'booking@example.com']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('approve', $creator->id)
            ->call('approve', $creator->id);

        $this->assertSame('published', $creator->fresh()->status);
        $this->assertTrue($owner->fresh()->hasRole('creator'));
        Mail::assertQueued(CreatorProfileLive::class, 1);
        Mail::assertQueued(CreatorProfileLive::class, fn ($mail) => $mail->hasTo($owner->email));
        Mail::assertNotQueued(CreatorClaimInvite::class);

        $mail = new CreatorProfileLive($creator->fresh());
        $mail->assertSeeInHtml('Hi Ama Owner');
        $mail->assertSeeInHtml('Ama &lt;Beats&gt;', false);
        $mail->assertSeeInHtml(route('creators.show', $creator->slug));
        $mail->assertSeeInHtml(route('creators.claim.edit-as-owner', $creator->id));
        $mail->assertDontSeeInHtml('quote reference');
    }

    public function test_bulk_approve_emails_owners_and_invites_unclaimed_contacts(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $submitted = $this->makeCreator(['user_id' => $owner->id, 'name' => 'Submitted One', 'status' => 'pending']);
        $listed = $this->makeCreator(['name' => 'Listed One', 'status' => 'pending', 'contact_email' => 'listed@example.com']);
        $noEmail = $this->makeCreator(['name' => 'No Email', 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->set('selected', [$submitted->id, $listed->id, $noEmail->id])
            ->call('bulkApprove');

        $this->assertSame(3, Creator::where('status', 'published')->count());
        Mail::assertQueued(CreatorProfileLive::class, 1);
        Mail::assertQueued(CreatorClaimInvite::class, 1);
        Mail::assertQueued(CreatorClaimInvite::class, function ($mail) {
            $mail->assertDontSeeInHtml("You've requested to claim", false);
            $mail->assertSeeInHtml('published a profile of');

            return $mail->hasTo('listed@example.com') && $mail->isFeatured;
        });
    }

    public function test_requested_claim_invite_keeps_its_wording(): void
    {
        $creator = $this->makeCreator(['name' => 'Asked For It', 'status' => 'published', 'claim_token' => 'abc']);

        (new CreatorClaimInvite($creator))->assertSeeInHtml("You've requested to claim", false);
        (new CreatorClaimInvite($creator, true))->assertSeeInHtml('Someone who knows you');
    }
}
