<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** The latest "Review with AI" result for a submission, application, order or creator profile. */
class AiReview extends Model
{
    protected $fillable = ['user_id', 'result', 'fingerprint', 'reviewed_at'];

    protected $casts = [
        'result' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
