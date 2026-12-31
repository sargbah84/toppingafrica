<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Jobs\DiscoverCreatorsJob;
use App\Jobs\RepullCreatorJob;
use App\Livewire\Concerns\RunsAiReview;
use App\Mail\CreatorClaimInvite;
use App\Mail\CreatorProfileLive;
use App\Mail\CreatorProfileReviewMail;
use App\Models\Creator;
use App\Models\CreatorCandidate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Arr;
use App\Models\User;
use App\Services\Blog\SubmissionReviewService;
use App\Services\ClaudeBioService;
use App\Services\CreatorAvatarService;
use App\Services\CreatorDuplicateFinder;
use App\Services\CreatorSocialLinkBuilder;
use App\Services\PerplexityService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('components.layouts.admin')]
class ManageCreators extends Component
{
    use RunsAiReview;
    use WithPagination;

    /** Activity log entry that marks a creator's edits as approved. */
    private const EDITS_APPROVED = 'Creator edits approved';

    /** Logged fields that aren't part of an owner's edit. */
    private const HIDDEN_EDIT_FIELDS = ['user_id', 'status', 'profile_image_url'];

    #[Url]
    public string $search = '';

    #[Url]
    public string $filter = 'all';

    #[Url]
    public string $countryFilter = '';

    #[Url]
    public string $followerFilter = '';

    #[Url]
    public int $perPage = 20;

    // Edit modal state
    public bool $showEditModal = false;

    public ?int $editingCreatorId = null;

    public string $editName = '';

    public string $editBio = '';

    public string $editCountry = '';

    public string $editCategory = '';

    public string $editContactEmail = '';

    // Base64 data URL of the chosen photo (Livewire temp uploads are unreliable on Windows/Laragon)
    public ?string $editPhotoData = null;

    public ?string $editPhotoName = null;

    public string $editBadge = ''; // '', 'rising', 'trending', 'featured'

    public array $editSocialLinks = [];

    // Google Images (Serper) picker state — inline within the edit modal so
    // staff can grab a fresh avatar without leaving the form.
    public bool $showAvatarPicker = false;

    public string $avatarSearchQuery = '';

    public array $avatarCandidates = [];

    public bool $avatarSearching = false;

    public string $avatarPickerError = '';

    // Read-only display of AI-estimated follower data (not editable in the modal,
    // but refreshed when the admin clicks "Re-pull AI Data" inside the modal).
    public ?int $editFollowerCount = null;

    public ?string $editFollowerPlatform = null;

    // Preview modal state — read-only look at a profile, incl. pending ones
    public ?int $previewingCreatorId = null;

    // Request changes / reject modal for a user-submitted profile
    public ?int $decidingCreatorId = null;

    public string $profileNote = '';

    // Review modal state — for the Pending Edits tab
    public bool $showReviewModal = false;

    public ?int $reviewingCreatorId = null;

    public ?string $reviewingCreatorName = null;

    // Generate modal state
    public bool $showGenerateModal = false;

    public array $generateNiches = [];

    public array $generateCountries = [];

    public bool $useQueue = true;

    // Synchronous run state
    public bool $generating = false;

    public string $generateStatus = '';

    public int $generatedCount = 0;

    public int $skippedCount = 0;

    public int $generateProgress = 0;

    public int $generateTotal = 0;

    // Queued run state
    public ?string $generateBatchId = null;

    public int $generateBatchTotal = 0;

    public int $generateBatchPending = 0;

    public int $generateBatchFailed = 0;

    public bool $generateBatchFinished = false;

    public int $generateCreatorsBefore = 0;

    // Add Creator (by search) modal state
    public bool $showAddModal = false;

    public string $addSearchQuery = '';

    public array $addCandidates = [];

    public array $addSelected = [];

    public string $addStatus = '';

    public int $addSavedCount = 0;

    public int $addSkippedCount = 0;

    public bool $addSearched = false;

    // Manual entry fallback (shown when AI can't find the creator)
    public bool $showManualForm = false;

    public string $manualName = '';

    public string $manualCountry = '';

    public string $manualCategory = '';

    public string $manualContactEmail = '';

    public string $manualBio = '';

    public array $manualSocialLinks = [];

    // Bulk actions
    public array $selected = [];

    public bool $selectAll = false;

    protected array $categories = [
        'Comedy', 'Fashion', 'Food', 'Music', 'Lifestyle',
        'Travel', 'Tech', 'Beauty', 'Sports', 'Education',
        'Finance', 'Health', 'Art', 'Gaming', 'Photography',
    ];

    protected array $africanCountries = [
        'Nigeria', 'Ghana', 'Kenya', 'South Africa', 'Tanzania',
        'Ethiopia', 'Egypt', 'Morocco', 'Senegal', 'Cameroon',
        'Ivory Coast', 'Uganda', 'Rwanda', 'Zimbabwe', 'Mozambique',
        'Angola', 'DR Congo', 'Algeria', 'Tunisia', 'Liberia',
    ];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedCountryFilter(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        $this->selected = $value
            ? $this->getCreators()->pluck('id')->map(fn ($id) => (string) $id)->toArray()
            : [];
    }

    // ── Add Creator (search by name/handle) ──────────────────

    public function openAddModal(): void
    {
        $this->showAddModal = true;
        $this->addSearchQuery = '';
        $this->addCandidates = [];
        $this->addSelected = [];
        $this->addStatus = '';
        $this->addSavedCount = 0;
        $this->addSkippedCount = 0;
        $this->addSearched = false;
        $this->resetManualForm();
    }

    public function closeAddModal(): void
    {
        $this->showAddModal = false;
        $this->addCandidates = [];
        $this->addSelected = [];
        $this->addStatus = '';
        $this->addSearched = false;
        $this->resetManualForm();
    }

    private function resetManualForm(): void
    {
        $this->showManualForm = false;
        $this->manualName = '';
        $this->manualCountry = '';
        $this->manualCategory = '';
        $this->manualContactEmail = '';
        $this->manualBio = '';
        $this->manualSocialLinks = [];
        $this->resetErrorBag([
            'manualName', 'manualCountry', 'manualCategory',
            'manualContactEmail', 'manualBio',
        ]);
    }

    public function openManualForm(): void
    {
        $this->showManualForm = true;
        // Pre-fill name from the search query if the admin already typed something
        if ($this->manualName === '' && $this->addSearchQuery !== '') {
            $this->manualName = ltrim($this->addSearchQuery, '@');
        }
    }

