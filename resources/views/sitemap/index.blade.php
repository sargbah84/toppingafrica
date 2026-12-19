<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    {{-- Homepage --}}
    <url>
        <loc>{{ config('app.url') }}</loc>
        <lastmod>{{ now()->toIso8601String() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>

    {{-- Contributor bio pages --}}
    @foreach($contributors as $contributor)
    <url>
        <loc>{{ $contributor->contributorProfileUrl() }}</loc>
        <changefreq>weekly</changefreq>
        <priority>0.5</priority>
    </url>
    @endforeach

    {{-- SEO landing pages --}}
    @foreach(array_keys(config('landing-pages', [])) as $landingSlug)
    <url>
        <loc>{{ route('landing.'.$landingSlug) }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- CMS pages (listing sections refresh daily; static pages rarely change) --}}
    @foreach($pages as $page)
    <url>
        <loc>{{ url('/'.$page->slug) }}</loc>
        <lastmod>{{ $page->updated_at->toIso8601String() }}</lastmod>
        <changefreq>{{ $page->isDynamicTemplate() ? 'daily' : 'monthly' }}</changefreq>
        <priority>{{ $page->isDynamicTemplate() ? '0.8' : '0.5' }}</priority>
    </url>
    @endforeach

    {{-- Tech showcase products --}}
    @foreach($techProducts as $product)
    <url>
        <loc>{{ route('tech.show', $product->slug) }}</loc>
        <lastmod>{{ $product->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach

    {{-- Blog Posts --}}
    @foreach($posts as $post)
    <url>
        <loc>{{ route('blog.show', $post->slug) }}</loc>
        <lastmod>{{ $post->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- Categories --}}
    @foreach($categories as $category)
    <url>
        <loc>{{ route('blog.category', $category->slug) }}</loc>
        <lastmod>{{ $category->updated_at->toIso8601String() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.6</priority>
    </url>
    @endforeach

    {{-- Tags --}}
    @foreach($tags as $tag)
    <url>
        <loc>{{ route('blog.tag', $tag->slug) }}</loc>
        <lastmod>{{ $tag->updated_at->toIso8601String() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.4</priority>
    </url>
    @endforeach
</urlset>
