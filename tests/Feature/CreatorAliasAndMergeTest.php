<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\EnrichCreatorJob;
use App\Models\Creator;
use App\Models\Post;
use App\Models\User;
use App\Services\Blog\CreatorDiscoveryService;
use App\Services\CreatorMerger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class CreatorAliasAndMergeTest extends TestCase
{
    use RefreshDatabase;

    private function creator(string $name, array $attrs = []): Creator
    {
        return Creator::create([
            'name' => $name, 'status' => 'published', 'bio' => '', 'country' => 'Nigeria', 'category' => 'comedy', ...$attrs,
        ]);
    }

    private function makePost(string $slug): Post
    {
        return Post::create([
            'title' => $slug, 'slug' => $slug, 'content' => '<p>x</p>', 'status' => 'draft',
            'author_id' => User::factory()->create()->id,
        ]);
    }

    public function test_primary_name_drops_alias_and_title(): void
    {
        $this->assertSame('Sabinus', CreatorDiscoveryService::primaryName('Sabinus (Mr Funny)'));
        $this->assertSame('Aproko Doctor', CreatorDiscoveryService::primaryName('Aproko Doctor (Dr Chinonso Egemba)'));
        $this->assertSame('Aisha Conteh', CreatorDiscoveryService::primaryName('Dr. Aisha Conteh'));
    }

    public function test_find_existing_matches_aliases_in_both_directions(): void
    {
        $service = app(CreatorDiscoveryService::class);
        $sabinus = $this->creator('Sabinus');
        $egemba = $this->creator('Chinonso Egemba');
        $bnxn = $this->creator('BNXN (Buju)');

        $this->assertTrue($sabinus->is($service->findExisting('Sabinus (Mr Funny)')));
        $this->assertTrue($egemba->is($service->findExisting('Aproko Doctor (Dr Chinonso Egemba)')));
        $this->assertTrue($bnxn->is($service->findExisting('BNXN')));
        $this->assertTrue($bnxn->is($service->findExisting('Buju')));
        $this->assertNull($service->findExisting('Funke Akindele'));
    }

    public function test_discover_reuses_existing_creator_for_bracketed_mention(): void
    {
        Bus::fake([EnrichCreatorJob::class]);
        $sabinus = $this->creator('Sabinus');

        $ids = app(CreatorDiscoveryService::class)->discover([['name' => 'Sabinus (Mr Funny)']], '<p>Sabinus</p>');

        $this->assertSame([$sabinus->id], $ids);
        $this->assertSame(1, Creator::count());
    }

    public function test_discover_stores_new_creator_without_alias(): void
    {
        Bus::fake([EnrichCreatorJob::class]);

        app(CreatorDiscoveryService::class)->discover([['name' => 'Loot Love (Thando Thabethe)']], '<p>Loot Love</p>');

        $this->assertSame('Loot Love', Creator::sole()->name);
        $this->assertSame('loot-love', Creator::sole()->slug);
    }

    public function test_merge_moves_posts_links_followers_and_fills_blanks(): void
    {
        $keep = $this->creator('Sabinus', ['bio' => '']);
        $keep->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/keep']);
        $dup = $this->creator('Sabinus (Mr Funny)', ['status' => 'pending', 'bio' => 'Comedian from Port Harcourt.']);
        $dup->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/dup']);
        $dup->socialLinks()->create(['platform' => 'tiktok', 'url' => 'https://tiktok.com/@dup']);

        $shared = $this->makePost('shared');
        $only = $this->makePost('only-dup');
        $keep->posts()->attach($shared->id);
        $dup->posts()->attach([$shared->id, $only->id]);
        $fan = User::factory()->create();
        $dup->followers()->attach($fan->id);

        $summary = app(CreatorMerger::class)->merge($dup, $keep);

        $this->assertSame(1, $summary['posts']);
        $this->assertNull(Creator::find($dup->id));
        $keep->refresh();
        $this->assertEqualsCanonicalizing([$shared->id, $only->id], $keep->posts()->pluck('posts.id')->all());
        $this->assertSame([$fan->id], $keep->followers()->pluck('users.id')->all());
        // Kept record's instagram wins; the new platform moves over.
        $this->assertEqualsCanonicalizing(
            ['https://instagram.com/keep', 'https://tiktok.com/@dup'],
            $keep->socialLinks()->pluck('url')->all(),
        );
        $this->assertSame('Comedian from Port Harcourt.', $keep->bio);
    }

    public function test_old_addresses_lead_to_the_kept_creator_after_merges_and_renames(): void
    {
        $first = $this->creator('First Name', ['status' => 'published']);
        $second = $this->creator('Second Name', ['status' => 'published']);
        $kept = $this->creator('Kept Name', ['status' => 'published']);

        app(CreatorMerger::class)->merge($first, $second);
        app(CreatorMerger::class)->merge($second->refresh(), $kept);
        $kept->refresh()->update(['slug' => 'new-name']);

        foreach (['first-name', 'second-name', 'kept-name'] as $old) {
            $this->get("/creators/{$old}")->assertStatus(301)->assertRedirect(route('creators.show', 'new-name'));
        }
        $this->get('/creators/new-name')->assertOk();
        $this->get('/creators/never-existed')->assertNotFound();

        // Not to a page visitors can't open.
        $kept->update(['status' => 'pending']);
        $this->get('/creators/first-name')->assertNotFound();
    }

    public function test_merge_moves_views(): void
    {
        $keep = $this->creator('Sheilah Gashumba');
        $dup = $this->creator('Sheilah Carol Gashumba');
        foreach ([$keep, $keep, $dup, $dup, $dup] as $i => $c) {
            \DB::table('views')->insert([
                'viewable_type' => Creator::class, 'viewable_id' => $c->id,
                'ip_hash' => "h{$i}", 'viewed_at' => now(),
            ]);
        }

        app(CreatorMerger::class)->merge($dup, $keep);

        $this->assertSame(5, $keep->views()->count());
    }

    public function test_merge_can_take_photo_and_bio_from_the_duplicate(): void
    {
        $keep = $this->creator('Sheilah Gashumba', ['bio' => 'Kept bio', 'profile_image_url' => 'https://img.test/keep.jpg']);
        $dup = $this->creator('Sheilah Carol Gashumba', ['bio' => 'Better bio', 'profile_image_url' => 'https://img.test/dup.jpg']);

        app(CreatorMerger::class)->merge($dup, $keep, photoFromDuplicate: true, bioFromDuplicate: true);

        $keep->refresh();
        $this->assertSame('https://img.test/dup.jpg', $keep->profile_image_url);
        $this->assertSame('Better bio', $keep->bio);
    }

    public function test_merge_keeps_own_photo_and_bio_by_default(): void
    {
        $keep = $this->creator('Sheilah Gashumba', ['bio' => 'Kept bio', 'profile_image_url' => 'https://img.test/keep.jpg']);
        $dup = $this->creator('Sheilah Carol Gashumba', ['bio' => 'Other bio', 'profile_image_url' => 'https://img.test/dup.jpg']);

        app(CreatorMerger::class)->merge($dup, $keep);

        $keep->refresh();
        $this->assertSame('https://img.test/keep.jpg', $keep->profile_image_url);
        $this->assertSame('Kept bio', $keep->bio);
    }

    public function test_merge_refuses_two_differently_claimed_creators(): void
    {
        $a = $this->creator('A Person', ['user_id' => User::factory()->create()->id]);
        $b = $this->creator('A Person Two', ['user_id' => User::factory()->create()->id]);

        $this->expectException(\InvalidArgumentException::class);
        app(CreatorMerger::class)->merge($a, $b);
    }

    public function test_merge_command_is_dry_run_without_apply(): void
    {
        $keep = $this->creator('Sabinus');
        $dup = $this->creator('Sabinus (Mr Funny)', ['status' => 'pending']);

        $this->artisan('creators:merge', ['duplicate' => $dup->id, 'keep' => $keep->id])->assertSuccessful();
        $this->assertNotNull(Creator::find($dup->id));

        $this->artisan('creators:merge', ['duplicate' => $dup->id, 'keep' => $keep->id, '--apply' => true])->assertSuccessful();
        $this->assertNull(Creator::find($dup->id));
    }
}