    public function cancelManualForm(): void
    {
        $this->resetManualForm();
    }

    public function addManualSocialLink(): void
    {
        $this->manualSocialLinks[] = [
            'platform' => 'instagram',
            'url' => '',
            'handle' => '',
            'follower_count' => null,
        ];
    }

    public function removeManualSocialLink(int $index): void
    {
        unset($this->manualSocialLinks[$index]);
        $this->manualSocialLinks = array_values($this->manualSocialLinks);
    }

    public function saveManualCreator(CreatorAvatarService $avatar): void
    {
        $this->validate([
            'manualName' => 'required|string|max:255',
            'manualCountry' => 'required|string|max:100',
            'manualCategory' => 'required|string|in:'.implode(',', $this->categories),
            'manualContactEmail' => 'nullable|email|max:255',
            'manualBio' => 'required|string|min:10',
            'manualSocialLinks.*.platform' => 'required|in:instagram,tiktok,youtube,twitter,facebook,website',
            'manualSocialLinks.*.url' => 'required|url|max:500',
            'manualSocialLinks.*.handle' => 'nullable|string|max:100',
            'manualSocialLinks.*.follower_count' => 'nullable|integer|min:0',
        ], [
            'manualName.required' => 'Name is required.',
            'manualCountry.required' => 'Country is required.',
            'manualCategory.required' => 'Category is required.',
            'manualCategory.in' => 'Pick a category from the list.',
            'manualBio.required' => 'Bio is required.',
            'manualBio.min' => 'Bio must be at least 10 characters.',
            'manualSocialLinks.*.url.required' => 'Enter a URL for each social link, or remove the row.',
            'manualSocialLinks.*.url.url' => 'Enter a valid URL (including https://).',
        ]);

        $name = trim($this->manualName);
        $slug = Str::slug($name);

        if (Creator::where('name', $name)->orWhere('slug', $slug)->exists()) {
            $this->addStatus = "A creator named \"{$name}\" already exists.";

            return;
        }

        $country = trim($this->manualCountry);

        $creator = Creator::create([
            'name' => $name,
            'bio' => trim($this->manualBio),
            'country' => $country,
            'category' => $this->manualCategory,
            'contact_email' => DiscoverCreatorsJob::normalizeContactEmail($this->manualContactEmail ?: null),
            'status' => 'pending',
        ]);

        $imageMeta = $avatar->fetchAndAttach($creator, $country);
        if ($imageMeta !== null) {
            $creator->update([
                'profile_image_attribution' => $imageMeta['attribution'],
                'profile_image_license' => $imageMeta['license'],
            ]);
        }

        foreach ($this->manualSocialLinks as $linkData) {
            if (empty($linkData['url'])) {
                continue;
            }

            $followerCount = isset($linkData['follower_count']) && $linkData['follower_count'] !== ''
                ? (int) $linkData['follower_count']
                : null;

            $creator->socialLinks()->create([
                'platform' => $linkData['platform'],
                'url' => trim($linkData['url']),
                'handle' => ! empty($linkData['handle']) ? ltrim(trim($linkData['handle']), '@') : null,
                'follower_count' => $followerCount,
            ]);
        }

        session()->flash('success', "{$creator->name} added manually.");
        $this->closeAddModal();
    }

    public function searchForCreator(PerplexityService $perplexity): void
    {
        $this->validate([
            'addSearchQuery' => 'required|string|min:2|max:120',
        ], [
            'addSearchQuery.required' => 'Enter a creator name or handle to search.',
            'addSearchQuery.min' => 'Enter at least 2 characters.',
        ]);

        $this->addCandidates = [];
        $this->addSelected = [];
        $this->addStatus = '';
        $this->addSearched = true;

        $results = $perplexity->searchCreatorByName($this->addSearchQuery, 5);

        $candidates = [];
        foreach ($results as $r) {
            $name = $r['name'] ?? null;
            if (! $name) {
                continue;
            }

            $slug = Str::slug($name);
            $exists = Creator::where('name', $name)->orWhere('slug', $slug)->exists();

            $candidates[] = [
                'name' => $name,
                'country' => $r['country'] ?? null,
                'category' => $r['category'] ?? null,
                'bio_summary' => $r['bio_summary'] ?? null,
                'contact_email' => $r['contact_email'] ?? null,
                'follower_count' => DiscoverCreatorsJob::normalizeFollowerCount($r['estimated_follower_count'] ?? null),
                'follower_platform' => DiscoverCreatorsJob::normalizeFollowerPlatform($r['follower_platform'] ?? null),
                'instagram_handle' => $r['instagram_handle'] ?? null,
                'tiktok_handle' => $r['tiktok_handle'] ?? null,
                'youtube_channel_url' => $r['youtube_channel_url'] ?? null,
                'twitter_handle' => $r['twitter_handle'] ?? null,
                'facebook_url' => $r['facebook_url'] ?? null,
                'website_url' => $r['website_url'] ?? null,
                'already_exists' => $exists,
                'raw' => $r,
            ];
        }

        $this->addCandidates = $candidates;

        if (empty($candidates)) {
            $this->addStatus = 'No matches found. Try a different spelling or a social handle.';
        }
    }

