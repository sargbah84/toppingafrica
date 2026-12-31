<?php

/*
|--------------------------------------------------------------------------
| Creator perks
|--------------------------------------------------------------------------
|
| Postigniter offers shown at /dashboard/perks. (The Topping Africa perks on
| that page are in the view, because they depend on the creator.) Everything
| listed must be free to use. Terms live on postigniter.com: if its partner
| commission rates change, update the featured perk here too.
|
*/

return [

    'featured' => [
        'title' => 'Postigniter Partner Program',
        'body' => 'Recommend Postigniter, a tool for planning and scheduling social posts, and earn a share of what each paying customer you refer pays, for as long as they stay subscribed.',
        'points' => [
            'A free Postigniter account once you are approved',
            'Commission starts at 20% and can rise to 40%',
            'No large following needed',
        ],
        'action' => 'Apply to the program',
        'url' => 'https://postigniter.com/partners',
    ],

    'tools' => [
        [
            'title' => 'YouTube channel check',
            'body' => 'Enter your channel to get a score and see what to improve first.',
            'action' => 'Check my channel',
            'url' => 'https://postigniter.com/tools/youtube/channel-analyzer',
        ],
        [
            'title' => 'AI writing tools',
            'body' => 'Get help with captions, hooks, hashtags, scripts and bios for the platforms you post on. Daily limits apply.',
            'action' => 'Open the tools',
            'url' => 'https://postigniter.com/tools',
        ],
        [
            'title' => 'Free tools directory',
            'body' => 'Browse free design, video editing and channel growth tools from around the web, picked for creators.',
            'action' => 'Browse the directory',
            'url' => 'https://postigniter.com/perks',
        ],
    ],

];
