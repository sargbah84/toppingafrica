<?php

declare(strict_types=1);

namespace App\Models;

use App\Mail\TechProductClaimMail;
use App\Services\TechProductDiscovery;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Someone asking to manage their product's showcase page. */
class TechProductClaim extends Model
{
    protected $fillable = ['tech_product_id', 'user_id', 'role', 'proof', 'status', 'review_note', 'reviewed_by', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(TechProduct::class, 'tech_product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True when the claimant's verified email is on the product's own domain (jane@foo.com for foo.com or app.foo.com). */
    public static function emailMatchesWebsite(User $user, TechProduct $product): bool
    {
        $host = TechProductDiscovery::host($product->website_url);
        $domain = Str::lower(Str::after($user->email, '@'));

        return $user->hasVerifiedEmail()
            && $host !== null
            && str_contains($domain, '.')
            && ($host === $domain || str_ends_with($host, '.'.$domain));
    }

    /**
     * Hands the product to the claimant and closes competing claims.
     * Returns false when somebody else already owns it or the claim was already handled.
     */
    public function approve(?int $reviewerId = null): bool
    {
        $rivals = static::with(['product', 'user'])->where('tech_product_id', $this->tech_product_id)
            ->where('status', 'pending')->whereKeyNot($this->id)->get();

        $approved = DB::transaction(function () use ($reviewerId): bool {
            $product = TechProduct::lockForUpdate()->findOrFail($this->tech_product_id);

            if ($product->user_id !== null || $this->fresh()?->status !== 'pending') {
                return false;
            }

            $product->update(['user_id' => $this->user_id]);
            $this->update(['status' => 'approved', 'reviewed_by' => $reviewerId, 'reviewed_at' => now()]);
            static::where('tech_product_id', $product->id)->where('status', 'pending')->update([
                'status' => 'declined',
                'review_note' => 'This product is now managed by another verified account.',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            return true;
        });

        foreach ($approved ? $rivals : [] as $rival) {
            try {
                Mail::to($rival->user->email)->send(new TechProductClaimMail($rival->refresh(), 'declined'));
            } catch (\Throwable $e) {
                Log::error('Tech product claim email failed', ['claim' => $rival->id, 'error' => $e->getMessage()]);
            }
        }

        return $approved;
    }
}
