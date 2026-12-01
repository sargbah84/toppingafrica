<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Creator;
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
    private const FILLABLE_IF_BLANK = ['bio', 'contact_email', 'follower_count', 'follower_platform', 'profile_image_url'];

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
            'avatar' => ! $into->hasMedia('profile_image') && $from->hasMedia('profile_image'),
            'user_account' => $into->user_id === null && $from->user_id !== null,
        ];
    }

    /**
     * @return array<string, int|string|bool> what was moved
     */
    public function merge(Creator $from, Creator $into): array
    {
        $summary = $this->preview($from, $into);

        DB::transaction(function () use ($from, $into): void {
            $into->posts()->syncWithoutDetaching($from->posts()->pluck('posts.id')->all());
            $into->followers()->syncWithoutDetaching($from->followers()->pluck('users.id')->all());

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

            if (! $into->hasMedia('profile_image') && ($media = $from->getFirstMedia('profile_image'))) {
                $media->move($into, 'profile_image');
            }

            $from->delete(); // cascades whatever wasn't moved (duplicate links, etc.)
        });

        app(CreatorDuplicateFinder::class)->forget();

        return $summary;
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
