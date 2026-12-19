<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\TechProduct;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * An approved owner keeps their showcase page up to date. Changes go live at
 * once and are flagged for the team. The name, website, country and category
 * stay with our editors, so a listing can't be turned into something else.
 */
#[Layout('components.layouts.blog')]
class EditOwnedTechProduct extends Component
{
    private const FIELDS = ['tagline', 'description', 'founders', 'launched_year', 'app_store_url', 'play_store_url'];

    #[Locked]
    public int $productId;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $rightsConfirmed = false;

    public function mount(TechProduct $product): void
    {
        $this->productId = $product->id;
        $this->form = array_map(fn ($value) => (string) $value, $this->product()->only(self::FIELDS));
    }

    /** @param  array<int, string>  $screenshots */
    public function save(?string $logo = null, array $screenshots = []): void
    {
        $product = $this->product();

        $this->form = array_map(fn ($value) => is_string($value) ? trim($value) : '', array_merge(
            array_fill_keys(self::FIELDS, ''),
            array_intersect_key($this->form, array_flip(self::FIELDS)),
        ));

        $this->validate([
            'form.tagline' => ['required', 'string', 'max:160'],
            'form.description' => ['required', 'string', 'min:100', 'max:5000'],
            'form.founders' => ['required', 'string', 'max:255'],
            'form.launched_year' => ['nullable', 'integer', 'min:1980', 'max:'.now()->year],
            'form.app_store_url' => ['nullable', 'url:https', 'starts_with:https://apps.apple.com/', 'max:255'],
            'form.play_store_url' => ['nullable', 'url:https', 'starts_with:https://play.google.com/', 'max:255'],
            'rightsConfirmed' => $logo || $screenshots ? ['accepted'] : [],
        ], [
            'form.app_store_url.starts_with' => 'Use your App Store link, starting with https://apps.apple.com/',
            'form.play_store_url.starts_with' => 'Use your Google Play link, starting with https://play.google.com/',
            'rightsConfirmed.accepted' => 'Please confirm you have the right to use these images.',
        ], [
            'form.tagline' => 'short summary',
            'form.description' => 'description',
            'form.founders' => 'founder or team',
            'form.launched_year' => 'launch year',
        ]);

        if ($error = $product->imageError($logo, $screenshots)) {
            throw ValidationException::withMessages($error);
        }

        $product->fill(array_map(fn ($value) => $value === '' ? null : $value, $this->form));
        if ($logo || $screenshots) {
            $product->image_source = 'Uploaded by the owner, '.auth()->user()->name.' (account '.auth()->id().'), on '.now()->format('j M Y').'. They confirmed they have the rights.';
        }
        if ($product->isDirty() || $logo || $screenshots) {
            $product->owner_edited_at = now();
        }
        $product->save();

        try {
            $product->addImages($logo, $screenshots);
        } catch (\Throwable $e) {
            Log::error('Tech product owner image upload failed', ['product' => $product->id, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['screenshots' => 'Your text was saved, but the images could not be uploaded. Please try again.']);
        }

        session()->flash('success', 'Your changes are live.');
        $this->redirect(route('tech.edit', $product));
    }

    public function deleteScreenshot(int $mediaId): void
    {
        $product = $this->product();
        $product->media()->where('collection_name', 'screenshots')->findOrFail($mediaId)->delete();
        $product->update(['owner_edited_at' => now()]);
    }

    /** Re-checked on every request, so access ends as soon as ownership does. */
    private function product(): TechProduct
    {
        $product = TechProduct::with('media')->findOrFail($this->productId);
        abort_unless($product->user_id !== null && $product->user_id === auth()->id(), 403);

        return $product;
    }

    public function render(): View
    {
        return view('livewire.edit-owned-tech-product', ['product' => $this->product()])
            ->layoutData(['title' => 'Edit your product', 'noindex' => true]);
    }
}
