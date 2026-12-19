<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Jobs\FetchTechProductImagesJob;
use App\Jobs\FindTechProductsJob;
use App\Mail\TechProductClaimMail;
use App\Models\Page;
use App\Models\TechProduct;
use App\Models\TechProductClaim;
use App\Services\TechProductImages;
use Illuminate\Bus\Batch;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Find, add, edit, publish and feature products in the African Tech Showcase, and review owners' claims. */
#[Layout('components.layouts.admin')]
class ManageTechProducts extends Component
{
    use WithPagination;

    private const BLANK = [
        'name' => '', 'tagline' => '', 'description' => '', 'type' => 'app', 'category' => '', 'country' => '',
        'africa_connection' => 'african_built', 'founders' => '', 'launched_year' => '', 'website_url' => '',
        'app_store_url' => '', 'play_store_url' => '', 'image_source' => '',
    ];

    /** The latest "Find products" run, kept so its progress shows after leaving the page. */
    private const BATCH_KEY = 'tech-showcase.discovery-batch';

    private const STATUSES = ['pending', 'published', 'draft', 'dismissed'];

    #[Url]
    public string $filter = 'all';

    #[Url]
    public string $search = '';

    public bool $showForm = false;

    public bool $showFinder = false;

    /** @var array<int, string> */
    public array $findCategories = [];

    public string $findCountry = '';

    /** @var array<int, int|string> */
    public array $selected = [];

    /** @var array<int, string> notes to claimants, by claim id */
    public array $claimNotes = [];

