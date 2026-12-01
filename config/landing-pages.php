<?php

/*
|--------------------------------------------------------------------------
| SEO landing pages
|--------------------------------------------------------------------------
|
| Marketing pages served at /{slug} (registered in routes/web.php before
| the post catch-all) and rendered by resources/views/landing/show.blade.php.
| Each one is listed in the footer and the sitemap automatically.
|
| A CTA links by "route" (route name), "landing" (another key in this
| file) or "template" (a CMS page template, via template_url()).
| Copy must stay true to how the product works — the free-submission
| numbers are pulled from config/creator-submissions.php at render time
| via the :limit / :max_links / :min_words / :max_words placeholders.
|
*/

return [

    'creator-profile' => [
        'nav_label' => 'Free creator profile',
        'meta_title' => 'Free Creator Profile for African Creators & Influencers',
        'meta_description' => 'Create a free, verified creator profile on Topping Africa. Get a press-ready page, a QR card, followers, an automatic feed of articles that mention you and free article submissions.',
        'keywords' => 'African creator profile, influencer profile page, creator media kit, African influencers, link in bio for creators, Topping Africa creators',
        'eyebrow' => 'For creators',
        'heading' => 'Your free creator profile on Topping Africa',
        'intro' => 'One home on the web for your work — built for musicians, filmmakers, influencers, founders and artists across Africa and the diaspora. Free to create, easy to share, and found by people searching for you.',
        'primary_cta' => ['label' => 'Create your free profile', 'route' => 'creators.submit'],
        'secondary_cta' => ['label' => 'Browse creators', 'route' => 'creators.index'],
        'benefits_heading' => 'Why creators set up a page with us',
        'benefits' => [
            ['Be found on Google', 'Your profile is a fast, search-optimised page with your name, bio, category and country — the page people land on when they search for you.'],
            ['A verified badge', 'Claim your profile and it shows as Verified, so fans, brands and journalists know they are looking at the real you.'],
            ['Every article in one place', 'When Topping Africa writes about you, the story is added to your profile automatically. Your press coverage builds up with no effort.'],
            ['Free article submissions', 'Creators with a live page can send us :limit free articles or press releases every month. Our editors review and publish them.'],
            ['All your links, one page', 'Instagram, TikTok, YouTube, Spotify, X and your website, together. Use it as your link in bio or in a media kit.'],
            ['A shareable QR card', 'Download a branded QR card that opens your profile when scanned. Put it on posters, merch, flyers and event screens.'],
            ['Followers who get your news', 'Readers can follow you on Topping Africa and come back to your profile whenever you have something new.'],
            ['See your reach', 'Your dashboard shows profile views and followers, so you know the page is working for you.'],
        ],
        'steps_heading' => 'Up and running in minutes',
        'steps' => [
            ['1', 'Sign up free', 'Create a Topping Africa account and verify your email.'],
            ['2', 'Add your details', 'Your name, photo, bio, category, country and social links.'],
            ['3', 'We review it', 'An editor checks the profile before it goes live, to keep the directory trustworthy.'],
            ['4', 'Share it', 'Add the link to your bio, download your QR card and start submitting stories.'],
        ],
        'callout' => [
            'heading' => 'Already featured on Topping Africa?',
            'body' => 'You may already have a profile. Search the creators directory for your name and use "Claim this profile" on your page — no need to start from scratch.',
            'cta' => ['label' => 'Find my profile', 'route' => 'creators.index'],
        ],
        'faqs' => [
            ['Is the creator profile really free?', 'Yes. Creating, claiming and keeping a creator profile costs nothing. Paid promotion packages are optional, for creators who want featured or homepage placement.'],
            ['Who can create a creator profile?', 'Musicians, filmmakers, influencers, content creators, artists, writers, founders and other public creators who are African or part of the African diaspora.'],
            ['How long does it take for my profile to go live?', 'Our editors review every new profile before it is published. You can follow its status from your dashboard.'],
            ['There is already a profile about me. What do I do?', 'Open your profile, choose "Claim this profile" and follow the steps. Once claimed it shows as Verified and you can edit it from your dashboard.'],
            ['What does a profile let me publish?', 'Creators with a live page can submit up to :limit articles or press releases a month for free. Each one is reviewed by an editor before it is published.'],
            ['Can I use my profile as a link in bio?', 'Yes. It brings your social accounts, website and press coverage together on one page, and it comes with a QR card you can download.'],
        ],
        'related' => ['free-press-release', 'write-for-us'],
    ],

    'free-press-release' => [
        'nav_label' => 'Free press release',
        'meta_title' => 'Free Press Release Distribution for African Creators & Startups',
        'meta_description' => 'Publish your press release free on Topping Africa. Creators with a live profile get :limit free, editor-reviewed press releases or articles a month — new music, launches, events and milestones.',
        'keywords' => 'free press release, free press release distribution Africa, submit press release free, African music press release, startup press release Africa, publish press release online free',
        'eyebrow' => 'Free press release',
        'heading' => 'Publish your press release on Topping Africa — free',
        'intro' => 'Launching a song, film, product, event or startup milestone? Creators with a live Topping Africa profile can publish :limit press releases or articles every month at no cost, reviewed and published by our editors.',
        'primary_cta' => ['label' => 'Submit a press release', 'route' => 'creator-submissions.create'],
        'secondary_cta' => ['label' => 'Get a creator profile first', 'landing' => 'creator-profile'],
        'benefits_heading' => 'What you get',
        'benefits' => [
            ['Published on a real news site', 'Your release goes out as a story on Topping Africa, read by people following African culture, tech and business.'],
            ['Reviewed by editors', 'An editor checks every release for accuracy and readability before it goes live, so it reads like news, not an ad.'],
            ['Linked to your profile', 'Each published release is added to your creator profile, building a record of your press coverage.'],
            ['Links to your work', 'Include up to :max_links links to your music, website, tickets or store.'],
            ['Images included', 'Add photos to your release so it looks right when it is shared on social media.'],
            ['Permanent', 'Published releases stay on Topping Africa. Share the link in pitches, media kits and grant applications.'],
        ],
        'steps_heading' => 'How it works',
        'steps' => [
            ['1', 'Have a live profile', 'Free press releases are for creators with a published creator profile. It takes a few minutes to set one up.'],
            ['2', 'Write your release', 'Between :min_words and :max_words words, with a clear headline, the news itself and who it is about.'],
            ['3', 'Submit from your dashboard', 'Add your links and images, then send it to our editors.'],
            ['4', 'We publish it', 'Once approved it goes live and appears on your profile. You can follow its status in your dashboard.'],
        ],
        'callout' => [
            'heading' => 'Need more reach or a faster turnaround?',
            'body' => 'Sponsored articles let you publish more often, and our promotion packages add homepage placement and sharing on our social channels.',
            'cta' => ['label' => 'See promotion options', 'template' => 'promote'],
        ],
        'faqs' => [
            ['Is press release distribution on Topping Africa really free?', 'Yes, for creators with a live creator profile. You can publish up to :limit press releases or articles each calendar month at no cost.'],
            ['What kinds of press releases do you accept?', 'News about creators, startups and innovation across Africa and the diaspora: new music and videos, films, product launches, events, funding rounds, awards and partnerships.'],
            ['Is every press release published?', 'Every release is reviewed by an editor first. We may edit it for clarity or decline it if it is not news, is misleading, or is mainly an advert.'],
            ['Are the links in a free press release followed?', 'Links in free submissions carry rel="ugc nofollow", in line with search engine guidelines for user-submitted content.'],
            ['How long should my press release be?', 'Between :min_words and :max_words words. Lead with the news, then add context, a quote and how readers can find out more.'],
            ['What if I need more than :limit releases a month?', 'You can publish more with a sponsored article, or choose a promotion package for homepage placement and social sharing.'],
        ],
        'related' => ['creator-profile', 'write-for-us'],
    ],

    'write-for-us' => [
        'nav_label' => 'Write for us',
        'meta_title' => 'Write for Us: Submit an Article on African Creators, Tech & Culture',
        'meta_description' => 'Want to write for Topping Africa? Submit articles about African creators, startups, tech, music and culture. Free for creators with a profile; sponsored options for brands.',
        'keywords' => 'write for us Africa, guest post Africa, submit article African tech, African culture blog write for us, contribute to Topping Africa',
        'eyebrow' => 'Write for us',
        'heading' => 'Write for Topping Africa',
        'intro' => 'We publish stories about the creators, founders and ideas moving Africa forward. If you have news, insight or a story worth telling, there is a way to get it in front of our readers.',
        'primary_cta' => ['label' => 'Start writing', 'route' => 'creator-submissions.create'],
        'secondary_cta' => ['label' => 'Read our latest stories', 'route' => 'home'],
        'benefits_heading' => 'What we publish',
        'benefits' => [
            ['Creators & influencers', 'New releases, projects, milestones and the stories behind the people shaping African culture online.'],
            ['Tech & startups', 'Launches, funding, products and the founders building across the continent.'],
            ['Music, film & the arts', 'Releases, festivals, exhibitions, books and behind-the-scenes features.'],
            ['Innovation & impact', 'Positive stories of people solving real problems in health, education, agriculture and the environment.'],
            ['Business & careers', 'Practical insight for African entrepreneurs, freelancers and young professionals.'],
            ['Lifestyle & travel', 'Fashion, food, travel and the culture of African cities and the diaspora.'],
        ],
        'steps_heading' => 'Two ways to contribute',
        'steps' => [
            ['A', 'Creators — free', 'With a live creator profile you can submit :limit articles or press releases a month for free, each reviewed by our editors.'],
            ['B', 'Brands & agencies — sponsored', 'Bring a finished article with a link to your site. Our editors review it first, and you only pay once it is approved.'],
            ['✓', 'Our guidelines', 'Original, accurate and relevant to Africa or the diaspora. No spam, no copied content, and no material that is mainly an advert.'],
            ['✎', 'Editing', 'Editors may edit headlines and copy for clarity, style and accuracy before publishing.'],
        ],
        'callout' => [
            'heading' => 'Representing a brand or agency?',
            'body' => 'Sponsored articles are published with a link to your site, reviewed by our editors, and you only pay once your article is approved.',
            'cta' => ['label' => 'Submit a sponsored article', 'template' => 'promote', 'anchor' => '#sponsored'],
        ],
        'faqs' => [
            ['Do you accept guest posts?', 'Yes. Creators with a live profile can submit articles for free, and brands or agencies can submit sponsored articles. Every submission is reviewed by an editor.'],
            ['Is writing for Topping Africa free?', 'It is free for creators with a live creator profile, up to :limit submissions a month. Sponsored articles from brands and agencies are paid, and you only pay once approved.'],
            ['What topics do you cover?', 'African creators and influencers, tech and startups, music, film and the arts, business, innovation, lifestyle and travel. We focus on positive, forward-looking stories.'],
            ['How long should an article be?', 'Free submissions run from :min_words to :max_words words. Sponsored article lengths depend on the package you choose.'],
            ['Can I include links?', 'Free submissions can include up to :max_links links, which carry rel="ugc nofollow". Sponsored articles include a link to your site as part of the package.'],
            ['Do you accept content that has been published elsewhere?', 'We prefer original articles written for Topping Africa. If your piece has appeared elsewhere, say so in the notes when you submit it.'],
        ],
        'related' => ['creator-profile', 'free-press-release'],
    ],

];
