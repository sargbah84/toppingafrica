<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RunsAiReview;
use App\Mail\ContributorApplicationMail;
use App\Models\ContributorApplication;
use App\Services\Blog\SubmissionReviewService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Screening queue for the contributor program. Approving lets the writer
 * submit articles (under their own byline) into Creator Submissions;
 * each contributor's monthly allowance can be overridden here.
 */
#[Layout('components.layouts.admin')]
class ContributorApplications extends Component
{
    use RunsAiReview;
    use WithPagination;

    public const FILTERS = ['pending', 'approved', 'declined', 'revoked'];

    #[Url]
    public string $filter = 'pending';

    #[Url]
    public string $search = '';

    #[Url(as: 'open')]
    public string $openReference = '';

    public string $reviewNote = '';

    /** Per-contributor override; empty string = use the site default. */
    public string $monthlyLimit = '';

    public function mount(): void
    {
        // Opened from an email link or after a page refresh.
        if ($this->openReference !== '') {
            $this->open($this->openReference);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function open(string $reference): void
    {
        $application = ContributorApplication::where('reference', $reference)->first();

        $this->openReference = $application?->reference ?? '';
        $this->reviewNote = (string) $application?->review_note;
        $this->monthlyLimit = $application?->monthly_limit !== null ? (string) $application->monthly_limit : '';
        $this->loadAiReview($application);
        $this->resetValidation();
    }

    public function close(): void
    {
        $this->openReference = '';
        $this->aiReview = [];
    }

    /** Screens the open application against config('contributors.policy') (see RunsAiReview). */
    protected function performAiReview(SubmissionReviewService $reviewer): array
    {
        $application = $this->current();

        return [$application, $reviewer->reviewApplication($application)];
    }

    public function approve(): void
    {
        $this->validateReview();
        $application = $this->current();

        if (! in_array($application->status, ['pending', 'declined', 'revoked'], true)) {
            return;
        }

        $application->forceFill([
            'status' => 'approved',
            'monthly_limit' => $this->limitOverride(),
            'review_note' => $this->reviewNote ?: null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        // Seed the public author bio from the application if they have none.
        $user = $application->user;
        if ($user && blank($user->bio)) {
            $user->forceFill(['bio' => $application->bio])->save();
        }
        $user?->ensureUsername(); // slug for their public /contributors/{username} page

        activity()->performedOn($application)->log("Approved contributor application {$application->reference}");
        $this->notify($application, 'approved', 'Approved.');
    }

    public function decline(): void
    {
        $this->validateReview();
        $application = $this->current();

        if ($application->status !== 'pending') {
            return;
        }

        $application->forceFill([
            'status' => 'declined',
            'review_note' => $this->reviewNote ?: null,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        activity()->performedOn($application)->log("Declined contributor application {$application->reference}");
        $this->notify($application, 'declined', 'Declined.');
        $this->openReference = '';
    }

    /** Ends contributor access. Already-submitted articles stay in the queue. */
    public function revoke(): void
    {
        $application = $this->current();

        if ($application->status !== 'approved') {
            return;
        }

        $application->forceFill([
            'status' => 'revoked',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ])->save();

        activity()->performedOn($application)->log("Revoked contributor {$application->reference}");
        session()->flash('success', "Contributor access removed for {$application->user?->name}.");
    }

    public function saveLimit(): void
    {
        $this->validateReview();
        $application = $this->current();

        $application->forceFill(['monthly_limit' => $this->limitOverride()])->save();

        activity()->performedOn($application)->log("Set contributor {$application->reference} monthly limit to ".($application->monthly_limit ?? 'default'));
        session()->flash('success', "{$application->user?->name} can now submit {$application->monthlyLimit()} articles a month.");
    }

    private function validateReview(): void
    {
        $this->validate([
            'reviewNote' => ['nullable', 'string', 'max:2000'],
            'monthlyLimit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [], ['monthlyLimit' => 'monthly limit']);
    }

    private function limitOverride(): ?int
    {
        return $this->monthlyLimit === '' ? null : (int) $this->monthlyLimit;
    }

    private function notify(ContributorApplication $application, string $type, string $done): void
    {
        try {
            Mail::to($application->user->email)->send(new ContributorApplicationMail($application, $type));
            session()->flash('success', "{$done} {$application->user->name} was emailed.");
        } catch (\Throwable $e) {
            Log::error("Contributor application {$type} email failed", ['reference' => $application->reference, 'error' => $e->getMessage()]);
            session()->flash('error', "{$done} But the email to the applicant failed to send.");
        }
    }

    protected function current(): ContributorApplication
    {
        return ContributorApplication::with('user')->where('reference', $this->openReference)->firstOrFail();
    }

    public function render(): View
    {
        $counts = collect(self::FILTERS)->mapWithKeys(fn ($status) => [$status => ContributorApplication::where('status', $status)->count()]);
        $counts['all'] = ContributorApplication::count();

        $applications = ContributorApplication::query()
            ->with('user')
            ->when(in_array($this->filter, self::FILTERS, true), fn ($q) => $q->where('status', $this->filter))
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($q) => $q->where('reference', 'like', $term)
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->latest()
            ->paginate(20);

        $selected = $this->openReference !== ''
            ? ContributorApplication::with(['user', 'reviewer'])->where('reference', $this->openReference)->first()
            : null;

        return view('livewire.admin.contributor-applications', [
            'applications' => $applications,
            'counts' => $counts,
            'selected' => $selected,
            'defaultLimit' => ContributorApplication::defaultMonthlyLimit(),
            'submissionCount' => $selected?->user?->creatorSubmissions()->whereNull('creator_id')->count() ?? 0,
            'previousApplications' => $selected
                ? ContributorApplication::where('user_id', $selected->user_id)->where('id', '!=', $selected->id)->count()
                : 0,
        ]);
    }
}
