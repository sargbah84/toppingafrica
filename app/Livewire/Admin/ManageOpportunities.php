<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Opportunity;
use App\Models\Setting;
use App\Services\OpportunityDiscovery;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Review AI suggestions, and add, edit and publish opportunities for creators. */
#[Layout('components.layouts.admin')]
class ManageOpportunities extends Component
{
    use WithPagination;

    private const BLANK = [
        'title' => '', 'organizer' => '', 'type' => 'brand_deal', 'summary' => '', 'reward' => '',
        'countries' => [], 'categories' => [], 'deadline' => '', 'apply_url' => '',
    ];

    public const TABS = ['pending' => 'Suggested', 'live' => 'Live', 'ended' => 'Ended', 'draft' => 'Drafts', 'dismissed' => 'Dismissed'];

    #[Url]
    public string $filter = 'pending';

    #[Url]
    public string $search = '';

    public bool $showForm = false;

    public bool $showFinder = false;

    /** @var array<int, string> */
    public array $findTypes = [];

    public string $findCountry = '';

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
        $opportunity = Opportunity::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $opportunity->id;
        $this->form = [
            ...array_map('strval', $opportunity->only(['title', 'organizer', 'type', 'summary', 'reward', 'apply_url'])),
            'countries' => $opportunity->countries ?? [],
            'categories' => $opportunity->categories ?? [],
            'deadline' => (string) $opportunity->deadline?->toDateString(),
        ];
        $this->showForm = true;
    }

    public function close(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function save(bool $publish = false): void
    {
        $opportunity = $this->editingId ? Opportunity::findOrFail($this->editingId) : new Opportunity;

        $this->form = array_map(
            fn ($value) => is_string($value) ? trim($value) : $value,
            Arr::only($this->form, array_keys(self::BLANK)),
        );
        $this->validate([
            'form.title' => ['required', 'string', 'max:160'],
            'form.organizer' => ['required', 'string', 'max:160'],
            'form.type' => ['required', Rule::in(array_keys(config('opportunities.types')))],
            'form.summary' => ['required', 'string', 'max:1000'],
            'form.reward' => ['nullable', 'string', 'max:160'],
            'form.countries' => ['array'],
            'form.countries.*' => [Rule::in(OpportunityDiscovery::countries())],
            'form.categories' => ['array'],
            'form.categories.*' => [Rule::in(config('opportunities.categories'))],
            'form.deadline' => ['nullable', 'date_format:Y-m-d', ...($publish ? ['after_or_equal:today'] : [])],
            'form.apply_url' => ['required', 'url:http,https', 'max:500'],
        ], [
            'form.deadline.after_or_equal' => 'This deadline has passed, so it can\'t be published.',
        ], collect(self::BLANK)->mapWithKeys(fn ($value, $key) => ["form.{$key}" => ['apply_url' => 'link to apply', 'reward' => 'what they get'][$key] ?? $key])->all());

        $opportunity->fill(array_map(fn ($value) => $value === '' ? null : $value, $this->form));
        if ($publish) {
            $this->markPublished($opportunity);
        } elseif ($opportunity->status !== 'published') {
            // A suggestion an editor has worked on becomes a normal draft.
            $opportunity->status = 'draft';
        }
        $opportunity->save();

        session()->flash('success', "{$opportunity->title} was saved".($publish ? ' and is live.' : '.'));
        $this->close();
    }

    public function publish(int $id): void
    {
        $opportunity = Opportunity::findOrFail($id);

        if ($opportunity->deadline?->isBefore(today()) || blank($opportunity->summary)) {
            session()->flash('error', "{$opportunity->title} is past its deadline or missing details. Edit it first.");

            return;
        }

        $this->markPublished($opportunity);
        $opportunity->save();
        session()->flash('success', "{$opportunity->title} is live.");
    }

    public function unpublish(int $id): void
    {
        $this->move($id, 'draft', 'was moved to drafts.');
    }

    public function dismiss(int $id): void
    {
        $this->move($id, 'dismissed', 'was dismissed.');
    }

    public function restore(int $id): void
    {
        $this->move($id, 'draft', 'was moved to drafts.');
    }

    private function move(int $id, string $status, string $done): void
    {
        $opportunity = Opportunity::findOrFail($id);
        $opportunity->update(['status' => $status]);
        session()->flash('success', "{$opportunity->title} {$done}");
    }

    /** Publishing again restarts the clock for listings without a deadline. */
    private function markPublished(Opportunity $opportunity): void
    {
        $opportunity->status = 'published';
        $opportunity->published_at = now();
    }

    public function setOpen(bool $open): void
    {
        Setting::set(Opportunity::OPEN_SETTING, $open ? '1' : '0');
        session()->flash('success', $open ? 'Creators can now see the page.' : 'The page is hidden from creators.');
    }

    // ── Finding opportunities ────────────────────────────────

    public function openFinder(): void
    {
        $this->resetValidation();
        $this->findTypes = array_keys(config('opportunities.types'));
        $this->findCountry = '';
        $this->showFinder = true;
    }

    public function startFinding(): void
    {
        $this->validate([
            'findTypes' => ['required', 'array'],
            'findTypes.*' => [Rule::in(array_keys(config('opportunities.types')))],
            'findCountry' => ['nullable', Rule::in(OpportunityDiscovery::countries())],
        ], ['findTypes.required' => 'Choose at least one type.']);

        if (! OpportunityDiscovery::start($this->findTypes, $this->findCountry ?: null)) {
            $this->addError('findTypes', 'A search is already running. Wait for it to finish or stop it first.');

            return;
        }

        $this->showFinder = false;
        $this->filter = 'pending';
        $this->resetPage();
    }

    public function stopFinding(): void
    {
        OpportunityDiscovery::running()?->cancel();
    }

    public function render(): View
    {
        $tab = fn (string $key) => match ($key) {
            'live' => Opportunity::live(),
            'ended' => Opportunity::ended(),
            default => Opportunity::where('status', $key),
        };
        $filter = isset(self::TABS[$this->filter]) ? $this->filter : 'pending';

        return view('livewire.admin.manage-opportunities', [
            'opportunities' => $tab($filter)
                ->when($this->search !== '', function ($q) {
                    $term = '%'.$this->search.'%';
                    $q->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('organizer', 'like', $term));
                })
                ->orderByRaw('deadline IS NULL')->orderBy('deadline')->latest('id')
                ->paginate(20),
            'counts' => collect(self::TABS)->map(fn ($label, $key) => $tab($key)->count()),
            'isOpen' => Opportunity::isOpenToCreators(),
            'batch' => OpportunityDiscovery::running(),
            'countries' => OpportunityDiscovery::countries(),
        ]);
    }
}
