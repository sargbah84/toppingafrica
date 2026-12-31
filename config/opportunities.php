<?php

/*
|--------------------------------------------------------------------------
| Creator opportunities
|--------------------------------------------------------------------------
|
| Paid work, funding, events and programs creators can apply for, shown at
| /dashboard/opportunities. An AI web search suggests them; an editor decides.
| Countries come from config/tech-showcase.php.
|
*/

return [

    // How many live listings to aim for before opening the page to creators.
    'launch_target' => 10,

    // Listings without a deadline are hidden this long after publishing, so an editor looks again.
    'no_deadline_days' => 60,

    // The Monday search. Turn it off to search only from the admin.
    'weekly_search' => (bool) env('OPPORTUNITIES_WEEKLY_SEARCH', true),

    'discovery' => [
        'per_type' => 8,
    ],

    // `search` describes the type to the web search.
    'types' => [
        'brand_deal' => [
            'label' => 'Brand deals',
            'search' => 'brand campaigns, ambassador programs and paid collaborations looking for African content creators or influencers',
        ],
        'funding' => [
            'label' => 'Grants & funding',
            'search' => 'grants, creator funds, arts and film funding and prizes for African creators and artists',
        ],
        'event' => [
            'label' => 'Festivals & events',
            'search' => 'festivals, conferences and showcases inviting African performers, filmmakers, artists or speakers to apply',
        ],
        'program' => [
            'label' => 'Programs & open calls',
            'search' => 'fellowships, residencies, accelerators, free training, competitions and awards for African creators',
        ],
    ],

    // The same categories creators choose for their page.
    'categories' => [
        'Comedy', 'Fashion', 'Food', 'Music', 'Lifestyle', 'Travel', 'Tech', 'Beauty',
        'Sports', 'Education', 'Finance', 'Health', 'Art', 'Gaming', 'Photography',
    ],

    'listed' => [
        'Open for applications now, on the page of the organisation running it (or its official application partner)',
        'Clearly offers something useful to content creators, artists or performers: paid work, money, exposure, training or travel',
        'People living in at least one African country can apply',
        'Run by a named organisation that can be recognised or checked',
    ],

    'not_listed' => [
        'Anything that asks the applicant for money: application fees, deposits, paid training or paying for a visa or prize',
        'Full-time jobs, university degrees and general scholarships',
        'Betting, crypto, forex, multi-level marketing, adult content and political campaigning',
        'Follower giveaways, "work from home" offers and pages that only collect personal details',
        'News articles or lists about opportunities, instead of the opportunity itself',
    ],

];
