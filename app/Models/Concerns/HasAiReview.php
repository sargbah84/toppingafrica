<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\AiReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\MediaLibrary\HasMedia;

/** Keeps the latest AI review of a record, and can tell when the record was edited since. */
trait HasAiReview
{
    public static function bootHasAiReview(): void
    {
        static::deleted(fn (Model $model) => $model->aiReview()->delete());
    }

    public function aiReview(): MorphOne
    {
        return $this->morphOne(AiReview::class, 'reviewable');
    }

    /** @return array<int, string> the submitted fields the AI reads */
    abstract protected function aiReviewedFields(): array;

    /** Changes when the submitted content, links or images change, but not on a status change. */
    public function aiReviewFingerprint(): string
    {
        $fresh = static::query()->findOrFail($this->getKey());

        return md5((string) json_encode([
            $fresh->only($this->aiReviewedFields()),
            method_exists($fresh, 'socialLinks') ? $fresh->socialLinks()->orderBy('id')->get(['platform', 'url', 'handle'])->toArray() : [],
            $fresh instanceof HasMedia ? $fresh->media()->orderBy('id')->pluck('id')->all() : [],
        ]));
    }
}
