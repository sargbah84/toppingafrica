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

    // What editors look for; the AI review assistant screens applications against it.
    // Keep in step with the "What we look for" list on the apply page.
    'policy' => [
        'writing' => 'Clear, original writing in good English, judged from the bio and story idea, with links to things they have written (articles, blog posts or long social posts).',
        'knowledge' => 'Knowledge of their chosen topics and of Africa or the African diaspora.',
        'fit' => 'Interest in positive, forward-looking stories about creators, founders, innovation and culture. Topping Africa avoids partisan politics and conflict.',
        'story_idea' => 'The first story idea is specific, relevant to Africa or the diaspora, and a news or feature story rather than an advert for themselves or a client.',
        'genuine' => 'A real person applying to write: not spam, not an SEO or link-selling agency, and not someone looking to place paid or undisclosed promotional content.',
    ],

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
