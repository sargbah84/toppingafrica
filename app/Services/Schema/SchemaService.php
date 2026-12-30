<?php

declare(strict_types=1);

namespace App\Services\Schema;

use App\Models\Post;
use App\Models\Setting;

final class SchemaService
{
    private function siteName(): string
    {
        return Setting::get('site_name', config('app.name'));
    }

    public function organization(): array
    {
        $siteName = $this->siteName();
        $siteUrl = config('app.url');

        $socialProfiles = collect([
            Setting::get('social_facebook'),
            Setting::get('social_twitter'),
            Setting::get('social_instagram'),
            Setting::get('social_youtube'),
            Setting::get('social_linkedin'),
            Setting::get('social_tiktok'),
        ])->filter()->values()->toArray();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $siteUrl.'/#organization',
            'name' => $siteName,
            'legalName' => $siteName,
            'url' => $siteUrl,
            'logo' => $siteUrl.'/img/topping-africa-logo.png',
            'description' => Setting::get('site_description', $siteName),
            'foundingDate' => config('schema.organization.founding_date', '2024'),
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'email' => Setting::get('contact_email', config('schema.organization.contact_email')),
                'contactType' => 'customer support',
            ],
            'sameAs' => $socialProfiles,
        ];
    }

    public function website(): array
    {
        $siteName = $this->siteName();
        $siteUrl = config('app.url');

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $siteUrl.'/#website',
            'name' => $siteName,
            'alternateName' => $siteName,
            'url' => $siteUrl,
            'publisher' => ['@id' => $siteUrl.'/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $siteUrl.'/search?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * The homepage as a CollectionPage, dated by the newest published post so
     * crawlers and answer engines can tell the front page is current.
     *
     * @return array<string, mixed>
     */
    public function homePage(string $name, string $description): array
    {
        $siteUrl = config('app.url');
        $latest = Post::published()->latest('updated_at')->first(['id', 'updated_at']);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $siteUrl.'/#webpage',
            'url' => $siteUrl,
            'name' => $name,
            'description' => $description,
            'isPartOf' => ['@id' => $siteUrl.'/#website'],
            'about' => ['@id' => $siteUrl.'/#organization'],
            'dateModified' => $latest?->updated_at?->toIso8601String(),
            'inLanguage' => 'en',
        ]);
    }

    public function article(Post $post): array
    {
        $siteName = $this->siteName();
        $siteUrl = config('app.url');

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->meta_title ?? $post->title,
            'description' => $post->meta_description ?? $post->excerpt,
            'url' => route('blog.show', $post->slug),
            'datePublished' => ($post->published_at ?? $post->created_at)->toIso8601String(),
            'dateModified' => $post->updated_at->toIso8601String(),
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => route('blog.show', $post->slug),
            ],
            'publisher' => [
                '@type' => 'Organization',
                '@id' => $siteUrl.'/#organization',
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $siteUrl.'/img/topping-africa-logo.png',
                ],
                'url' => $siteUrl,
            ],
        ];

        if ($byline = $post->byline) {
            $schema['author'] = array_filter([
                // "Staff" stands for the publication, not a person.
                '@type' => $byline['name'] === 'Staff' ? 'Organization' : 'Person',
                'name' => $byline['name'] === 'Staff' ? $siteName : $byline['name'],
                'url' => $byline['name'] === 'Staff' ? $siteUrl : $byline['url'],
            ]);
        }

        if ($post->featured_image_url) {
            $schema['image'] = [
                '@type' => 'ImageObject',
                'url' => $post->featured_image_url,
            ];
        }

        if ($post->tags && $post->tags->isNotEmpty()) {
            $schema['keywords'] = $post->tags->pluck('name')->implode(', ');
        }

        if ($post->categories && $post->categories->isNotEmpty()) {
            $schema['articleSection'] = $post->categories->first()->name;
        }

        $schema['wordCount'] = str_word_count(strip_tags((string) $post->content));

        return $schema;
    }

    /**
     * Generate NewsArticle schema variant for news content.
     *
     * @return array<string, mixed>
     */
    public function newsArticle(Post $post): array
    {
        $schema = $this->article($post);
        $schema['@type'] = 'NewsArticle';

        return $schema;
    }

    /**
     * Generate BreadcrumbList schema.
     *
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbList(array $items): array
    {
        $listItems = [];
        foreach ($items as $index => $item) {
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $faqs  [question, answer] pairs
     */
    public function faqPage(array $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq[0],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq[1],
                ],
            ], $faqs),
        ];
    }
}
