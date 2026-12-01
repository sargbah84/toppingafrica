<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\CreatorCandidate;
use App\Services\Blog\CreatorDiscoveryService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Review list for names from external (SEOJama) posts that failed web
 * verification. A failed check isn't proof someone is fake, so an editor
 * decides: add as a creator (created pending + enriched, attached to every
 * post that mentioned them) or dismiss (kept so it isn't re-suggested).
 *
 * Rendered inside ManageCreators under the "Rejected Names" tab.
 */
class CreatorCandidates extends Component
{
    use WithPagination;

    public bool $showDismissed = false;

    public function updatedShowDismissed(): void
    {
        $this->resetPage('candidatesPage');
    }

    public function approve(int $id, CreatorDiscoveryService $discovery): void
    {
        $candidate = CreatorCandidate::find($id);
        if ($candidate === null) {
            return;
        }

        $creator = $discovery->createApproved($candidate->name, [
            'category' => $candidate->category,
            'country' => $candidate->country,
        ]);

        if ($creator === null) {
            $this->dispatch('notify', type: 'error', message: "Couldn't create {$candidate->name}. Check the logs.");

            return;
        }

        foreach ($candidate->posts() as $post) {
            $post->creators()->syncWithoutDetaching([$creator->id]);
        }

        $candidate->delete();

        $this->dispatch('notify', type: 'success', message: "{$creator->name} added as a pending creator. Bio and photo are being filled in.");
    }

    public function dismiss(int $id): void
    {
        CreatorCandidate::whereKey($id)->update(['status' => 'dismissed']);
        $this->dispatch('notify', type: 'info', message: 'Dismissed. This name won\'t be suggested again.');
    }

    public function restore(int $id): void
    {
        CreatorCandidate::whereKey($id)->update(['status' => 'pending']);
        $this->dispatch('notify', type: 'info', message: 'Moved back to the review list.');
    }

    public function render(): View
    {
        return view('livewire.admin.creator-candidates', [
            'candidates' => CreatorCandidate::query()
                ->where('status', $this->showDismissed ? 'dismissed' : 'pending')
                ->orderByDesc('mention_count')
                ->latest()
                ->paginate(20, pageName: 'candidatesPage'),
            'dismissedCount' => CreatorCandidate::where('status', 'dismissed')->count(),
        ]);
    }
}