    public function saveSelectedCandidates(
        ClaudeBioService $claude,
        CreatorAvatarService $avatar,
        CreatorSocialLinkBuilder $linkBuilder,
    ): void {
        if (empty($this->addSelected)) {
            $this->addStatus = 'Select at least one profile to save.';

            return;
        }

        $saved = 0;
        $skipped = 0;

        foreach ($this->addSelected as $index) {
            $i = (int) $index;
            if (! isset($this->addCandidates[$i])) {
                continue;
            }

            $candidate = $this->addCandidates[$i];
            $name = $candidate['name'];
            $slug = Str::slug($name);

            if (Creator::where('name', $name)->orWhere('slug', $slug)->exists()) {
                $skipped++;

                continue;
            }

            $raw = $candidate['raw'];
            $bio = $claude->generateBio($raw);
            $country = $candidate['country'] ?? ($raw['country'] ?? '');

            $creator = Creator::create([
                'name' => $name,
                'bio' => $bio,
                'country' => $country,
                'category' => $candidate['category'] ?? ($raw['category'] ?? ''),
                'contact_email' => DiscoverCreatorsJob::normalizeContactEmail($raw['contact_email'] ?? null),
                'status' => 'pending',
                'follower_count' => $candidate['follower_count'],
                'follower_platform' => $candidate['follower_platform'],
            ]);

            $imageMeta = $avatar->fetchAndAttach($creator, $country);
            if ($imageMeta !== null) {
                $creator->update([
                    'profile_image_attribution' => $imageMeta['attribution'],
                    'profile_image_license' => $imageMeta['license'],
                ]);
            }

            $linkBuilder->build($creator, $raw);
            $saved++;
        }

        $this->addSavedCount = $saved;
        $this->addSkippedCount = $skipped;

        $parts = [];
        if ($saved > 0) {
            $parts[] = "{$saved} creator(s) added to the pending queue.";
        }
        if ($skipped > 0) {
            $parts[] = "{$skipped} skipped (already exist).";
        }
        $this->addStatus = implode(' ', $parts) ?: 'Nothing saved.';

        if ($saved > 0) {
            session()->flash('success', "{$saved} creator(s) added.");
            $this->closeAddModal();
        }
    }

    // ── Generate ─────────────────────────────────────────────

    public function openGenerateModal(): void
    {
        $this->showGenerateModal = true;
        $this->generateNiches = [];
        $this->generateCountries = [];
        $this->resetGenerateState();
    }

    public function toggleAllNiches(): void
    {
        $this->generateNiches = count($this->generateNiches) === count($this->categories)
            ? []
            : $this->categories;
    }

    public function toggleAllCountries(): void
    {
        $this->generateCountries = count($this->generateCountries) === count($this->africanCountries)
            ? []
            : $this->africanCountries;
    }

    public function generate(
        PerplexityService $perplexity,
        ClaudeBioService $claude,
        CreatorAvatarService $avatar,
        CreatorSocialLinkBuilder $linkBuilder,
    ): void {
        $this->validate([
            'generateNiches' => 'required|array|min:1',
            'generateCountries' => 'required|array|min:1',
        ], [
            'generateNiches.required' => 'Select at least one niche.',
            'generateNiches.min' => 'Select at least one niche.',
            'generateCountries.required' => 'Select at least one country.',
            'generateCountries.min' => 'Select at least one country.',
        ]);

        if ($this->useQueue) {
            $this->dispatchBatch();

            return;
        }

        $this->runSynchronously($perplexity, $claude, $avatar, $linkBuilder);
    }

    private function dispatchBatch(): void
    {
        $this->generateCreatorsBefore = Creator::count();

        $jobs = [];
        foreach ($this->generateCountries as $country) {
            foreach ($this->generateNiches as $niche) {
                $jobs[] = new DiscoverCreatorsJob($niche, $country);
            }
        }

        $batch = Bus::batch($jobs)
            ->name('Discover creators: '.count($this->generateNiches).' niche(s) x '.count($this->generateCountries).' country/countries')
            ->allowFailures()
            ->dispatch();

        $this->generateBatchId = $batch->id;
        $this->generateBatchTotal = $batch->totalJobs;
        $this->generateBatchPending = $batch->pendingJobs;
        $this->generateBatchFailed = 0;
        $this->generateBatchFinished = false;
    }

    private function runSynchronously(
        PerplexityService $perplexity,
        ClaudeBioService $claude,
        CreatorAvatarService $avatar,
        CreatorSocialLinkBuilder $linkBuilder,
    ): void {
        $this->generating = true;
        $this->generatedCount = 0;
        $this->skippedCount = 0;
        $this->generateProgress = 0;

        $combinations = [];
        foreach ($this->generateCountries as $country) {
            foreach ($this->generateNiches as $niche) {
                $combinations[] = ['country' => $country, 'niche' => $niche];
            }
        }

        $this->generateTotal = count($combinations);

        foreach ($combinations as $combo) {
            $this->generateProgress++;
            $this->generateStatus = "Discovering {$combo['niche']} creators in {$combo['country']}... ({$this->generateProgress}/{$this->generateTotal})";

            $creators = $perplexity->discoverCreators($combo['niche'], $combo['country']);

            if (empty($creators)) {
                continue;
            }

            foreach ($creators as $creatorData) {
                $name = $creatorData['name'] ?? null;

                if (! $name) {
                    continue;
                }

                $slug = Str::slug($name);

                if (Creator::where('name', $name)->orWhere('slug', $slug)->exists()) {
                    $this->skippedCount++;

                    continue;
                }

                $bio = $claude->generateBio($creatorData);
                $country = $creatorData['country'] ?? $combo['country'];

                $creator = Creator::create([
                    'name' => $name,
                    'bio' => $bio,
                    'country' => $country,
                    'category' => $creatorData['category'] ?? $combo['niche'],
                    'contact_email' => DiscoverCreatorsJob::normalizeContactEmail($creatorData['contact_email'] ?? null),
                    'status' => 'pending',
                    'follower_count' => DiscoverCreatorsJob::normalizeFollowerCount($creatorData['estimated_follower_count'] ?? null),
                    'follower_platform' => DiscoverCreatorsJob::normalizeFollowerPlatform($creatorData['follower_platform'] ?? null),
                ]);

                $imageMeta = $avatar->fetchAndAttach($creator, $country);
                if ($imageMeta !== null) {
                    $creator->update([
                        'profile_image_attribution' => $imageMeta['attribution'],
                        'profile_image_license' => $imageMeta['license'],
                    ]);
                }

                $linkBuilder->build($creator, $creatorData);
                $this->generatedCount++;
            }
        }

        $status = "{$this->generatedCount} creators added to the pending queue.";

        if ($this->skippedCount > 0) {
            $status .= " {$this->skippedCount} skipped (already exist).";
        }

        $this->generateStatus = $status;
        $this->generating = false;
    }

    public function refreshBatchStatus(): void
    {
        if (! $this->generateBatchId) {
            return;
        }

        $batch = Bus::findBatch($this->generateBatchId);

        if (! $batch) {
            return;
        }

        $this->generateBatchTotal = $batch->totalJobs;
        $this->generateBatchPending = $batch->pendingJobs;
        $this->generateBatchFailed = $batch->failedJobs;
        $this->generateBatchFinished = $batch->finished();
    }

