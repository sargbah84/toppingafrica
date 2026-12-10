<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Blog\SubmissionReviewService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * "Review with AI" for an admin review panel (see <x-admin.ai-review>).
 * The result is advisory; a suggested note is copied into $reviewNote
 * (or the property aiReviewNoteField() names).
 */
trait RunsAiReview
{
    /** Last AI policy review of the open item, or ['error' => ...]. */
    public array $aiReview = [];

    /** @return array{0: Model, 1: array} the reviewed record and the review */
    abstract protected function performAiReview(SubmissionReviewService $reviewer): array;

    public function runAiReview(SubmissionReviewService $reviewer): void
    {
        try {
            [$subject, $this->aiReview] = $this->performAiReview($reviewer);
        } catch (\Throwable $e) {
            Log::error('AI review failed', ['component' => static::class, 'error' => $e->getMessage()]);
            $this->aiReview = ['error' => 'AI review failed: '.$e->getMessage()];

            return;
        }

        if (filled($this->aiReview['note'])) {
            $this->{$this->aiReviewNoteField()} = $this->aiReview['note'];
        }

        activity()->performedOn($subject)->log('AI-reviewed '.($subject->reference ?? $subject->name).": {$this->aiReview['verdict']}");
    }

    /** The component property the suggested note is copied into. */
    protected function aiReviewNoteField(): string
    {
        return 'reviewNote';
    }
}
