<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An address a creator page used to have, before a rename or a merge. */
class CreatorRedirect extends Model
{
    protected $fillable = ['slug', 'creator_id'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }
}
