<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\ManageCreators;
use App\Livewire\SubmitCreatorProfile;
use App\Mail\CreatorClaimInvite;
use App\Mail\CreatorProfileLive;
use App\Mail\CreatorProfileReviewMail;
use App\Models\Creator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_request_changes_then_owner_resubmits_and_it_can_be_approved(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $owner->syncRoles(['regular']);
        $creator = $this->makeCreator(['name' => 'Ada Beats', 'user_id' => $owner->id, 'status' => 'pending']);
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(ManageCreators::class)
            ->call('openProfileDecision', $creator->id)
            ->call('requestProfileChanges')
            ->assertHasErrors('profileNote')
            ->set('profileNote', 'Please add a clear photo of yourself.')
            ->call('requestProfileChanges');

        $creator->refresh();
        $this->assertSame('changes_requested', $creator->status);
        Mail::assertSent(CreatorProfileReviewMail::class, fn ($m) => $m->type === 'changes'
            && $m->hasTo('ada@example.com')
            && str_contains($m->render(), 'Please add a clear photo of yourself.')
            && str_contains($m->render(), route('creators.claim.edit-as-owner', $creator->id)));

        $this->actingAs($owner)->get('/dashboard')->assertSee('Please add a clear photo of yourself.')->assertSee('Edit and resubmit');
        $this->actingAs($owner)->get(route('creators.claim.edit-as-owner', $creator->id))->assertSee('What our team asked you to change');

        $this->actingAs($owner)
            ->post(route('creators.claim.update-as-owner', $creator->id), ['bio' => 'Accra producer making Afrobeats.'])
            ->assertSessionHasErrors('social_links');
        $this->assertSame('changes_requested', $creator->fresh()->status);

        $this->actingAs($owner)
            ->post(route('creators.claim.update-as-owner', $creator->id), [
                'bio' => 'Accra producer making Afrobeats.',
                'social_links' => [['platform' => 'instagram', 'url' => 'https://instagram.com/adabeats']],
            ])
            ->assertRedirect(route('dashboard'));

        $creator->refresh();
        $this->assertSame('pending', $creator->status);
        $this->assertFalse((bool) $creator->pending_claim_edit);
        $this->assertTrue($creator->isResubmission());

        Livewire::actingAs($staff)->test(ManageCreators::class)->set('filter', 'pending')->assertSee('Resubmitted')->call('approve', $creator->id);
        $this->assertSame('published', $creator->fresh()->status);
    }

    public function test_reject_emails_the_owner_and_frees_the_name(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'ada@example.com']);
        $creator = $this->makeCreator(['name' => 'Ada Beats', 'user_id' => $owner->id, 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('openProfileDecision', $creator->id)
            ->set('profileNote', 'We only feature creators with an active audience.')
            ->call('rejectProfile');

        $this->assertNull(Creator::find($creator->id));
        $this->assertFalse($owner->claimedCreators()->exists(), 'owner can submit a new profile');
        Mail::assertSent(CreatorProfileReviewMail::class, fn ($m) => $m->type === 'rejected'
            && $m->hasTo('ada@example.com')
            && str_contains($m->render(), 'We only feature creators with an active audience.'));
    }

    public function test_only_unpublished_user_submitted_profiles_can_be_rejected(): void
    {
        $owner = User::factory()->create();
        $live = $this->makeCreator(['name' => 'Live One', 'user_id' => $owner->id, 'status' => 'published']);
        $generated = $this->makeCreator(['name' => 'Generated One', 'status' => 'pending']);

        Livewire::actingAs($this->staff())->test(ManageCreators::class)->call('openProfileDecision', $live->id)->assertForbidden();
        Livewire::actingAs($this->staff())->test(ManageCreators::class)->call('openProfileDecision', $generated->id)->assertForbidden();
        $this->assertNotNull($live->fresh());
    }

    public function test_ai_review_checks_the_profile_against_the_guidelines(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'tool_use', 'name' => 'submit_review', 'input' => [
                'verdict' => 'decline', 'summary' => 'An information website, not a creator.', 'issues' => [], 'note' => 'We list creators, not websites.',
            ]]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 50],
        ])]);
        $owner = User::factory()->create();
        $creator = $this->makeCreator(['name' => 'Status Check Site', 'user_id' => $owner->id, 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('openProfileDecision', $creator->id)
            ->call('runAiReview')
            ->assertSet('profileNote', 'We list creators, not websites.')
            ->assertSee('An information website, not a creator.');

        Http::assertSent(fn ($request) => str_contains($request['system'], 'creator_businesses')
            && $request['tools'][0]['input_schema']['properties']['verdict']['enum'] === ['approve', 'request_changes', 'decline']
            && str_contains(json_encode($request['messages']), 'Status Check Site'));
    }

    public function test_stored_ai_review_is_shown_again_and_removed_with_the_profile(): void
    {
        Mail::fake();
        $creator = $this->makeCreator(['name' => 'Ada Beats', 'user_id' => User::factory()->create()->id, 'status' => 'pending']);
        $creator->aiReview()->create([
            'result' => ['verdict' => 'request_changes', 'summary' => 'Stored summary.', 'issues' => [], 'note' => 'Stored note.'],
            'fingerprint' => $creator->aiReviewFingerprint(),
            'reviewed_at' => now(),
        ]);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('openProfileDecision', $creator->id)
            ->assertSee('Stored summary.')
            ->assertSet('profileNote', 'Stored note.')
            ->call('rejectProfile');

        $this->assertDatabaseCount('ai_reviews', 0);
    }

    public function test_approve_from_the_review_dialog(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $creator = $this->makeCreator(['name' => 'Ada Beats', 'user_id' => $owner->id, 'status' => 'pending']);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->call('openProfileDecision', $creator->id)
            ->call('approveFromDecision')
            ->assertSet('decidingCreatorId', null);

        $this->assertSame('published', $creator->fresh()->status);
    }

    public function test_submission_form_shows_the_guidelines(): void
    {
        $this->actingAs(User::factory()->create())->get(route('creators.submit'))
            ->assertSee('Who we list')
            ->assertSee('clearly shows the content or creative work they make');
    }

    public function test_user_submitted_profiles_need_a_social_media_link(): void
    {
        $user = User::factory()->create(['name' => 'Ada Beats']);
        $base = fn () => Livewire::actingAs($user)->test(SubmitCreatorProfile::class)
            ->set('name', 'Ada Beats')->set('bio', 'Accra producer.')->set('country', 'Ghana')->set('category', 'Music');

        $base()->set('socialLinks', [])->call('submit')->assertHasErrors('socialLinks');
        $base()->set('socialLinks', [['platform' => 'website', 'url' => 'https://ada.example', 'handle' => '']])->call('submit')->assertHasErrors('socialLinks');
        $this->assertFalse($user->claimedCreators()->exists());

        $base()->set('socialLinks', [['platform' => 'instagram', 'url' => 'https://instagram.com/adabeats', 'handle' => '']])->call('submit')->assertHasNoErrors();
        $this->assertSame(1, $user->claimedCreators()->count());
    }

    public function test_owners_land_on_the_dashboard_after_editing_or_claiming(): void
    {
        $owner = User::factory()->create();
        $creator = $this->makeCreator(['user_id' => $owner->id, 'name' => 'Ada Beats', 'status' => 'published']);
        $creator->forceFill(['claim_token' => 'tok', 'claim_token_expires_at' => now()->addDay()])->save();
        $bio = ['bio' => 'Accra producer making Afrobeats.'];

        $this->actingAs($owner)->post(route('creators.claim.update-as-owner', $creator->id), $bio)->assertRedirect(route('dashboard'));
        $this->assertSame($bio['bio'], $creator->fresh()->bio);

        $this->post(route('creators.claim.update', 'tok'), $bio)->assertRedirect(route('dashboard'));
        $this->get(route('creators.claim.register.show', 'tok'))->assertRedirect(route('dashboard'));
        // The emailed link signs an existing owner in; it uses up the token.
        $this->get(route('creators.claim', 'tok'))->assertRedirect(route('dashboard'));
    }

    public function test_renamed_creator_page_redirects_to_its_new_address(): void
    {
        $this->get('/creators/nasser-kizito')->assertStatus(301)->assertRedirect('/creators/rowan-melody');
    }

    public function test_staff_review_and_approve_edits_to_a_live_profile(): void
    {
        $staff = $this->staff();
        $owner = User::factory()->create(['name' => 'Ada Owner']);
        $creator = $this->makeCreator(['user_id' => $owner->id, 'name' => 'Ada Beats', 'bio' => 'Old bio.', 'status' => 'published']);
        $creator->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/old', 'follower_count' => 900]);

        $this->actingAs($owner)->post(route('creators.claim.update-as-owner', $creator->id), [
            'bio' => 'New bio.',
            'social_links' => [['platform' => 'tiktok', 'url' => 'https://tiktok.com/@new']],
        ])->assertRedirect(route('dashboard'));
        $this->assertTrue($creator->fresh()->pending_claim_edit);

        // Staff edits aren't the owner's changes.
        $this->actingAs($staff);
        $creator->fresh()->update(['category' => 'Music']);

        $page = Livewire::actingAs($staff)->test(ManageCreators::class)->set('filter', 'pending_edits')
            // Approving is only offered once the changes are on screen.
            ->assertSee('Review and approve edits')->assertDontSeeHtml('approveEdits(')
            ->call('openPreview', $creator->id)->assertSee('Review edits')->assertDontSeeHtml('approveEdits(')
            ->call('openReviewModal', $creator->id)
            ->assertSet('previewingCreatorId', null)->assertSeeHtml('approveEdits(')
            ->assertSee('Old bio.')->assertSee('New bio.')
            ->assertSee('Instagram: https://instagram.com/old')->assertSee('Tiktok: https://tiktok.com/@new');
        $entries = $page->instance()->reviewActivities;
        $this->assertEqualsCanonicalizing(['bio', 'social_links'], $entries->flatMap(fn ($entry) => array_keys($entry['changes']))->all());

        // Links can be rolled back, follower counts included.
        $page->call('rollbackActivity', $entries->first(fn ($entry) => isset($entry['changes']['social_links']))['activity']->id);
        $this->assertSame([['https://instagram.com/old', 900]], $creator->socialLinks()->get()->map(fn ($link) => [$link->url, $link->follower_count])->all());

        $page->call('approveEdits', $creator->id)->assertSet('showReviewModal', false);
        $this->assertFalse($creator->fresh()->pending_claim_edit);
        $this->assertSame('published', $creator->fresh()->status);

        // The next review starts from the approval.
        $page->call('openReviewModal', $creator->id);
        $this->assertCount(0, $page->instance()->reviewActivities);
    }

    public function test_bulk_approve_covers_edits_to_live_profiles(): void
    {
        Mail::fake();
        $creator = $this->makeCreator(['name' => 'Ada Beats', 'status' => 'published', 'pending_claim_edit' => true]);

        Livewire::actingAs($this->staff())->test(ManageCreators::class)->set('filter', 'pending_edits')
            ->set('selected', [(string) $creator->id])->call('bulkApprove');

        $this->assertFalse($creator->fresh()->pending_claim_edit);
        Mail::assertNothingQueued();
    }
}
