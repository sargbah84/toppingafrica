<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ContributorApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Renders the SEO landing pages defined in config/landing-pages.php.
 */
final class LandingPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $slug = (string) $request->route('landing');
        $page = config("landing-pages.{$slug}");

        abort_unless(is_array($page), 404);

        $page = $this->fillPlaceholders($page);

        foreach (['primary_cta', 'secondary_cta'] as $key) {
            $page[$key]['href'] = $this->ctaUrl($page[$key]);
        }
        $page['callout']['cta']['href'] = $this->ctaUrl($page['callout']['cta']);

        $related = collect($page['related'] ?? [])
            ->filter(fn (string $key) => config("landing-pages.{$key}"))
            ->map(fn (string $key) => [
                'label' => config("landing-pages.{$key}.heading"),
                'description' => $this->fillPlaceholders(['t' => config("landing-pages.{$key}.meta_description")])['t'],
                'href' => route("landing.{$key}"),
            ])
            ->values();

        $contributors = $slug === 'contributors' ? $this->contributors() : collect();

        return view('landing.show', compact('page', 'slug', 'related', 'contributors'));
    }

    /**
     * Approved contributors for the "Our contributors" list, most published first.
     */
    private function contributors(): Collection
    {
        return User::query()
            ->where('is_staff', false)
            ->where('is_super_admin', false)
            ->whereHas('contributorApplications', fn ($q) => $q->where('status', 'approved'))
            ->with(['media', 'contributorApplications' => fn ($q) => $q->where('status', 'approved')->latest('id')])
            ->withCount(['posts as published_posts_count' => fn ($q) => $q->published()])
            ->orderByDesc('published_posts_count')
            ->orderBy('name')
            ->limit(24)
            ->get()
            ->each(fn (User $user) => $user->ensureUsername());
    }

    /**
     * Swap :limit-style placeholders for the live free-submission settings so
     * the marketing copy can never drift from what the product enforces.
     */
    private function fillPlaceholders(array $data): array
    {
        $replace = [
            ':contributor_limit' => (string) ContributorApplication::defaultMonthlyLimit(),
            ':limit' => (string) config('creator-submissions.monthly_limit'),
            ':max_links' => (string) config('creator-submissions.max_links'),
            ':min_words' => number_format((int) config('creator-submissions.min_words')),
            ':max_words' => number_format((int) config('creator-submissions.max_words')),
        ];

        array_walk_recursive($data, function (mixed &$value) use ($replace): void {
            if (is_string($value)) {
                $value = strtr($value, $replace);
            }
        });

        return $data;
    }

    private function ctaUrl(array $cta): string
    {
        $url = match (true) {
            isset($cta['route']) => route($cta['route']),
            isset($cta['landing']) => route("landing.{$cta['landing']}"),
            isset($cta['template']) => template_url($cta['template']),
            default => url('/'),
        };

        return $url.($cta['anchor'] ?? '');
    }
}
