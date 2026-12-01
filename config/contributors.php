<?php

/*
|--------------------------------------------------------------------------
| Contributor program
|--------------------------------------------------------------------------
|
| Writers apply; an editor screens each application. Approved contributors
| submit articles from their dashboard into the editor review queue and are
| credited with their own byline. The monthly allowance below is only the
| fallback: admins set the site default in Settings and can override it
| per contributor on the Contributors admin screen.
|
*/

return [

    'default_monthly_limit' => 4,

    // A declined applicant may apply again after this many days.
    'reapply_after_days' => 30,

    'max_writing_samples' => 3,

    'topics' => [
        'creators' => 'Creators & influencers',
        'tech' => 'Tech & startups',
        'music-film' => 'Music, film & the arts',
        'business' => 'Business & careers',
        'innovation' => 'Innovation & impact',
        'lifestyle' => 'Lifestyle, fashion & travel',
        'health' => 'Health & wellness',
        'education' => 'Education & youth',
    ],

];