    public function clearBatch(): void
    {
        $this->resetGenerateState();
    }

    private function resetGenerateState(): void
    {
        $this->generateBatchId = null;
        $this->generateBatchTotal = 0;
        $this->generateBatchPending = 0;
        $this->generateBatchFailed = 0;
        $this->generateBatchFinished = false;
        $this->generateCreatorsBefore = 0;
        $this->generating = false;
        $this->generateStatus = '';
        $this->generatedCount = 0;
        $this->skippedCount = 0;
        $this->generateProgress = 0;
        $this->generateTotal = 0;
    }

    public function getBatchProcessedProperty(): int
    {
        return max(0, $this->generateBatchTotal - $this->generateBatchPending);
    }

    public function getBatchProgressPercentProperty(): int
    {
        if ($this->generateBatchTotal === 0) {
            return 0;
        }

        return (int) round(($this->batchProcessed / $this->generateBatchTotal) * 100);
    }

    public function getCreatorsAddedProperty(): int
    {
        if (! $this->generateBatchId) {
            return 0;
        }

        return max(0, Creator::count() - $this->generateCreatorsBefore);
    }

    // ── CRUD ─────────────────────────────────────────────────

    public function approve(int $id): void
    {
        $creator = Creator::findOrFail($id);

        // A double-click or stale tab must not email the creator twice.
        if (! in_array($creator->status, ['pending', 'changes_requested'], true)) {
            return;
        }

        $this->publishCreator($creator);

        session()->flash('success', "{$creator->name} has been published.");
    }

    /**
     * Reverse an approval — hide the profile from the public site by moving
     * it back to pending. Any outstanding claim invite is revoked, and if the
     * owner only held the 'creator' role because of this profile, they are
     * demoted back to 'regular' (single-role rule: syncRoles, never assign).
     */
    /** Opens the request-changes / reject dialog for a user-submitted profile. */
    public function openProfileDecision(int $id): void
    {
        $creator = $this->decidableProfile($id);

        $this->decidingCreatorId = $creator->id;
        $this->profileNote = (string) $creator->review_note;
        $this->loadAiReview($creator);
        $this->previewingCreatorId = null;
        $this->resetValidation('profileNote');
    }

    public function closeProfileDecision(): void
    {
        $this->decidingCreatorId = null;
        $this->profileNote = '';
        $this->aiReview = [];
    }

    /** Checks the profile in the dialog against config('creator-profiles.policy') (see RunsAiReview). */
    protected function performAiReview(SubmissionReviewService $reviewer): array
    {
        $creator = $this->decidableProfile((int) $this->decidingCreatorId)->load(['socialLinks', 'media']);

        return [$creator, $reviewer->reviewCreatorProfile($creator)];
    }

    protected function aiReviewNoteField(): string
    {
        return 'profileNote';
    }

    public function approveFromDecision(): void
    {
        $id = (int) $this->decidingCreatorId;
        $this->closeProfileDecision();
        $this->approve($id);
    }

    /** Sends the profile back to its owner with a note; saving their edits resubmits it. */
    public function requestProfileChanges(): void
    {
        $this->validate(
            ['profileNote' => ['required', 'string', 'max:2000']],
            ['profileNote.required' => 'Write a note telling the creator what to change.'],
        );

        $creator = $this->decidableProfile((int) $this->decidingCreatorId);

        $creator->forceFill([
            'status' => 'changes_requested',
            'review_note' => $this->profileNote,
            'reviewed_at' => now(),
        ])->save();

        activity()->performedOn($creator)->log("Requested changes to creator profile {$creator->name}");
        $this->sendProfileReviewMail($creator->user->email, CreatorProfileReviewMail::forCreator($creator, 'changes'), 'Changes requested.');
        $this->closeProfileDecision();
    }

    /** Emails the owner the note, then deletes the profile so they can submit a new one. */
    public function rejectProfile(): void
    {
        $this->validate(['profileNote' => ['nullable', 'string', 'max:2000']]);

        $creator = $this->decidableProfile((int) $this->decidingCreatorId);
        $creator->review_note = $this->profileNote ?: null;
        $mail = CreatorProfileReviewMail::forCreator($creator, 'rejected');
        $email = $creator->user->email;
        $name = $creator->name;

        activity()->performedOn($creator)->log("Rejected creator profile {$name}".($this->profileNote ? ": {$this->profileNote}" : ''));
        $creator->socialLinks()->delete();
        $creator->delete();

        $this->sendProfileReviewMail($email, $mail, "{$name} rejected and removed.");
        $this->closeProfileDecision();
    }

    /** A user-submitted profile that hasn't been published yet. */
    private function decidableProfile(int $id): Creator
    {
        $creator = Creator::with('user')->findOrFail($id);

        abort_unless($creator->user && in_array($creator->status, ['pending', 'changes_requested'], true), 403);

        return $creator;
    }

    private function sendProfileReviewMail(string $email, CreatorProfileReviewMail $mail, string $done): void
    {
        try {
            Mail::to($email)->send($mail);
            session()->flash('success', "{$done} The creator was emailed.");
        } catch (\Throwable $e) {
            Log::error('Creator profile review email failed', ['email' => $email, 'error' => $e->getMessage()]);
            session()->flash('error', "{$done} But the email to the creator failed to send.");
        }
    }

    public function unpublish(int $id): void
    {
        $creator = Creator::findOrFail($id);

        if (! in_array($creator->status, ['published', 'claimed'], true)) {
            return;
        }

        $creator->update([
            'status' => 'pending',
            'claim_token' => null,
            'claim_token_expires_at' => null,
        ]);

        $owner = $creator->user;
        $ownsOtherLiveProfiles = $owner && $owner->claimedCreators()
            ->whereKeyNot($creator->id)
            ->whereIn('status', ['published', 'claimed'])
            ->exists();

        if ($owner && $owner->hasRole('creator') && ! $ownsOtherLiveProfiles) {
            $owner->syncRoles(['regular']);
        }

        session()->flash('success', "{$creator->name} has been unpublished and moved back to pending.");
    }

    public function bulkRepull(): void
    {
        $ids = array_map('intval', $this->selected);

        if (empty($ids)) {
            return;
        }

        // Dispatch one job per selection — the queue handles the rate.
        foreach ($ids as $id) {
            RepullCreatorJob::dispatch($id);
        }

        $count = count($ids);
        $this->selected = [];
        $this->selectAll = false;

        session()->flash('success', "{$count} creator re-pull job(s) queued. Watch the Job Monitor for progress.");
    }

