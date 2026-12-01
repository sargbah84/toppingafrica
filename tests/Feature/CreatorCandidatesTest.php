<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\EnrichCreatorJob;
use App\Livewire\Admin\CreatorCandidates;
use App\Livewire\Admin\ManageCreators;
use App\Models\Creator;
use App\Models\CreatorCandidate;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\CreatorDiscoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class CreatorCandidatesTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        return User::factory()->create(['is_staff' => true]);
    }

    private function makePost(string $slug): Post
    {
        return Post::create([
            'title' => ucfirst($slug), 'slug' => $slug, 'content' => '<p>x</p>',
            'status' => 'draft', 'author_id' => User::factory()->create()->id,
        ]);
    }

    public function test_record_accumulates_mentions_across_posts_once_each(): void
    {
        $a = $this->makePost('a');
        $b = $this->makePost('b');

        CreatorCandidate::record(['name' => 'Timi Soleye', 'known_for' => 'co-founder of Big Cabal Media'], $a->id);
        CreatorCandidate::record(['name' => 'timi  soleye'], $a->id); // same post again
        CreatorCandidate::record(['name' => 'Timi Soleye'], $b->id);

        $candidate = CreatorCandidate::sole();
        $this->assertSame('Timi Soleye', $candidate->name);
        $this->assertSame(2, $candidate->mention_count);
        $this->assertSame([$a->id, $b->id], $candidate->post_ids);
        $this->assertSame('co-founder of Big Cabal Media', $candidate->known_for);
    }

    public function test_dismissed_name_stays_dismissed_on_new_mentions(): void
    {
        $candidate = CreatorCandidate::create(['name' => 'Some Name', 'slug' => 'some-name', 'post_ids' => [1], 'status' => 'dismissed']);

        CreatorCandidate::record(['name' => 'Some Name'], $this->makePost('c')->id);

        $this->assertSame('dismissed', $candidate->fresh()->status);
    }

    public function test_approve_creates_pending_creator_attached_to_all_posts(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        $a = $this->makePost('a');
        $b = $this->makePost('b');
        $candidate = CreatorCandidate::create([
            'name' => 'Timi Soleye', 'slug' => 'timi-soleye', 'category' => 'business',
            'country' => 'Nigeria', 'post_ids' => [$a->id, $b->id], 'mention_count' => 2,
        ]);

        Livewire::actingAs($this->staff())
            ->test(CreatorCandidates::class)
            ->call('approve', $candidate->id)
            ->assertDispatched('notify');

        $creator = Creator::where('slug', 'timi-soleye')->sole();
        $this->assertSame('pending', $creator->status);
        $this->assertSame('Nigeria', $creator->country);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $creator->posts()->pluck('posts.id')->all());
        $this->assertNull($candidate->fresh());
        Bus::assertDispatched(EnrichCreatorJob::class, fn ($job) => $job->creatorId === $creator->id);
    }

    public function test_approve_reuses_existing_creator(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        $existing = Creator::create(['name' => 'Timi Soleye', 'status' => 'published', 'bio' => 'Bio', 'country' => 'Nigeria', 'category' => 'business']);
        $post = $this->makePost('a');
        $candidate = CreatorCandidate::create(['name' => 'Timi Soleye', 'slug' => 'timi-soleye', 'post_ids' => [$post->id]]);

        Livewire::actingAs($this->staff())->test(CreatorCandidates::class)->call('approve', $candidate->id);

        $this->assertSame(1, Creator::where('slug', 'timi-soleye')->count());
        $this->assertSame([$existing->id], $post->creators()->pluck('creators.id')->all());
        Bus::assertNotDispatched(EnrichCreatorJob::class);
    }

    public function test_dismiss_and_restore(): void
    {
        $candidate = CreatorCandidate::create(['name' => 'Some Name', 'slug' => 'some-name', 'post_ids' => []]);

        $component = Livewire::actingAs($this->staff())->test(CreatorCandidates::class)
            ->assertSee('Some Name')
            ->call('dismiss', $candidate->id)
            ->assertDontSee('Some Name');
        $this->assertSame('dismissed', $candidate->fresh()->status);

        $component->set('showDismissed', true)->assertSee('Some Name')->call('restore', $candidate->id);
        $this->assertSame('pending', $candidate->fresh()->status);
    }

    public function test_rejected_tab_renders_review_list_with_count(): void
    {
        CreatorCandidate::create(['name' => 'Some Name', 'slug' => 'some-name', 'post_ids' => []]);

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->set('filter', 'rejected')
            ->assertSee('Rejected Names')
            ->assertSeeLivewire(CreatorCandidates::class);
    }

    public function test_deleted_creator_is_never_rediscovered(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        $creator = Creator::create(['name' => 'Jack Ma', 'status' => 'pending', 'bio' => '', 'country' => 'China', 'category' => 'business']);

        Livewire::actingAs($this->staff())->test(ManageCreators::class)->call('delete', $creator->id);

        $this->assertSame('dismissed', CreatorCandidate::where('slug', 'jack-ma')->sole()->status);

        $ids = app(CreatorDiscoveryService::class)
            ->discover([['name' => 'Jack Ma']], '<p>Jack Ma said...</p>');

        $this->assertSame([], $ids);
        $this->assertFalse(Creator::where('slug', 'jack-ma')->exists());
    }

    public function test_restoring_a_dismissed_name_allows_it_again(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        CreatorCandidate::dismissName('Maraji');
        $this->assertTrue(CreatorCandidate::isDismissed('Maraji'));

        CreatorCandidate::where('slug', 'maraji')->update(['status' => 'pending']);

        $this->assertFalse(CreatorCandidate::isDismissed('Maraji'));
    }
}
