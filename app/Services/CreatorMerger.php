<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Creator;
use App\Models\CreatorRedirect;
use Illuminate\Support\Facades\DB;

/**
 * Folds a duplicate creator into the record we keep, then deletes the
 * duplicate. Everything that points at a creator moves over: post links,
 * social links (unless the kept record already has that platform),
 * followers, QR download stats, a claimed user account and the avatar.
 * Blank fields on the kept record are filled from the duplicate; anything
 * the kept record already has wins.
 */
final class CreatorMerger
{
    /** Fields copied from the duplicate only when blank on the kept record. */
    private const FILLABLE_IF_BLANK = ['bio', 'contact_email', 'follower_count', 'follower_platform'];

    /**
     * What a merge would do, without changing anything.
     *
     * @return array<string, int|string|bool>
     */
    public function preview(Creator $from, Creator $into): array
    {
        $this->guard($from, $into);

        $keptPlatforms = $into->socialLinks()->pluck('platform')->all();

        return [
            'posts' => $from->posts()->whereNotIn('posts.id', $into->posts()->pluck('posts.id'))->count(),
            'social_links' => $from->socialLinks()->whereNotIn('platform', $keptPlatforms)->count(),
            'followers' => $from->followers()->whereNotIn('users.id', $into->followers()->pluck('users.id'))->count(),
            'views' => $from->views()->count(),
            'avatar' => ! $into->hasMedia('profile_image') && $from->hasMedia('profile_image'),
            'user_account' => $into->user_id === null && $from->user_id !== null,
        ];
    }

    /**
     * @return array<string, int|string|bool> what was moved
     */
    public function merge(Creator $from, Creator $into, bool $photoFromDuplicate = false, bool $bioFromDuplicate = false): array
    {
        $summary = $this->preview($from, $into);

        DB::transaction(function () use ($from, $into, $photoFromDuplicate, $bioFromDuplicate): void {
            $into->posts()->syncWithoutDetaching($from->posts()->pluck('posts.id')->all());
            $into->followers()->syncWithoutDetaching($from->followers()->pluck('users.id')->all());

            // Page views are polymorphic (no FK), so they'd be orphaned on delete.
            self::moveViews($from->id, $into->id);

            if ($bioFromDuplicate && filled($from->bio)) {
                $into->bio = $from->bio;
            }
            // Photo: an uploaded file (media) or a plain URL column. Read the
            // raw column — the profile_image_url accessor returns the media URL.
            $fromHasPhoto = $from->hasMedia('profile_image') || filled($from->getRawOriginal('profile_image_url'));
            $intoHasPhoto = $into->hasMedia('profile_image') || filled($into->getRawOriginal('profile_image_url'));
            if ($fromHasPhoto && ($photoFromDuplicate || ! $intoHasPhoto)) {
                $into->clearMediaCollection('profile_image');
                foreach (['profile_image_url', 'profile_image_attribution', 'profile_image_license'] as $field) {
                    $into->{$field} = $from->getRawOriginal($field);
                }
            }

            $keptPlatforms = $into->socialLinks()->pluck('platform')->all();
            $from->socialLinks()->whereNotIn('platform', $keptPlatforms)->update(['creator_id' => $into->id]);

            DB::table('creator_qr_downloads')->where('creator_id', $from->id)->update(['creator_id' => $into->id]);

            foreach (self::FILLABLE_IF_BLANK as $field) {
                if (blank($into->{$field}) && filled($from->{$field})) {
                    $into->{$field} = $from->{$field};
                }
            }
            if (in_array($into->country, [null, '', 'Unknown'], true) && ! in_array($from->country, [null, '', 'Unknown'], true)) {
                $into->country = $from->country;
            }
            if ($into->user_id === null && $from->user_id !== null) {
                $into->user_id = $from->user_id;
                $from->user_id = null;
                $from->saveQuietly(); // free the user before the kept record takes it
            }
            $into->save();

            if ($fromHasPhoto && ($photoFromDuplicate || ! $intoHasPhoto) && ($media = $from->getFirstMedia('profile_image'))) {
                $media->move($into, 'profile_image');
            }

            // The duplicate's address, and any that already led to it, now lead to the kept page.
            CreatorRedirect::where('creator_id', $from->id)->update(['creator_id' => $into->id]);
            CreatorRedirect::updateOrCreate(['slug' => $from->slug], ['creator_id' => $into->id]);

            $from->delete(); // cascades whatever wasn't moved (duplicate links, etc.)
        });

        app(CreatorDuplicateFinder::class)->forget();

        return $summary;
    }

    /**
     * Re-point page views from one creator ID to another. Public so views
     * orphaned by merges made before this existed can be recovered.
     */
    public static function moveViews(int $fromId, int $intoId): int
    {
        return DB::table('views')
            ->where('viewable_type', Creator::class)
            ->where('viewable_id', $fromId)
            ->update(['viewable_id' => $intoId]);
    }

    private function guard(Creator $from, Creator $into): void
    {
        if ($from->is($into)) {
            throw new \InvalidArgumentException('Cannot merge a creator into itself.');
        }
        if ($from->user_id !== null && $into->user_id !== null && $from->user_id !== $into->user_id) {
            throw new \InvalidArgumentException('Both creators are claimed by different user accounts; resolve the claim manually.');
        }
    }
}
