<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Admin\CreatorDuplicates;
use App\Livewire\Admin\ManageCreators;
use App\Models\Creator;
use App\Models\User;
use App\Services\CreatorDuplicateFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreatorDuplicatesTest extends TestCase
{
    use RefreshDatabase;

    private function creator(string $name, array $attrs = []): Creator
    {
        return Creator::create([
            'name' => $name, 'status' => 'published', 'bio' => '', 'country' => 'Uganda', 'category' => 'lifestyle', ...$attrs,
        ]);
    }

    private function finder(): CreatorDuplicateFinder
    {
        $finder = app(CreatorDuplicateFinder::class);
        $finder->forget();

        return $finder;
    }

    private function staff(): User
    {
        return User::factory()->create(['is_staff' => true]);
    }

    public function test_detects_shared_profile_url_despite_formatting_differences(): void
    {
        $a = $this->creator('Sheilah Gashumba');
        $b = $this->creator('Sheilah Carol Gashumba');
        $a->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/sheilahgashumba']);
        $b->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://www.Instagram.com/sheilahgashumba/?hl=en']);

        $pairs = $this->finder()->pairs();

        $this->assertCount(1, $pairs);
        $this->assertSame([$a->id, $b->id], [$pairs[0]['a'], $pairs[0]['b']]);
        $this->assertStringContainsString('Same Instagram', $pairs[0]['reasons'][0]);
    }

    public function test_shared_company_website_is_not_a_duplicate_signal(): void
    {
        $this->creator('Olakunle Asekun')->socialLinks()->create(['platform' => 'website', 'url' => 'https://intron.io']);
        $this->creator('Tobi Olatunji')->socialLinks()->create(['platform' => 'website', 'url' => 'https://intron.io']);

        $this->assertSame([], $this->finder()->pairs());
    }

    public function test_detects_alias_and_similar_spelling(): void
    {
        $this->creator('BNXN (Buju)');
        $this->creator('Buju');
        $this->creator('Taaooma');
        $this->creator('Taoma');
        $this->creator('Funke Akindele');

        $reasons = collect($this->finder()->pairs())->flatMap(fn ($p) => $p['reasons'])->implode(' | ');

        $this->assertStringContainsString('Alias', $reasons);
        $this->assertStringContainsString('Similar spelling', $reasons);
        $this->assertCount(2, $this->finder()->pairs());
    }

    public function test_suggests_claimed_then_published_record_first(): void
    {
        $pending = $this->creator('Peller', ['status' => 'pending']);
        $claimed = $this->creator('Habeeb Hamzat Adelaja', ['user_id' => User::factory()->create()->id]);
        $pending->socialLinks()->create(['platform' => 'twitter', 'url' => 'https://twitter.com/peller']);
        $claimed->socialLinks()->create(['platform' => 'twitter', 'url' => 'https://x.com/peller']);

        $pair = $this->finder()->pairs()[0];

        $this->assertSame($claimed->id, $pair['a']);
    }

    public function test_keep_merges_the_other_record(): void
    {
        $keep = $this->creator('Sheilah Gashumba');
        $dup = $this->creator('Sheilah Carol Gashumba');
        $keep->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/sheilahgashumba']);
        $dup->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/sheilahgashumba']);
        $this->finder();

        Livewire::actingAs($this->staff())
            ->test(CreatorDuplicates::class)
            ->assertSee('Sheilah Carol Gashumba')
            ->call('keep', $keep->id, $dup->id)
            ->assertDispatched('notify')
            ->assertSee('No possible duplicates found.');

        $this->assertNull(Creator::find($dup->id));
    }

    public function test_merge_panel_defaults_to_the_record_that_has_a_photo_and_merges_with_choice(): void
    {
        $keep = $this->creator('Sheilah Gashumba', ['bio' => 'Kept bio']);
        $dup = $this->creator('Sheilah Carol Gashumba', ['bio' => 'Other bio', 'profile_image_url' => 'https://img.test/dup.jpg']);
        $keep->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/sheilahgashumba']);
        $dup->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/sheilahgashumba']);
        $this->finder();

        Livewire::actingAs($this->staff())
            ->test(CreatorDuplicates::class)
            ->call('startMerge', $keep->id, $dup->id)
            ->assertSet('photoFrom', 'other')   // kept record has no photo
            ->assertSet('bioFrom', 'keep')
            ->assertSee('and merge Sheilah Carol Gashumba')
            ->call('confirmMerge')
            ->assertSet('mergeKeepId', null);

        $keep->refresh();
        $this->assertNull(Creator::find($dup->id));
        $this->assertSame('https://img.test/dup.jpg', $keep->profile_image_url);
        $this->assertSame('Kept bio', $keep->bio);
    }

    public function test_not_duplicates_is_remembered(): void
    {
        $a = $this->creator('Dimma Umeh');
        $b = $this->creator('Ire Aderinokun');
        $a->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/dimmaumeh']);
        $b->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/dimmaumeh']);
        $this->finder();

        Livewire::actingAs($this->staff())->test(CreatorDuplicates::class)->call('notDuplicates', $b->id, $a->id);

        $this->assertSame([], $this->finder()->pairs());
        $this->assertNotNull(Creator::find($a->id));
        $this->assertNotNull(Creator::find($b->id));
    }

    public function test_remove_wrong_link_resolves_the_pair(): void
    {
        $a = $this->creator('Dimma Umeh');
        $b = $this->creator('Ire Aderinokun');
        $a->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/dimmaumeh']);
        $wrong = $b->socialLinks()->create(['platform' => 'instagram', 'url' => 'https://instagram.com/dimmaumeh']);
        $this->finder();

        Livewire::actingAs($this->staff())->test(CreatorDuplicates::class)->call('removeLink', $wrong->id);

        $this->assertNull($wrong->fresh());
        $this->assertSame([], $this->finder()->pairs());
    }

    public function test_duplicates_tab_renders_with_count(): void
    {
        $this->creator('Taaooma');
        $this->creator('Taoma');
        $this->finder();

        Livewire::actingAs($this->staff())
            ->test(ManageCreators::class)
            ->set('filter', 'duplicates')
            ->assertSee('Possible Duplicates')
            ->assertSeeLivewire(CreatorDuplicates::class);
    }
}
