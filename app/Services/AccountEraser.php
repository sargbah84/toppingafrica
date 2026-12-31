<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Creator;
use App\Models\CreatorSubmission;
use App\Models\TechProduct;
use App\Models\TechProductClaim;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Deletes an account, for its owner or from the admin users page: personal details go for good and
 * the email address can sign up again. The emptied row stays (soft-deleted)
 * because hard-deleting it would cascade to the user's published posts, which
 * are kept and credited to a generic author (see Post::byline). Orders are
 * kept as payment records.
 */
final class AccountEraser
{
    public function erase(User $user): void
    {
        $creatorIds = $user->claimedCreators()->pluck('id');

        DB::transaction(function () use ($user, $creatorIds) {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('request_logs')->where('user_id', $user->id)->update(['user_id' => null, 'ip_address' => null, 'user_agent' => null]);
            DB::table('comments')->where('user_id', $user->id)->update(['ip_address' => null]);
            DB::table('creator_follows')->where('user_id', $user->id)->delete();

            // Their creator pages come down; an editor decides whether to delete or relist them.
            DB::table('creators')->whereIn('id', $creatorIds)->update([
                'user_id' => null,
                'status' => 'pending',
                'pending_claim_edit' => false,
                'contact_email' => null,
                'claimed_by_email' => null,
                'claimed_at' => null,
                'claim_token' => null,
                'claim_token_expires_at' => null,
            ]);
            TechProduct::where('user_id', $user->id)->update(['user_id' => null]);
            TechProductClaim::where('user_id', $user->id)->delete();

            $user->contributorApplications()->get()->each->delete();
            $user->creatorSubmissions()->whereNotNull('post_id')->update(['notes' => null]);

            // The activity log keeps old names and emails, and the address of each login.
            Activity::where('log_name', 'auth')->where('causer_type', $user->getMorphClass())->where('causer_id', $user->id)->update(['properties' => null]);
            Activity::where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)->update(['properties' => null]);
            Activity::where('subject_type', (new Creator)->getMorphClass())->whereIn('subject_id', $creatorIds)
                ->where('properties', 'like', '%contact_email%')->get()
                ->each(function (Activity $activity) {
                    $properties = $activity->properties->toArray();
                    unset($properties['attributes']['contact_email'], $properties['old']['contact_email']);
                    $activity->update(['properties' => $properties]);
                });

            $user->roles()->detach();
            $user->forceFill([
                'name' => User::DELETED_NAME,
                'email' => "deleted-{$user->id}@deleted.invalid",
                'email_verified_at' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'provider' => null,
                'provider_id' => null,
                'username' => null,
                'avatar' => null,
                'bio' => null,
                'website' => null,
                'social_links' => null,
                'country_code' => null,
                'last_seen_at' => null,
            ])->saveQuietly(); // quietly: logging the change would record the old details
            $user->delete();
        });

        // Files can't be rolled back, so they go last. Unpublished submissions carry images too.
        $user->clearMediaCollection('avatar');
        CreatorSubmission::where('user_id', $user->id)->whereNull('post_id')->get()->each->delete();
    }
}