    #[Locked]
    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = self::BLANK;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->selected = [];
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = self::BLANK;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $product = TechProduct::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $product->id;
        $this->form = array_map(fn ($value) => (string) $value, $product->only(array_keys(self::BLANK)));
        $this->showForm = true;
    }

    public function close(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    /**
     * Images arrive as arguments rather than properties so their base64 data
     * isn't sent back and forth with every other request.
     *
     * @param  array<int, string>  $screenshots
     */
    public function save(bool $publish = false, ?string $logo = null, array $screenshots = []): void
    {
        $product = $this->editingId ? TechProduct::findOrFail($this->editingId) : new TechProduct;

        $this->form = array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            Arr::only($this->form, array_keys(self::BLANK)),
        );
        $this->validateForm($product, $logo, $screenshots);

        $product->fill(array_map(fn ($value) => $value === '' ? null : $value, $this->form));
        // A found or dismissed product an editor has worked on becomes a normal draft.
        $product->status = $product->isPublished() ? 'published' : 'draft';
        if ($publish) {
            $this->markPublished($product);
        }
        $product->save();

        try {
            $product->addImages($logo, $screenshots);
        } catch (\Throwable $e) {
            Log::error('Tech product image upload failed', ['product' => $product->id, 'error' => $e->getMessage()]);
            session()->flash('error', "{$product->name} was saved, but an image could not be uploaded. Open it and try again.");
            $this->close();

            return;
        }

        session()->flash('success', $product->isPublished()
            ? "{$product->name} was saved and is published."
            : "{$product->name} was saved as a draft.");
        $this->close();
    }

    public function deleteScreenshot(int $mediaId): void
    {
        TechProduct::findOrFail($this->editingId)->media()
            ->where('collection_name', 'screenshots')
            ->findOrFail($mediaId)
            ->delete();
    }

    // ── Finding products ─────────────────────────────────────

    public function openFinder(): void
    {
        $this->resetValidation();
        $this->findCategories = config('tech-showcase.categories');
        $this->findCountry = '';
        $this->showFinder = true;
    }

    public function startFinding(): void
    {
        $this->validate([
            'findCategories' => ['required', 'array'],
            'findCategories.*' => [Rule::in(config('tech-showcase.categories'))],
            'findCountry' => ['nullable', Rule::in(config('tech-showcase.countries'))],
        ], ['findCategories.required' => 'Choose at least one category.']);

        if ($this->runningBatch()) {
            $this->addError('findCategories', 'A search is already running. Wait for it to finish or stop it first.');

            return;
        }

        // Spread out, so scheduled posts and other queued work still get their turn.
        $jobs = collect(array_values($this->findCategories))->map(
            fn (string $category, int $i) => (new FindTechProductsJob($category, $this->findCountry ?: null))->delay(now()->addSeconds($i * 60)),
        );

        $batch = Bus::batch($jobs->all())->name('Find tech products')->allowFailures()->dispatch();
        Cache::put(self::BATCH_KEY, $batch->id, now()->addDays(2));

        $this->showFinder = false;
        $this->filter = 'pending';
        $this->resetPage();
    }

    public function stopFinding(): void
    {
        $this->runningBatch()?->cancel();
    }

    private function runningBatch(): ?Batch
    {
        $batch = ($id = Cache::get(self::BATCH_KEY)) ? Bus::findBatch($id) : null;

        return $batch && ! $batch->finished() && ! $batch->cancelled() ? $batch : null;
    }

    /** Queues a logo and homepage screenshot for every listed product that lacks one. */
    public function fetchImages(): void
    {
        $products = TechProduct::with('media')->where('status', '!=', 'dismissed')->get()
            ->filter(fn (TechProduct $product) => TechProductImages::needsImages($product))->values();

        // Spread out, like the product search.
        $products->each(fn (TechProduct $product, int $i) => FetchTechProductImagesJob::dispatch($product->id)->delay(now()->addSeconds($i * 5)));

        session()->flash('success', $products->isEmpty()
            ? 'Every product already has its images.'
            : "Getting images for {$products->count()} products in the background. Refresh in a few minutes.");
    }

    /** Publishes everything that passed all checks, in one go. */
    public function publishAllReady(): void
    {
        $this->selectReady();
        $this->publishSelected();
    }

    /** Ticks every product on the current page, or clears the selection. */
    public function toggleSelection(array $ids): void
    {
        $this->selected = array_diff($ids, array_map('intval', $this->selected)) === [] ? [] : $ids;
    }

    public function unpublishSelected(): void
    {
        $count = TechProduct::whereIn('id', $this->selected)->published()->update(['status' => 'draft']);
        $this->selected = [];
        session()->flash('success', "{$count} moved to drafts.");
    }

    public function selectReady(): void
    {
        $this->selected = TechProduct::readyToPublish()->pluck('id')->all();
    }

    public function publishSelected(): void
    {
        $products = TechProduct::whereIn('id', $this->selected)->whereIn('status', ['pending', 'draft'])->complete()->get();
        foreach ($products as $product) {
            $this->markPublished($product);
            $product->save();
        }

        $left = TechProduct::whereIn('id', $this->selected)->whereIn('status', ['pending', 'draft'])->count();
        $this->selected = [];
        session()->flash('success', "{$products->count()} published.".($left ? " {$left} still need details before they can be published." : ''));
    }

    public function dismissSelected(): void
    {
        $count = TechProduct::whereIn('id', $this->selected)->where('status', 'pending')->update(['status' => 'dismissed']);
        $this->selected = [];
        session()->flash('success', "{$count} dismissed. They won't be suggested again.");
    }

    public function dismiss(int $id): void
    {
        $this->selected = [$id];
        $this->dismissSelected();
    }

    public function restore(int $id): void
    {
        $product = TechProduct::where('status', 'dismissed')->findOrFail($id);
        $product->update(['status' => 'pending']);
        session()->flash('success', "{$product->name} is back in the Found list.");
    }

    // ── Owners ───────────────────────────────────────────────

    public function approveClaim(int $id): void
    {
        $claim = TechProductClaim::with(['product', 'user'])->findOrFail($id);

        if (! $claim->approve(auth()->id())) {
            session()->flash('error', 'This product already has an owner, or the claim was already handled.');

            return;
        }

        $this->emailClaimant($claim, 'approved', "{$claim->user->name} can now manage {$claim->product->name}.");
    }

    public function declineClaim(int $id): void
    {
        $this->validate(["claimNotes.{$id}" => ['nullable', 'string', 'max:1000']]);

        $claim = TechProductClaim::with(['product', 'user'])->where('status', 'pending')->findOrFail($id);
        $claim->update([
            'status' => 'declined',
            'review_note' => trim((string) ($this->claimNotes[$id] ?? '')) ?: null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);
        unset($this->claimNotes[$id]);

        $this->emailClaimant($claim, 'declined', 'Claim declined.');
    }

    public function removeOwner(int $id): void
    {
        $product = TechProduct::findOrFail($id);
        $product->update(['user_id' => null]);
        session()->flash('success', "{$product->name} no longer has an owner. They were not emailed.");
    }

    /** An editor has looked at what the owner changed. */
    public function markChecked(int $id): void
    {
        TechProduct::findOrFail($id)->update(['owner_edited_at' => null]);
    }

    private function emailClaimant(TechProductClaim $claim, string $type, string $done): void
    {
        try {
            Mail::to($claim->user->email)->send(new TechProductClaimMail($claim, $type));
            session()->flash('success', "{$done} {$claim->user->name} was emailed.");
        } catch (\Throwable $e) {
            Log::error('Tech product claim email failed', ['claim' => $claim->id, 'error' => $e->getMessage()]);
            session()->flash('error', "{$done} The email to {$claim->user->name} failed to send.");
        }
    }

    // ── Products ─────────────────────────────────────────────

    public function deleteLogo(): void
    {
        TechProduct::findOrFail($this->editingId)->clearMediaCollection('logo');
    }

    public function togglePublished(int $id): void
    {
        $product = TechProduct::findOrFail($id);

        if (! $product->isPublished() && TechProduct::whereKey($id)->complete()->doesntExist()) {
            session()->flash('error', "{$product->name} is missing details. Open it, fill them in and publish from there.");

            return;
        }

        if ($product->isPublished()) {
            $product->status = 'draft';
        } else {
            $this->markPublished($product);
        }

        $product->save();
        session()->flash('success', $product->isPublished()
            ? "{$product->name} is published."
            : "{$product->name} was moved to drafts.");
    }

    public function toggleFeatured(int $id): void
    {
        $product = TechProduct::findOrFail($id);
        $product->update(['is_featured' => ! $product->is_featured]);
    }

    public function delete(int $id): void
    {
        $product = TechProduct::findOrFail($id);
        $product->delete();
        session()->flash('success', "{$product->name} was deleted.");
    }

    private function markPublished(TechProduct $product): void
    {
        $product->status = 'published';
        $product->published_at ??= now();
    }

    /** @param  array<int, string>  $screenshots */
    private function validateForm(TechProduct $product, ?string $logo, array $screenshots): void
    {
        $hasImages = $logo || $screenshots || ($product->exists && $product->media()->exists());
        $url = ['nullable', 'url:http,https', 'max:255'];

        $this->validate([
            'form.name' => ['required', 'string', 'max:120', Rule::unique('tech_products', 'name')->ignore($product->id)],
            'form.tagline' => ['required', 'string', 'max:160'],
            'form.description' => ['required', 'string', 'max:5000'],
            'form.type' => ['required', Rule::in(array_keys(config('tech-showcase.types')))],
            'form.category' => ['required', Rule::in(config('tech-showcase.categories'))],
            'form.country' => ['required', Rule::in(config('tech-showcase.countries'))],
            'form.africa_connection' => ['required', Rule::in(array_keys(config('tech-showcase.connections')))],
            'form.founders' => ['required', 'string', 'max:255'],
            'form.launched_year' => ['nullable', 'integer', 'min:1980', 'max:'.now()->year],
            'form.website_url' => ['required_without_all:form.app_store_url,form.play_store_url', ...$url],
            'form.app_store_url' => $url,
            'form.play_store_url' => $url,
            'form.image_source' => [$hasImages ? 'required' : 'nullable', 'string', 'max:500'],
        ], [
            'form.name.unique' => 'This product is already in the showcase.',
            'form.website_url.required_without_all' => 'Add a website or an app store link where people can get the product.',
            'form.image_source.required' => 'Say where the images came from and who allowed us to use them.',
        ], [
            'form.name' => 'name',
            'form.tagline' => 'short summary',
            'form.description' => 'description',
            'form.type' => 'type',
            'form.category' => 'category',
            'form.country' => 'country',
            'form.africa_connection' => 'link to Africa',
            'form.founders' => 'founder or team',
            'form.launched_year' => 'launch year',
            'form.website_url' => 'website',
            'form.app_store_url' => 'App Store link',
            'form.play_store_url' => 'Google Play link',
            'form.image_source' => 'image source',
        ]);

        if ($error = $product->imageError($logo, $screenshots)) {
            throw ValidationException::withMessages($error);
        }
    }

    public function render(): View
    {
        return view('livewire.admin.manage-tech-products', [
            'products' => TechProduct::query()
                ->with('media')
                ->with('owner')
                ->withCount('views')
                ->when(in_array($this->filter, self::STATUSES, true), fn ($q) => $q->where('status', $this->filter), fn ($q) => $q->where('status', '!=', 'dismissed'))
                ->when($this->search !== '', fn ($q) => $q->search($this->search))
                ->latest('id')
                ->paginate(20),
            'counts' => collect(self::STATUSES)->mapWithKeys(fn ($status) => [$status => TechProduct::where('status', $status)->count()])
                ->put('all', TechProduct::where('status', '!=', 'dismissed')->count())->all(),
            'readyCount' => TechProduct::readyToPublish()->count(),
            'batch' => $this->runningBatch(),
            'claims' => TechProductClaim::with(['product', 'user'])->where('status', 'pending')->oldest()->get(),
            'editing' => $this->editingId ? TechProduct::with('media')->find($this->editingId) : null,
            'showcasePage' => Page::where('template', 'tech')->first(),
        ]);
    }
}
