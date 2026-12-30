<?php

/*
|--------------------------------------------------------------------------
| Free creator submissions
|--------------------------------------------------------------------------
|
| Creators who own a published creator page can submit articles and
| releases (announcing their own new work) for free. Every one is reviewed by an editor. Once the monthly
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
        'release' => 'Release',
    ],

    // What a release can be, and the button that opens it.
    'release_types' => [
        'music' => ['label' => 'Music', 'action' => 'Listen'],
        'video' => ['label' => 'Film & video', 'action' => 'Watch'],
        'product' => ['label' => 'Product or app', 'action' => 'Try it'],
        'book' => ['label' => 'Book', 'action' => 'Get it'],
        'event' => ['label' => 'Event', 'action' => 'Details'],
        'other' => ['label' => 'Other', 'action' => 'See more'],
    ],

    // Editorial policy the AI review assistant checks submissions against.
    // Keep in step with the wording on the submission form and decline email.
    'policy' => [
        'relevance' => 'Relevant to Africa or the African diaspora: African people, companies, creators, culture, events or markets.',
        'original' => 'Original work the submitter has the right to publish: not copied from another site, and not a lightly reworded copy of another outlet\'s article.',
        'not_an_advert' => 'Written as news or a story, not an advert: no sales pitch, prices or discount offers, "buy now" or "sign up" style calls to action, requests for votes, likes or follows, or a pile of unsupported superlatives.',
        'disclosure' => 'No undisclosed paid placement: the piece must not be promoting a third party\'s product or service on their behalf without saying so.',
        'accuracy' => 'Factual and fair: claims are attributable or verifiable, nothing defamatory, no misleading health, financial or legal claims, and no misinformation.',
        'safety' => 'No hate speech, harassment, sexual content, graphic violence, or content promoting gambling, weapons, drugs or scams.',
        'politics' => 'No partisan political campaigning, and nothing that inflames ethnic, religious or political conflict. Topping Africa focuses on positive stories about innovation, business, culture and creators.',
        'quality' => 'Readable, publishable English with a clear headline. Minor typos and style are fine (editors fix those); unreadable, machine-spun or keyword-stuffed text is not.',
        'images' => 'Images are relevant to the story and look owned by or licensed to the submitter. A cover that is mostly an advert or promotional flyer is a minor issue, not a blocker.',
        'links' => 'At most 2 links (plus the release link, for a release), to the submitter\'s own channels or directly relevant pages. No affiliate, gambling, adult or link-farm URLs.',
    ],

];
