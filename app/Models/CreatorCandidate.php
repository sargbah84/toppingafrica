<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Blog\CreatorDiscoveryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * A name from an external post that failed web verification, waiting for an
 * editor to add it as a creator or dismiss it. One row per slug; repeat
 * mentions accumulate post IDs. Dismissed names stay dismissed.
 *
 * @property array<int, int>|null $post_ids
 */
class CreatorCandidate extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'country', 'known_for', 'post_ids', 'mention_count', 'status'];

    protected function casts(): array
    {
        return ['post_ids' => 'array'];
    }

    /**
     * Record (or add a mention to) a rejected name.
     *
     * @param  array{name: string, category?: ?string, country?: ?string, known_for?: ?string}  $row
     */
    public static function record(array $row, int $postId): void
    {
        $name = CreatorDiscoveryService::primaryName($row['name']);
        $slug = Str::slug($name);
        if ($slug === '') {
            return;
        }

        try {
            $candidate = static::firstOrNew(['slug' => $slug]);

            if (! $candidate->exists) {
                $candidate->fill([
                    'name' => mb_substr($name, 0, 255),
                    'category' => self::clip($row['category'] ?? null, 100),
                    'country' => self::clip($row['country'] ?? null, 100),
                    'known_for' => self::clip($row['known_for'] ?? null, 120),
                    'post_ids' => [$postId],
                    'mention_count' => 1,
                    'status' => 'pending',
                ])->save();

                return;
            }

            $postIds = $candidate->post_ids ?? [];
            if (in_array($postId, $postIds, true)) {
                return; // same post re-processed (e.g. an update) — not a new mention
            }

            $candidate->update([
                'post_ids' => [...$postIds, $postId],
                'mention_count' => $candidate->mention_count + 1,
                'known_for' => $candidate->known_for ?? self::clip($row['known_for'] ?? null, 120),
            ]);
        } catch (Throwable $e) {
            // Concurrent jobs racing on the unique slug — the other one won.
            report($e);
        }
    }

    /**
     * Remember that this name must not be auto-created again — used when an
     * editor deletes a creator. Shows under Rejected Names → Show dismissed,
     * where it can be restored.
     */
    public static function dismissName(string $name): void
    {
        $name = CreatorDiscoveryService::primaryName($name);
        $slug = Str::slug($name);
        if ($slug === '') {
            return;
        }

        $candidate = static::firstOrNew(['slug' => $slug]);
        $candidate->name ??= mb_substr($name, 0, 255);
        $candidate->post_ids ??= [];
        $candidate->status = 'dismissed';
        $candidate->save();
    }

    public static function isDismissed(string $name): bool
    {
        $slug = Str::slug(CreatorDiscoveryService::primaryName($name));

        return $slug !== '' && static::where('slug', $slug)->where('status', 'dismissed')->exists();
    }

    /** @return Collection<int, Post> */
    public function posts(): Collection
    {
        return Post::whereIn('id', $this->post_ids ?? [])->get(['id', 'title', 'slug']);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    private static function clip(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