    public function bulkApprove(): void
    {
        $selected = Creator::whereIn('id', $this->selected)->get();
        [$creators, $live] = $selected->partition(fn (Creator $creator) => in_array($creator->status, ['pending', 'changes_requested'], true));
        $edited = $live->where('pending_claim_edit', true);

        $creators->each(fn (Creator $creator) => $this->publishCreator($creator));
        $edited->each(fn (Creator $creator) => $this->clearPendingEdits($creator));

        $this->selected = [];
        $this->selectAll = false;

        session()->flash('success', "{$creators->count()} creators published.".($edited->isNotEmpty() ? " Edits approved for {$edited->count()}." : ''));
    }

    public function approveClaim(int $id): void
    {
        $creator = Creator::findOrFail($id);
        $creator->update([
            'status' => 'claimed',
            'pending_claim_edit' => false,
            'claimed_at' => now(),
        ]);

        session()->flash('success', "{$creator->name}'s claim has been approved.");
    }

    // ── Pending Edit Review ──────────────────────────────────

    public function openPreview(int $id): void
    {
        $this->previewingCreatorId = Creator::findOrFail($id)->id;
    }

    public function closePreview(): void
    {
        $this->previewingCreatorId = null;
    }

    public function getPreviewCreatorProperty(): ?Creator
    {
        if (! $this->previewingCreatorId) {
            return null;
        }

        return Creator::with(['socialLinks', 'user'])
            ->withCount(['posts', 'followers'])
            ->find($this->previewingCreatorId);
    }

    /**
     * Open the review modal for a creator with pending claim edits.
     * Shows the activity log diffs so staff can see what changed and
     * roll back individual edits if needed.
     */
    public function openReviewModal(int $id): void
    {
        $creator = Creator::findOrFail($id);
        $this->previewingCreatorId = null;
        $this->reviewingCreatorId = $creator->id;
        $this->reviewingCreatorName = $creator->name;
        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
        $this->reviewingCreatorId = null;
        $this->reviewingCreatorName = null;
    }

    /**
     * Roll back a single activity log entry — applies the "old" values
     * back to the creator. Logs a new activity entry as the staff user
     * (so the rollback itself is auditable).
     */
    public function rollbackActivity(int $activityId): void
    {
        $activity = Activity::query()
            ->where('id', $activityId)
            ->where('subject_type', Creator::class)
            ->firstOrFail();

        $creator = Creator::findOrFail($activity->subject_id);

        $changes = $activity->changes();
        $oldValues = $changes['old'] ?? [];

        if (empty($oldValues)) {
            session()->flash('error', 'Nothing to roll back — this entry has no recorded "old" values.');

            return;
        }

        // Ownership and status are managed elsewhere, and a replaced photo is gone.
        $rollbackable = collect($oldValues)
            ->except([...self::HIDDEN_EDIT_FIELDS, 'photo'])
            ->toArray();

        if (empty($rollbackable)) {
            session()->flash('error', 'Nothing rollbackable in this entry.');

            return;
        }

        $creator->update(Arr::except($rollbackable, 'social_links'));

        if (isset($rollbackable['social_links'])) {
            DB::transaction(function () use ($creator, $rollbackable): void {
                $creator->socialLinks()->delete();
                $creator->socialLinks()->createMany($rollbackable['social_links']);
            });
        }

        session()->flash('success', 'Rolled back '.count($rollbackable)." field(s) on {$creator->name}.");
    }

    /** Accept a creator's edits, which are already live, and clear the flag. */
    public function approveEdits(int $id): void
    {
        $creator = Creator::findOrFail($id);
        $this->clearPendingEdits($creator);

        $this->closeReviewModal();
        $this->closePreview();
        session()->flash('success', "{$creator->name}'s edits approved.");
    }

    private function clearPendingEdits(Creator $creator): void
    {
        if (! $creator->pending_claim_edit) {
            return;
        }

        $creator->update(['pending_claim_edit' => false]);
        activity()->performedOn($creator)->log(self::EDITS_APPROVED);
    }

    /**
     * What the owner changed since their edits were last approved, newest first.
     * Staff edits and entries with nothing to show are left out.
     *
     * @return Collection<int, array{activity: Activity, changes: array<string, array{old: mixed, new: mixed}>}>
     */
    public function getReviewActivitiesProperty(): Collection
    {
        $creator = $this->reviewingCreatorId ? Creator::find($this->reviewingCreatorId) : null;
        if (! $creator) {
            return collect();
        }

        $log = fn () => Activity::query()->where('subject_type', $creator->getMorphClass())->where('subject_id', $creator->id);
        $lastApproval = (int) $log()->where('description', self::EDITS_APPROVED)->max('id');

        return $log()->with('causer')
            ->where('id', '>', $lastApproval)
            ->where('description', 'like', 'Creator updated%')
            ->latest('id')
            ->limit(20)
            ->get()
            ->reject(fn (Activity $activity) => $activity->causer instanceof User
                && $activity->causer_id !== $creator->user_id
                && ($activity->causer->is_staff || $activity->causer->is_super_admin))
            ->map(function (Activity $activity): array {
                $old = $activity->changes()['old'] ?? [];

                return [
                    'activity' => $activity,
                    // The automatic log reports profile_image_url as changed on every save; real photo changes log "photo".
                    'changes' => collect($activity->changes()['attributes'] ?? [])
                        ->except(self::HIDDEN_EDIT_FIELDS)
                        ->map(fn ($new, string $field) => ['old' => $old[$field] ?? null, 'new' => $new])
                        ->all(),
                ];
            })
            ->filter(fn (array $entry) => $entry['changes'] !== [])
            ->values();
    }

