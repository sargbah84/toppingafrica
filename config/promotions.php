<?php

/*
|--------------------------------------------------------------------------
| Paid Promotions
|--------------------------------------------------------------------------
|
| Packages and add-ons sold on the public /promote page. Prices are in the
| smallest currency unit (cents) and are charged through Stripe Checkout
| using inline price_data, so nothing needs to be created in the Stripe
| dashboard — changing a price here takes effect on the next checkout.
|
| `boost_budget` is the paid-ads spend (in cents) included in a package; it
| is shown to buyers so they know how much of the price goes to ad reach.
|
| `regular_price` (optional) marks a package as discounted: `price` is what
| is charged, and the regular price is shown struck through beside it.
| Remove `regular_price` to end the sale.
|
*/

return [

    'currency' => env('PROMOTIONS_CURRENCY', 'usd'),

    // Off: submissions are inquiries and invoices are sent by hand.
    // On (with Stripe keys set): buyers pay via Stripe Checkout on submit.
    'online_payments' => (bool) env('PROMOTIONS_ONLINE_PAYMENTS', false),

    // Where new paid-request alerts are sent. Falls back to MAIL_FROM_ADDRESS.
    'notify_email' => env('PROMOTIONS_NOTIFY_EMAIL'),

    'packages' => [
        'starter' => [
            'name' => 'Starter Post',
            'price' => 2000,
            'regular_price' => 2900, // 30% off
            'tagline' => 'Try us out — get your release on the record.',
            'turnaround' => '5 business days',
            'boost_budget' => 0,
            'features' => [
                'News brief (300–400 words) on toppingafrica.com',
                'Link to your music, video, product or event',
                'Embedded YouTube / Spotify / SoundCloud player',
                'Permanent article — indexed by Google',
            ],
        ],
        'feature' => [
            'name' => 'Feature Story',
            'price' => 5500,
            'regular_price' => 7900, // 30% off
            'tagline' => 'A full editorial feature, shared with our Facebook community.',
            'turnaround' => '3 business days',
            'boost_budget' => 0,
            'features' => [
                'Full feature article (700–1,000 words) by our editors',
                'Up to 3 photos plus embedded player',
                'Linked to your Topping Africa creator profile',
                'Shared on the Topping Africa Facebook page',
            ],
        ],
        'boost' => [
            'name' => 'Social Boost',
            'price' => 12500,
            'regular_price' => 17900, // 30% off
            'tagline' => 'Your feature, pushed to a wider audience with paid reach.',
            'turnaround' => '3 business days',
            'boost_budget' => 5000,
            'popular' => true,
            'features' => [
                'Everything in Feature Story',
                'Shared on Facebook and Instagram',
                '$50 paid boost on Facebook & Instagram (7 days)',
                'Pinned on the homepage for 3 days',
            ],
        ],
        'spotlight' => [
            'name' => 'Spotlight',
            'price' => 27900,
            'regular_price' => 39900, // 30% off
            'tagline' => 'The full treatment — video, social, homepage and a results report.',
            'turnaround' => '5–7 business days',
            'boost_budget' => 7500,
            'features' => [
                'Everything in Social Boost',
                'YouTube Spotlight video (1–3 min) on our channel',
                'Short-form cut for TikTok and Instagram Reels',
                '$75 paid boost on Facebook & Instagram (7 days)',
                'Pinned on the homepage for 7 days',
                'Performance report (views, clicks, reach)',
            ],
        ],
    ],

    'addons' => [
        'youtube_video' => [
            'name' => 'YouTube Spotlight Video',
            'price' => 17900,
            'description' => '1–3 min spotlight video on our YouTube channel, plus a TikTok / Reels cut.',
            // Already included in these packages, so it isn't offered there.
            'excluded_packages' => ['spotlight'],
        ],
        'extra_boost' => [
            'name' => 'Extra Paid Boost',
            'price' => 5900,
            'description' => '+$50 of Facebook & Instagram ad spend for more reach.',
            'excluded_packages' => [],
        ],
        'extra_social_post' => [
            'name' => 'Extra Social Post',
            'price' => 2500,
            'description' => 'One more post on our Facebook page (e.g. a release-day reminder).',
            'excluded_packages' => [],
        ],
        'homepage_pin' => [
            'name' => 'Homepage Pin (+7 days)',
            'price' => 3900,
            'description' => 'Keep your story pinned on the homepage for an extra week.',
            'excluded_packages' => [],
        ],
        'rush' => [
            'name' => 'Rush Delivery',
            'price' => 3900,
            'description' => 'Article published within 48 hours of payment (video excluded).',
            'excluded_packages' => [],
        ],
    ],

    /*
    | Sponsored articles: the buyer supplies a finished article, we review,
    | edit and publish it. Sold separately from the packages above (no
    | add-ons) and only to signed-in, email-verified accounts.
    */
    'sponsored_packages' => [
        'sponsored_article' => [
            'name' => 'Sponsored Article',
            'price' => 4900,
            'regular_price' => 9900, // 50% off
            'tagline' => 'Your own article, published on Topping Africa.',
            'turnaround' => '3 business days after payment',
            'max_words' => 1200,
            'features' => [
                'Your article (up to 1,200 words), reviewed by our editors',
                'One link to your website',
                'Featured image',
                'Permanent article, labelled Sponsored',
            ],
        ],
        'sponsored_article_plus' => [
            'name' => 'Sponsored Article + Social',
            'price' => 7400,
            'regular_price' => 14900, // 50% off
            'tagline' => 'Your article, shared with our Facebook community.',
            'turnaround' => '3 business days after payment',
            'max_words' => 1500,
            'popular' => true,
            'features' => [
                'Everything in Sponsored Article',
                'Up to 1,500 words',
                'Shared on the Topping Africa Facebook page',
                'Pinned on the homepage for 3 days',
            ],
        ],
    ],

    // Sponsored article policy; the AI review assistant checks articles against it.
    // Keep in step with the terms on the sponsored article form.
    'sponsored_policy' => [
        'relevance' => 'Relevant to Africa or the African diaspora: an African company, product, market, audience or event.',
        'restricted' => 'Not accepted at all: gambling or betting, adult content, political campaigns or partisan messaging, and unverified financial offers (guaranteed returns, crypto or forex schemes, investment or loan pitches, MLM, get-rich-quick).',
        'honesty' => 'No false or unverifiable claims presented as fact, fake testimonials or statistics, or misleading health, financial or legal claims.',
        'safety' => 'No hate speech, harassment, attacks on competitors or named people, graphic content, weapons, drugs or scams.',
        'original' => 'Original text the buyer has the right to publish, not copied from another site or news outlet.',
        'quality' => 'Readable, publishable English with a clear headline that reads as an article, not a bare list of features or a keyword-stuffed SEO page.',
        'link' => 'One link, to the buyer\'s own legitimate site or product. The link text should read naturally and ideally appear in the article.',
        'images' => 'Images are relevant and look owned by or licensed to the buyer.',
    ],

    // Shortest article accepted for a sponsored placement.
    'sponsored_min_words' => 300,

    'promo_types' => [
        'music' => 'Music release',
        'video' => 'Music video / film',
        'event' => 'Event',
        'business' => 'Business / startup',
        'product' => 'Product launch',
        'personal_brand' => 'Creator / personal brand',
        'other' => 'Other',
    ],

];
