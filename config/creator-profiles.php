<?php

/*
|--------------------------------------------------------------------------
| Creator profile guidelines
|--------------------------------------------------------------------------
|
| Topping Africa is a showcase of African creators, not a business listing
| or website directory. `listed` / `not_listed` are shown on the submission
| form; `policy` is what editors (and the AI review assistant) check a
| submitted profile against. Keep the two in step.
|
*/

return [

    'listed' => [
        'Individual creators: influencers, YouTubers, TikTokers, podcasters and streamers',
        'Musicians, DJs, producers, actors, comedians and filmmakers',
        'Artists, designers, photographers, writers, chefs and other creative talent',
        'Creative groups such as bands, duos and comedy crews',
        'Businesses that are themselves creators, such as a production studio, media channel or fashion label, when the profile clearly shows the content or creative work they make',
        'African, of the African diaspora, or creating mainly for African audiences',
    ],

    'not_listed' => [
        'Businesses, brands, shops, agencies or services that don\'t create content or creative work (founders can apply as themselves)',
        'Websites, apps, blogs-as-businesses, or information and "status check" sites',
        'Fan pages, aggregators, or accounts that repost other people\'s content',
        'Profiles for someone else without their permission',
        'Profiles without at least one social media account',
    ],

    'policy' => [
        'is_a_creator' => 'The profile is for a creator: a person, a creative group (band, duo, comedy crew), or a business that is itself a creator. Founders and entrepreneurs qualify as themselves, for their own public presence.',
        'creator_businesses' => 'A business qualifies only if it is explicitly a creator: the bio clearly says what content or creative work it makes (videos, shows, music, films, designs, collections) and the links point to that work. A production studio, media channel, comedy brand or fashion label can qualify this way. If that is not explicit, it is not a creator.',
        'not_a_business' => 'Not a business, brand, shop, agency, service, app, website, blog run as a business, or informational/SEO site (for example a government-grant "status check" site) that sells or informs rather than creating content or creative work. These are a decline, however good the profile is.',
        'african' => 'African, of the African diaspora, or creating mainly for African audiences.',
        'genuine' => 'A real, active creator: the social links look like their own accounts with their own content, not a fan page, repost or aggregator account, and the profile does not impersonate someone else.',
        'social_links' => 'At least one social media account (Instagram, TikTok, YouTube, X or Facebook); a website alone is not enough. A profile with no social links needs changes.',
        'bio' => 'The bio describes the person and their creative work in readable English. Not a sales pitch, a list of services, keyword stuffing, or a promotion for an unrelated website.',
        'photo' => 'The photo shows the creator (or, for a group or creator business, the group or its creative identity or logo). A product shot or stock image is a problem.',
        'safety' => 'No adult content, gambling, scams, get-rich-quick or financial schemes, hate or harassment.',
    ],

];
