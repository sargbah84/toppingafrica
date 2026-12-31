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
| via the :limit / :max_links / :min_words / :max_words placeholders, and
| :contributor_limit from the contributor default (Admin -> Settings).
| Set 'in_footer' => false to leave a page out of the footer link list.
|
*/

return [

    'creator-profile' => [
        'nav_label' => 'Free creator profile',
        'meta_title' => 'Free Creator Profile for African Creators & Influencers',
        'meta_description' => 'Create a free creator profile on Topping Africa: a page people can find, stats, free article submissions, and grants, brand deals and events to apply for.',
        'keywords' => 'African creator profile, influencer profile page, creator media kit, African influencers, link in bio for creators, Topping Africa creators',
        'eyebrow' => 'For creators',
        'heading' => 'Your free creator profile on Topping Africa',
        'intro' => 'One home on the web for your work — built for musicians, filmmakers, influencers, founders and artists across Africa and the diaspora. Free to create and easy to share, with a dashboard that shows how your page is doing and what you can apply for next.',
        'primary_cta' => ['label' => 'Create your free profile', 'route' => 'creators.submit'],
        'secondary_cta' => ['label' => 'Browse creators', 'route' => 'creators.index'],
        'benefits_heading' => 'Why creators set up a page with us',
        'benefits' => [
            ['Be found on Google', 'Your profile is a fast, search-optimised page with your name, bio, category and country — the page people land on when they search for you.'],
            ['A verified badge', 'Claim your profile and it shows as Verified, so fans, brands and journalists know they are looking at the real you.'],
            ['Every article in one place', 'When Topping Africa writes about you, the story is added to your profile automatically. Your press coverage builds up with no effort.'],
            ['Free article submissions', 'Creators with a live page can send us :limit free articles or releases every month. Our editors review and publish them.'],
            ['All your links, one page', 'Instagram, TikTok, YouTube, Spotify, X and your website, together. Use it as your link in bio or in a media kit.'],
            ['A shareable QR card', 'Download a branded QR card that opens your profile when scanned. Put it on posters, merch, flyers and event screens.'],
            ['Followers who get your news', 'Readers can follow you on Topping Africa and come back to your profile whenever you have something new.'],
            ['Opportunities to apply for', 'Your dashboard lists brand deals, grants, festivals and programs open to African creators, starting with the ones that fit your country and category. We check each one before adding it.'],
            ['Stats that tell you something', 'See your page views, visitors and new followers, where people come from, and which stories about you get the most views.'],
            ['Free perks', 'Find free tools for captions, scripts and channel checks, plus a partner program that pays commission. These come from Postigniter, which has the same owner as Topping Africa.'],
            ['Yours to update', 'Change your photo, bio and links from your dashboard whenever you like. Edits to a live page show right away.'],
            ['Boosts when you want more', 'Got a big release? Order a paid promotion, then follow its progress and results in your dashboard. It is always optional.'],
        ],
        'steps_heading' => 'Up and running in minutes',
        'steps' => [
            ['1', 'Sign up free', 'Create a Topping Africa account and verify your email.'],
            ['2', 'Add your details', 'Your name, photo, bio, category, country and social links.'],
            ['3', 'We review it', 'An editor checks the profile before it goes live, to keep the directory trustworthy.'],
            ['4', 'Share it', 'Add the link to your bio, download your QR card, then see what you can apply for in your dashboard.'],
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
            ['What does a profile let me publish?', 'Creators with a live page can submit up to :limit articles or releases a month for free. A release announces something new you have made, such as a song, film, product, book or event. Each one is reviewed by an editor before it is published.'],
            ['What kind of opportunities can I find?', 'Brand deals, grants and funding, festivals and events, and programs such as residencies and fellowships. Each listing shows who can apply, the deadline if there is one, and a link to apply. Other organisations run them, so they decide who is chosen. Never pay to apply.'],
            ['Can I see how my profile is doing?', 'Yes. The Stats page in your dashboard shows views, visitors, new followers, where your visitors come from and your most viewed stories. Your own visits are not counted.'],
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
            ['Permanent', 'Published releases stay on Topping Africa, listed on our Releases page. Share the link in pitches, media kits and grant applications.'],
        ],
        'steps_heading' => 'How it works',
        'steps' => [
            ['1', 'Have a live profile', 'Free press releases are for creators with a published creator profile. It takes a few minutes to set one up.'],
            ['2', 'Write your release', 'Between :min_words and :max_words words, with a clear headline, the news itself and who it is about.'],
            ['3', 'Submit from your dashboard', 'On Topping Africa a press release is simply called a Release. Choose that type, add your links and images, then send it to our editors.'],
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
        'primary_cta' => ['label' => 'Apply to be a contributor', 'route' => 'contributor.apply'],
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
        'steps_heading' => 'Three ways to contribute',
        'steps' => [
            ['A', 'Writers — apply', 'Join our contributor program. Once our editors approve your application you can submit up to :contributor_limit articles a month under your own name.'],
            ['B', 'Creators — free', 'With a live creator profile you can submit :limit articles or releases a month for free, each reviewed by our editors.'],
            ['C', 'Brands & agencies — sponsored', 'Bring a finished article with a link to your site. Our editors review it first, and you only pay once it is approved.'],
            ['✓', 'Our guidelines', 'Original, accurate and relevant to Africa or the diaspora. No spam, no copied content, and no material that is mainly an advert. Editors may edit any piece before publishing.'],
        ],
        'callout' => [
            'heading' => 'Representing a brand or agency?',
            'body' => 'Sponsored articles are published with a link to your site, reviewed by our editors, and you only pay once your article is approved.',
            'cta' => ['label' => 'Submit a sponsored article', 'template' => 'promote', 'anchor' => '#sponsored'],
        ],
        'faqs' => [
            ['Do you accept guest posts?', 'Yes. Writers can apply to our contributor program, creators with a live profile can submit articles for free, and brands or agencies can submit sponsored articles. Every submission is reviewed by an editor.'],
            ['Is writing for Topping Africa free?', 'Yes for approved contributors (up to :contributor_limit articles a month) and for creators with a live creator profile (up to :limit a month). Sponsored articles from brands and agencies are paid, and you only pay once approved.'],
            ['What topics do you cover?', 'African creators and influencers, tech and startups, music, film and the arts, business, innovation, lifestyle and travel. We focus on positive, forward-looking stories.'],
            ['How long should an article be?', 'Free submissions run from :min_words to :max_words words. Sponsored article lengths depend on the package you choose.'],
            ['Can I include links?', 'Free submissions can include up to :max_links links, which carry rel="ugc nofollow". Sponsored articles include a link to your site as part of the package.'],
            ['Do you accept content that has been published elsewhere?', 'We prefer original articles written for Topping Africa. If your piece has appeared elsewhere, say so in the notes when you submit it.'],
        ],
        'related' => ['contributors', 'creator-profile'],
    ],

    'contributors' => [
        'nav_label' => 'Become a contributor',
        // The footer's About column already links here via the CMS page list.
        'in_footer' => false,
        'meta_title' => 'Become a Contributor: Write About African Creators, Tech & Culture',
        'meta_description' => 'Join the Topping Africa contributor program. Apply, get approved by our editors, and publish up to :contributor_limit articles a month under your own byline.',
        'keywords' => 'become a contributor, contributor program Africa, write for African publication, freelance writer Africa, African tech writer, guest contributor',
        'eyebrow' => 'Contributors',
        'heading' => 'Become a Topping Africa contributor',
        'intro' => 'We are looking for writers who know the creators, founders and ideas moving Africa forward. Apply once, get approved by our editors, and publish under your own name.',
        'primary_cta' => ['label' => 'Apply to be a contributor', 'route' => 'contributor.apply'],
        'secondary_cta' => ['label' => 'What we publish', 'landing' => 'write-for-us'],
        'benefits_heading' => 'Why write with us',
        'benefits' => [
            ['Your own byline', 'Every article is published under your name, with your author bio beneath it.'],
            ['Edited by professionals', 'Our editors review every piece and help you sharpen it before it goes live.'],
            ['A real audience', 'Reach readers across Africa and the diaspora who follow creators, tech, business and culture.'],
            ['Build your portfolio', 'Published articles stay on Topping Africa permanently, ready to share with clients and editors.'],
            ['Up to :contributor_limit articles a month', 'Submit from your dashboard whenever you have a story. Each one goes to our editors for review.'],
            ['Track every piece', 'Your dashboard shows each article from review to publication, and we email you when it goes live.'],
        ],
        'steps_heading' => 'How it works',
        'steps' => [
            ['1', 'Create an account', 'Sign up for free and verify your email address.'],
            ['2', 'Apply', 'Tell us about yourself, the topics you know and your first story idea, and link to things you have written.'],
            ['3', 'Get screened', 'An editor reads every application and your writing samples. We email you either way.'],
            ['4', 'Start writing', 'Once approved, submit articles from your dashboard. Editors review each one before it is published.'],
        ],
        'callout' => [
            'heading' => 'Representing a brand or agency?',
            'body' => 'The contributor program is for independent writers. To publish an article for a company, with a link to your site, use a sponsored article.',
            'cta' => ['label' => 'Submit a sponsored article', 'template' => 'promote', 'anchor' => '#sponsored'],
        ],
        'faqs' => [
            ['Who can become a contributor?', 'Writers, journalists, students, founders and specialists who know their subject and can write clearly about Africa or the African diaspora.'],
            ['Is there an application process?', 'Yes. Every applicant is screened by our editors, who look at your writing samples and story idea before approving you.'],
            ['How many articles can I publish?', 'Approved contributors can submit up to :contributor_limit articles a month. Every article is reviewed by an editor before it is published.'],
            ['Will my name appear on my articles?', 'Yes. Contributor articles are published under your own byline, with your author bio.'],
            ['Can I include links in my articles?', 'Yes, up to :max_links per article. Links in contributor articles are marked nofollow, in line with search engine guidelines.'],
            ['What if my application is declined?', 'We will email you, usually with a note from the editor. You can apply again after 30 days.'],
            ['Can I write sponsored or paid content as a contributor?', 'No. Contributor articles must be editorial. Paid placements go through our sponsored article option, which is clearly labelled.'],
        ],
        'related' => ['write-for-us', 'free-press-release'],
    ],

];