    public function edit(int $id): void
    {
        $this->previewingCreatorId = null;
        $creator = Creator::with('socialLinks')->findOrFail($id);

        $this->editingCreatorId = $creator->id;
        $this->editName = $creator->name;
        $this->editBio = $creator->bio;
        $this->editCountry = $creator->country;
        $this->editCategory = $creator->category;
        $this->editContactEmail = $creator->contact_email ?? '';
        $this->editFollowerCount = $creator->follower_count;
        $this->editFollowerPlatform = $creator->follower_platform;
        $this->editPhotoData = null;
        $this->editPhotoName = null;

        $this->showAvatarPicker = false;
        $this->avatarCandidates = [];
        $this->avatarSearchQuery = '';
        $this->avatarPickerError = '';

        $this->editBadge = match (true) {
            $creator->is_featured => 'featured',
            $creator->is_trending => 'trending',
            $creator->is_rising => 'rising',
            default => '',
        };

        $this->editSocialLinks = $creator->socialLinks->map(fn ($link) => [
            'id' => $link->id,
            'platform' => $link->platform,
            'url' => $link->url,
            'handle' => $link->handle ?? '',
            'follower_count' => $link->follower_count,
        ])->toArray();

        $this->showEditModal = true;
    }

    public function addSocialLink(): void
    {
        $this->editSocialLinks[] = [
            'id' => null,
            'platform' => 'instagram',
            'url' => '',
            'handle' => '',
            'follower_count' => null,
        ];
    }

    public function removeSocialLink(int $index): void
    {
        unset($this->editSocialLinks[$index]);
        $this->editSocialLinks = array_values($this->editSocialLinks);
    }

    public function saveEdit(): void
    {
        $this->validate([
            'editName' => 'required|string|max:255',
            'editBio' => 'required|string',
            'editCountry' => 'required|string|max:100',
            'editCategory' => 'required|string',
            'editContactEmail' => 'nullable|email|max:255',
            'editPhotoData' => 'nullable|string',
            'editBadge' => 'nullable|in:rising,trending,featured',
            'editSocialLinks.*.follower_count' => 'nullable|integer|min:0',
        ]);

        $creator = Creator::findOrFail($this->editingCreatorId);

        $creator->update([
            'name' => $this->editName,
            'bio' => $this->editBio,
            'country' => $this->editCountry,
            'category' => $this->editCategory,
            'contact_email' => $this->editContactEmail ?: null,
            'is_rising' => $this->editBadge === 'rising',
            'is_trending' => $this->editBadge === 'trending',
            'is_featured' => $this->editBadge === 'featured',
        ]);

        // Handle photo upload via Spatie MediaLibrary (S3) using base64 data URL
        if ($this->editPhotoData) {
            $this->savePhotoFromBase64($creator);
        }

        // Sync social links
        $existingIds = [];
        foreach ($this->editSocialLinks as $linkData) {
            if (empty($linkData['url'])) {
                continue;
            }

            $followerCount = isset($linkData['follower_count']) && $linkData['follower_count'] !== ''
                ? (int) $linkData['follower_count']
                : null;

            if (! empty($linkData['id'])) {
                $creator->socialLinks()->where('id', $linkData['id'])->update([
                    'platform' => $linkData['platform'],
                    'url' => $linkData['url'],
                    'handle' => $linkData['handle'] ?: null,
                    'follower_count' => $followerCount,
                ]);
                $existingIds[] = $linkData['id'];
            } else {
                $link = $creator->socialLinks()->create([
                    'platform' => $linkData['platform'],
                    'url' => $linkData['url'],
                    'handle' => $linkData['handle'] ?: null,
                    'follower_count' => $followerCount,
                ]);
                $existingIds[] = $link->id;
            }
        }

        $creator->socialLinks()->whereNotIn('id', $existingIds)->delete();

        $this->showEditModal = false;

        session()->flash('success', "{$creator->name} updated.");
    }

    /**
     * Decode the base64 photo data URL to a temp file and attach it to the creator
     * via Spatie MediaLibrary (which routes to S3 based on the collection's disk).
     */
    protected function savePhotoFromBase64(Creator $creator): void
    {
        $data = $this->editPhotoData;

        // Strip the data URL prefix if present (e.g. "data:image/png;base64,...")
        if (preg_match('/^data:(image\/[a-zA-Z+.-]+);base64,(.+)$/', $data, $matches)) {
            $mime = $matches[1];
            $payload = $matches[2];
        } else {
            $mime = 'image/jpeg';
            $payload = $data;
        }

        $binary = base64_decode($payload, true);
        if ($binary === false) {
            throw new \RuntimeException('Invalid base64 image data.');
        }

        // Enforce a 5MB cap on the decoded payload.
        if (strlen($binary) > 5 * 1024 * 1024) {
            throw new \RuntimeException('Image is larger than 5MB.');
        }

        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
            default => 'jpg',
        };

        $tmpPath = tempnam(sys_get_temp_dir(), 'creator_photo_').'.'.$extension;
        file_put_contents($tmpPath, $binary);

        try {
            $creator->clearMediaCollection('profile_image');
            $creator->addMedia($tmpPath)
                ->usingFileName($this->editPhotoName ?: ('photo.'.$extension))
                ->toMediaCollection('profile_image');
        } finally {
            if (file_exists($tmpPath)) {
                @unlink($tmpPath);
            }
        }

