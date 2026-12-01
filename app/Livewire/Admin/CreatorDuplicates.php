<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Creator;
use App\Models\CreatorSocialLink;
use App\Services\CreatorDuplicateFinder;
use App\Services\CreatorMerger;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Possible Duplicates tab: pairs of creator records that are probably the
 * same person, side by side. An editor keeps one (the other is merged into
 * it), marks the pair "Not duplicates" (never suggested again), or removes a
 * social link that was attached to the wrong person.
 *
 * Rendered inside ManageCreators under the "Possible Duplicates" tab.
 */
class CreatorDuplicates extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    // Merge options panel: open for one pair at a time.
    public ?int $mergeKeepId = null;

    public ?int $mergeOtherId = null;

    public string $photoFrom = 'keep'; // keep | other

    public string $bioFrom = 'keep';   // keep | other

    public function startMerge(int $keepId, int $otherId): void
    {
        $keep = Creator::find($keepId);
        $other = Creator::find($otherId);
        if ($keep === null || $other === null) {
            return;
        }

        $this->mergeKeepId = $keepId;
        $this->mergeOtherId = $otherId;
        // Default to whichever record actually has a photo / bio.
        $this->photoFrom = ! self::hasPhoto($keep) && self::hasPhoto($other) ? 'other' : 'keep';
        $this->bioFrom = blank($keep->bio) && filled($other->bio) ? 'other' : 'keep';
    }

    public function cancelMerge(): void
    {
        $this->reset(['mergeKeepId', 'mergeOtherId', 'photoFrom', 'bioFrom']);
    }

    public function confirmMerge(CreatorMerger $merger, CreatorDuplicateFinder $finder): void
    {
        if ($this->mergeKeepId === null || $this->mergeOtherId === null) {
            return;
        }

        $this->keep($this->mergeKeepId, $this->mergeOtherId, $merger, $finder, $this->photoFrom === 'other', $this->bioFrom === 'other');
        $this->cancelMerge();
    }

    public static function hasPhoto(Creator $creator): bool
    {
        return $creator->hasMedia('profile_image') || filled($creator->profile_image_url);
    }

    public function keep(int $keepId, int $mergeId, CreatorMerger $merger, CreatorDuplicateFinder $finder, bool $photoFromOther = false, bool $bioFromOther = false): void
    {
        $keep = Creator::find($keepId);
        $merge = Creator::find($mergeId);

        if ($keep === null || $merge === null) {
            $finder->forget();
            $this->dispatch('notify', type: 'warning', message: 'One of these records no longer exists. The list has been refreshed.');

            return;
        }

        try {
            $merger->merge($merge, $keep, $photoFromOther, $bioFromOther);
        } catch (\InvalidArgumentException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());

            return;
        }

        $finder->forget();
        $this->dispatch('notify', type: 'success', message: "Merged \"{$merge->name}\" into \"{$keep->name}\".");
    }

    public function notDuplicates(int $a, int $b, CreatorDuplicateFinder $finder): void
    {
        DB::table('creator_duplicate_dismissals')->insertOrIgnore([
            'creator_a_id' => min($a, $b),
            'creator_b_id' => max($a, $b),
            'dismissed_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $finder->forget();
        $this->dispatch('notify', type: 'info', message: 'Marked as different people. This pair won\'t be suggested again.');
    }

    public function removeLink(int $linkId, CreatorDuplicateFinder $finder): void
    {
        $link = CreatorSocialLink::with('creator:id,name')->find($linkId);
        if ($link === null) {
            return;
        }

        $link->delete();
        $finder->forget();
        $this->dispatch('notify', type: 'success', message: "Removed the {$link->platform} link from {$link->creator?->name}.");
    }

    public function render(CreatorDuplicateFinder $finder): View
    {
        $all = $finder->pairs();
        $page = max(1, (int) $this->getPage('duplicatesPage'));
        $slice = array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $ids = collect($slice)->flatMap(fn ($p) => [$p['a'], $p['b']])->unique()->all();
        $creators = Creator::query()
            ->whereIn('id', $ids)
            ->with('socialLinks')
            ->withCount(['posts', 'followers', 'views'])
            ->get()
            ->keyBy('id');

        $pairs = collect($slice)
            ->filter(fn ($p) => $creators->has($p['a']) && $creators->has($p['b']))
            ->map(fn ($p) => [...$p, 'left' => $creators[$p['a']], 'right' => $creators[$p['b']]])
            ->values();

        return view('livewire.admin.creator-duplicates', [
            'pairs' => new LengthAwarePaginator($pairs, count($all), self::PER_PAGE, $page, ['pageName' => 'duplicatesPage']),
        ]);
    }
}
