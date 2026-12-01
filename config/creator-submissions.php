<?php

/*
|--------------------------------------------------------------------------
| Free creator submissions
|--------------------------------------------------------------------------
|
| Creators who own a published creator page can submit articles and press
| releases for free. Every one is reviewed by an editor. Once the monthly
| allowance is used, the form points them at the paid Sponsored Article.
|
*/

return [

    // Free submissions per calendar month, per account (declined ones count).
    'monthly_limit' => (int) env('CREATOR_SUBMISSIONS_MONTHLY_LIMIT', 2),

    'min_words' => 150,
    'max_words' => 2000,

    // Outbound links allowed; rendered rel="ugc nofollow".
    'max_links' => 2,

    'max_images' => 3,

    'kinds' => [
        'article' => 'Article',
        'press_release' => 'Press release',
    ],

];
