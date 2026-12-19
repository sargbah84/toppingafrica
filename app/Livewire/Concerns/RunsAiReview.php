<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Blog\SubmissionReviewService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * "Review with AI" for an admin review panel (see <x-admin.ai-review>).
 * The result is advisory; a suggested note is copied into $reviewNote
 * (or the property aiReviewNoteField() names). The latest result is stored
 * (see App\Models\Concerns\HasAiReview) and shown again on reopening.
 */
trait RunsAiReview
{
    /** Last AI policy review of the open item, plus 'reviewed_at', 'reviewer', 'outdated' and maybe 'error'. */
    public array $aiReview = [];

    /** @return array{0: Model, 1: array} the reviewed record and the review */
    abstract protected function performAiReview(SubmissionReviewService $reviewer): array;

    public function runAiReview(SubmissionReviewService $reviewer): void
    {
        try {
            [$subject, $result] = $this->performAiReview($reviewer);

            $subject->aiReview()->updateOrCreate([], [
                'user_id' => auth()->id(),
                'result' => $result,
                'fingerprint' => $subject->aiReviewFingerprint(),
                'reviewed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AI review failed', ['component' => static::class, 'error' => $e->getMessage()]);
            // Keep showing the previous review, if there is one.
            $this->aiReview = ['error' => 'AI review failed: '.$e->getMessage()] + $this->aiReview;

            return;
        }

        $this->showStoredAiReview($subject);

        if (filled($result['note'])) {
            $this->{$this->aiReviewNoteField()} = $result['note'];
        }

        activity()->performedOn($subject)->log('AI-reviewed '.($subject->reference ?? $subject->name).": {$result['verdict']}");
    }

    /**
     * Shows the stored review when an item is opened. Its suggested note goes
     * back into an empty note box, unless the item was edited or decided since.
     */
    protected function loadAiReview(?Model $subject): void
    {
        $this->aiReview = [];

        if (! $subject) {
            return;
        }

        $this->showStoredAiReview($subject);

        $field = $this->aiReviewNoteField();
        if ($this->aiReview && ! $this->aiReview['outdated'] && $subject->reviewed_at === null && blank($this->{$field})) {
            $this->{$field} = $this->aiReview['note'];
        }
    }

    private function showStoredAiReview(Model $subject): void
    {
        $review = $subject->aiReview()->with('user')->first();

        $this->aiReview = $review ? $review->result + [
            'reviewed_at' => $review->reviewed_at->toIso8601String(),
            'reviewer' => $review->user?->name,
            'outdated' => $review->fingerprint !== $subject->aiReviewFingerprint(),
        ] : [];
    }

    /** The component property the suggested note is copied into. */
    protected function aiReviewNoteField(): string
    {
        return 'reviewNote';
    }
}
