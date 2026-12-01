<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Public contributor bio page: who they are plus a grid of their published
 * articles. Bylines on contributor articles link here.
 */
class ContributorProfileController extends Controller
{
    public function show(string $username): View
    {
        $contributor = User::where('username', $username)->firstOrFail();

        abort_unless($contributor->hasContributorProfile(), 404);

        $application = $contributor->approvedContributorApplication()
            ?? $contributor->latestContributorApplication();

        $posts = $contributor->posts()
            ->published()
            ->with(['author', 'categories'])
            ->latest('published_at')
            ->paginate(12);

        $bio = $contributor->bio ?: $application?->bio;
        $url = route('contributors.show', $contributor->username);

        $links = collect([
            'website' => $contributor->website ?: $application?->website_url,
            'social' => $application?->social_url,
        ])->filter()->all();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            'url' => $url,
            'mainEntity' => array_filter([
                '@type' => 'Person',
                'name' => $contributor->name,
                'description' => $bio ? Str::limit($bio, 300) : null,
                'image' => $contributor->avatar_url,
                'url' => $url,
                'jobTitle' => 'Contributor',
                'worksFor' => ['@type' => 'Organization', 'name' => Setting::get('site_name', config('app.name'))],
                'sameAs' => array_values($links) ?: null,
            ]),
        ];

        return view('contributor.show', [
            'contributor' => $contributor,
            'application' => $application,
            'bio' => $bio,
            'links' => $links,
            'posts' => $posts,
            'schema' => $schema,
            'metaDescription' => $bio
                ? Str::limit($bio, 155)
                : "Articles by {$contributor->name}, a contributor at Topping Africa.",
        ]);
    }
}