        $this->editPhotoData = null;
        $this->editPhotoName = null;
    }

    public function enhanceBio(ClaudeBioService $claude): void
    {
        if (! $this->editingCreatorId) {
            return;
        }

        $bio = trim((string) $this->editBio);

        if ($bio === '') {
            session()->flash('error', 'Add some bio text first, then click Enhance.');

            return;
        }

        $this->editBio = $claude->enhanceBio($bio, [
            'name' => $this->editName,
            'country' => $this->editCountry,
            'category' => $this->editCategory,
        ]);

        session()->flash('success', 'Bio enhanced. Review and click Save Changes to apply.');
    }

    public function repullIntoForm(
        PerplexityService $perplexity,
        ClaudeBioService $claude,
        CreatorAvatarService $avatar,
    ): void {
        if (! $this->editingCreatorId) {
            return;
        }

        $match = $perplexity->lookupCreator($this->editName, $this->editCountry, $this->editCategory);

        if (! $match) {
            session()->flash('error', "Could not confidently find {$this->editName} — nothing was changed.");

            return;
        }

        $match['name'] = $this->editName;

        $bio = $claude->generateBio($match);

        // Update form fields (not saved until admin clicks Save Changes)
        $this->editBio = $bio;

        // Only overwrite the existing email if the AI returned a syntactically
        // valid one — garbage in the field (e.g. "example.com") would
        // otherwise clobber a previously-valid value.
        $newEmail = DiscoverCreatorsJob::normalizeContactEmail($match['contact_email'] ?? null);
        if ($newEmail !== null) {
            $this->editContactEmail = $newEmail;
        }

        // Refresh social links in the form (preserve any unsaved manual edits by replacing entirely)
        $platforms = [
            'instagram' => ['handle_keys' => ['instagram_handle', 'instagram', 'ig'], 'url_keys' => ['instagram_url'], 'url_template' => 'https://instagram.com/{handle}'],
            'tiktok' => ['handle_keys' => ['tiktok_handle', 'tiktok'], 'url_keys' => ['tiktok_url'], 'url_template' => 'https://tiktok.com/@{handle}'],
            'youtube' => ['handle_keys' => ['youtube_handle'], 'url_keys' => ['youtube_channel_url', 'youtube_url', 'youtube'], 'url_template' => 'https://youtube.com/@{handle}'],
            'twitter' => ['handle_keys' => ['twitter_handle', 'twitter', 'x_handle'], 'url_keys' => ['twitter_url', 'x_url'], 'url_template' => 'https://x.com/{handle}'],
            'facebook' => ['handle_keys' => ['facebook_handle'], 'url_keys' => ['facebook_url', 'facebook'], 'url_template' => 'https://facebook.com/{handle}'],
            'website' => ['handle_keys' => [], 'url_keys' => ['website_url', 'website'], 'url_template' => null],
        ];

        $newLinks = [];
        foreach ($platforms as $platform => $cfg) {
            $handle = null;
            foreach ($cfg['handle_keys'] as $k) {
                if (! empty($match[$k]) && is_string($match[$k])) {
                    $handle = ltrim(trim($match[$k]), '@');
                    break;
                }
            }
            $url = null;
            foreach ($cfg['url_keys'] as $k) {
                if (! empty($match[$k]) && is_string($match[$k])) {
                    $url = trim($match[$k]);
                    break;
                }
            }

            if (! $url && $handle && $cfg['url_template']) {
                $url = str_replace('{handle}', $handle, $cfg['url_template']);
            }

            if ($url) {
                $newLinks[] = [
                    'id' => null,
                    'platform' => $platform,
                    'url' => $url,
                    'handle' => $handle ?? '',
                ];
            }
        }

        if (! empty($newLinks)) {
            $this->editSocialLinks = $newLinks;
        }

        // Update image and follower estimate directly (these aren't part of the
        // editable form fields — image is stored server-side, follower data is
        // read-only in the modal — so we persist them immediately rather than
        // wait for a Save Changes click that wouldn't touch them anyway).
        $creator = Creator::find($this->editingCreatorId);
        if ($creator) {
            $imageMeta = $avatar->fetchAndAttach($creator, $this->editCountry);
            if ($imageMeta !== null) {
                $creator->update([
                    'profile_image_attribution' => $imageMeta['attribution'],
                    'profile_image_license' => $imageMeta['license'],
                ]);
            }

            $newFollowerCount = DiscoverCreatorsJob::normalizeFollowerCount($match['estimated_follower_count'] ?? null);
            $newFollowerPlatform = DiscoverCreatorsJob::normalizeFollowerPlatform($match['follower_platform'] ?? null);

            if ($newFollowerCount !== null) {
                $creator->update([
                    'follower_count' => $newFollowerCount,
                    'follower_platform' => $newFollowerPlatform,
                ]);
                $this->editFollowerCount = $newFollowerCount;
                $this->editFollowerPlatform = $newFollowerPlatform;
            }
        }

        session()->flash('success', 'Form refreshed with new AI data. Review and click Save Changes to apply.');
    }

    public function repullCreator(
        int $id,
        PerplexityService $perplexity,
        ClaudeBioService $claude,
        CreatorAvatarService $avatar,
        CreatorSocialLinkBuilder $linkBuilder,
    ): void {
        $creator = Creator::findOrFail($id);

        // Look up this exact creator by name. No confident match → change
        // nothing (never fall back to another creator in the same niche).
        $match = $perplexity->lookupCreator($creator->name, $creator->country, $creator->category);

        if (! $match) {
            session()->flash('error', "Could not confidently find {$creator->name} — nothing was changed.");

            return;
        }

        // Keep the stored display name (the match may be keyed by handle).
        $match['name'] = $creator->name;

        $bio = $claude->generateBio($match);

        $newFollowerCount = DiscoverCreatorsJob::normalizeFollowerCount($match['estimated_follower_count'] ?? null);
        $newFollowerPlatform = DiscoverCreatorsJob::normalizeFollowerPlatform($match['follower_platform'] ?? null);
        $newContactEmail = DiscoverCreatorsJob::normalizeContactEmail($match['contact_email'] ?? null);

        $creator->update([
            'bio' => $bio,
            // Only overwrite on a confident new value — an invalid AI result
            // must not wipe previously-good data (same pattern as follower fields).
            'contact_email' => $newContactEmail ?? $creator->contact_email,
            'follower_count' => $newFollowerCount ?? $creator->follower_count,
            'follower_platform' => $newFollowerPlatform ?? $creator->follower_platform,
        ]);

        // Attach a fresh avatar via Spatie (Serper → Wikimedia fallback). If
        // both sources fail we leave the existing media collection untouched.
        $imageMeta = $avatar->fetchAndAttach($creator, $creator->country);
        if ($imageMeta !== null) {
            $creator->update([
                'profile_image_attribution' => $imageMeta['attribution'],
                'profile_image_license' => $imageMeta['license'],
            ]);
        }

        // Re-build social links (updateOrCreate prevents duplicates)
        $linkBuilder->build($creator, $match);

        session()->flash('success', "{$creator->name} re-pulled from AI.");
    }

    // ── Avatar picker (Google Images via Serper) ─────────────────

    /**
     * Open the picker for the creator currently being edited. Seeds the query
     * with name + country so the first search is usually the right one.
     */
    public function openAvatarPicker(): void
    {
        if (! $this->editingCreatorId) {
            return;
        }

        $this->showAvatarPicker = true;
        $this->avatarCandidates = [];
        $this->avatarPickerError = '';
        $this->avatarSearchQuery = trim($this->editName.' '.$this->editCountry);
    }

    public function closeAvatarPicker(): void
    {
        $this->showAvatarPicker = false;
        $this->avatarCandidates = [];
        $this->avatarSearchQuery = '';
        $this->avatarPickerError = '';
    }

    public function searchAvatarFromGoogle(CreatorAvatarService $avatar): void
    {
        $query = trim($this->avatarSearchQuery);

        if ($query === '') {
            $this->avatarPickerError = 'Enter a search query first.';

            return;
        }

        $this->avatarSearching = true;
        $this->avatarPickerError = '';

        try {
            $this->avatarCandidates = $avatar->searchCandidates($query, 12);

            if (empty($this->avatarCandidates)) {
                $this->avatarPickerError = 'No results from Google Images. Try a different query.';
            }
        } finally {
            $this->avatarSearching = false;
        }
    }

    /**
     * Download the staff-picked image to S3 and save it as the creator's avatar
     * immediately (no need to click Save Changes — image storage isn't part
     * of the form-field set, and the existing photo-upload flow also persists
     * outside of saveEdit()).
     */
    public function pickAvatarCandidate(int $index, CreatorAvatarService $avatar): void
    {
        if (! $this->editingCreatorId || ! isset($this->avatarCandidates[$index])) {
            return;
        }

        $candidate = $this->avatarCandidates[$index];
        $creator = Creator::find($this->editingCreatorId);

        if (! $creator) {
            return;
        }

        try {
            $avatar->attachPickedUrl($creator, $candidate['url']);
        } catch (\Throwable $e) {
            // Surface the real reason so staff aren't stuck guessing on prod
            // (where LOG_LEVEL=error means Log::warning is silently dropped).
            $this->avatarPickerError = 'Failed to download: '.$e->getMessage();
            \Log::error('Avatar picker download failed', [
                'creator_id' => $creator->id,
                'url' => $candidate['url'],
                'error' => $e->getMessage(),
            ]);

            return;
        }

        // The Spatie attachment already populated the profile_image collection;
        // persist the attribution/license alongside it so the credit is preserved.
        $creator->update([
            'profile_image_attribution' => 'Google Images ('.parse_url($candidate['url'], PHP_URL_HOST).')',
            'profile_image_license' => null,
        ]);

        $this->closeAvatarPicker();
        session()->flash('success', "Avatar updated for {$creator->name}.");
    }

    public function delete(int $id): void
    {
        $creator = Creator::findOrFail($id);
        $name = $creator->name;
        $creator->socialLinks()->delete();
        $creator->delete();

        // Stop creator discovery from recreating someone an editor deleted.
        CreatorCandidate::dismissName($name);

        session()->flash('success', "{$name} deleted.");
    }

    // ── Helpers ───────────────────────────────────────────────

    public function getCreators(): LengthAwarePaginator
    {
        $query = Creator::with('socialLinks');

        if ($this->search) {
            $query->search($this->search);
        }

        if ($this->countryFilter !== '') {
            $query->where('country', $this->countryFilter);
        }

        if ($this->followerFilter !== '') {
            $query = match ($this->followerFilter) {
                'none' => $query->where(fn ($q) => $q->whereNull('follower_count')->orWhere('follower_count', 0)),
                '1k' => $query->where('follower_count', '>=', 1000)->where('follower_count', '<', 10000),
                '10k' => $query->where('follower_count', '>=', 10000)->where('follower_count', '<', 50000),
                '50k' => $query->where('follower_count', '>=', 50000)->where('follower_count', '<', 100000),
                '100k' => $query->where('follower_count', '>=', 100000)->where('follower_count', '<', 500000),
                '500k' => $query->where('follower_count', '>=', 500000),
                default => $query,
            };
        }

        $query = match ($this->filter) {
            'pending' => $query->whereIn('status', ['pending', 'changes_requested']),
            'published' => $query->where('status', 'published'),
            'claimed' => $query->where('status', 'claimed'),
            'pending_edits' => $query->where('pending_claim_edit', true),
            default => $query,
        };

        $perPage = in_array($this->perPage, [10, 20, 50, 100, 200], true) ? $this->perPage : 20;

        return $query->latest()->paginate($perPage);
    }

    public function render(): View
    {
        return view('livewire.admin.manage-creators', [
            'creators' => $this->getCreators(),
            'decidingCreator' => $this->decidingCreatorId ? Creator::with('user')->find($this->decidingCreatorId) : null,
            'categories' => $this->categories,
            'africanCountries' => $this->africanCountries,
            'availableCountries' => Creator::query()
                ->whereNotNull('country')
                ->where('country', '!=', '')
                ->distinct()
                ->orderBy('country')
                ->pluck('country')
                ->all(),
            'counts' => [
                'all' => Creator::count(),
                'pending' => Creator::whereIn('status', ['pending', 'changes_requested'])->count(),
                'published' => Creator::where('status', 'published')->count(),
                'claimed' => Creator::where('status', 'claimed')->count(),
                'pending_edits' => Creator::where('pending_claim_edit', true)->count(),
                'rejected' => CreatorCandidate::pending()->count(),
                'duplicates' => app(CreatorDuplicateFinder::class)->count(),
            ],
        ])->title('Manage Creators');
    }

    /**
     * Publish a pending profile and email whoever is behind it: the owner of
     * a user-submitted profile, otherwise the listed contact address.
     */
    private function publishCreator(Creator $creator): void
    {
        $creator->update(['status' => 'published']);

        if ($creator->user) {
            $creator->user->syncRoles(['creator']);
            Mail::to($creator->user->email)->queue(new CreatorProfileLive($creator));
        } else {
            $this->sendClaimInviteIfNeeded($creator);
        }
    }

    private function sendClaimInviteIfNeeded(Creator $creator): void
    {
        if (! $creator->contact_email) {
            return;
        }

        // Belt-and-braces: even if something slipped past the ingestion
        // normalizers, never hand Symfony Mime an invalid address — it
        // throws an RfcComplianceException that crashes the queue worker.
        if (! filter_var($creator->contact_email, FILTER_VALIDATE_EMAIL)) {
            \Log::warning('sendClaimInviteIfNeeded: skipping invalid email', [
                'creator_id' => $creator->id,
                'email' => $creator->contact_email,
            ]);

            return;
        }

        $creator->update([
            'claim_token' => Str::uuid()->toString(),
            'claim_token_expires_at' => now()->addHours(48),
        ]);

        Mail::to($creator->contact_email)->queue(new CreatorClaimInvite($creator->fresh(), isFeatured: true));
    }
}
