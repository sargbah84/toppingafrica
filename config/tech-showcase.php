<?php

/*
|--------------------------------------------------------------------------
| African Tech Showcase
|--------------------------------------------------------------------------
|
| Working tech products built by African or diaspora teams, or made mainly
| for African users. It is a showcase, not a business or website directory.
|
*/

return [

    // How many published products to aim for before opening the page.
    'launch_target' => 20,

    'max_screenshots' => 5,

    // "Find products" in the admin: how many to look for per category.
    'discovery' => [
        'per_category' => 8,
    ],

    'types' => [
        'app' => 'App',
        'platform' => 'Platform',
        'hardware' => 'Hardware',
    ],

    'connections' => [
        'african_built' => 'Built by a team in Africa',
        'diaspora_built' => 'Built by an African diaspora team',
        'africa_first' => 'Made mainly for African users',
    ],

    'categories' => [
        'Agriculture', 'AI & Data', 'Business Tools', 'Climate & Energy', 'Creative & Media',
        'Developer Tools', 'Education', 'Fintech', 'Games', 'Government & Civic', 'Health',
        'Jobs & Skills', 'Language & Culture', 'Logistics & Delivery', 'Property', 'Security',
        'Shopping', 'Social & Community', 'Transport', 'Travel',
    ],

    // "Pan-African" is for products not tied to one country.
    'countries' => [
        'Pan-African',
        'Algeria', 'Angola', 'Benin', 'Botswana', 'Burkina Faso', 'Burundi', 'Cameroon', 'Cape Verde',
        'Central African Republic', 'Chad', 'Comoros', 'Congo', 'Djibouti', 'DR Congo', 'Egypt',
        'Equatorial Guinea', 'Eritrea', 'Eswatini', 'Ethiopia', 'Gabon', 'Gambia', 'Ghana', 'Guinea',
        'Guinea-Bissau', 'Ivory Coast', 'Kenya', 'Lesotho', 'Liberia', 'Libya', 'Madagascar', 'Malawi',
        'Mali', 'Mauritania', 'Mauritius', 'Morocco', 'Mozambique', 'Namibia', 'Niger', 'Nigeria',
        'Rwanda', 'Sao Tome and Principe', 'Senegal', 'Seychelles', 'Sierra Leone', 'Somalia',
        'South Africa', 'South Sudan', 'Sudan', 'Tanzania', 'Togo', 'Tunisia', 'Uganda', 'Zambia', 'Zimbabwe',
    ],

    'listed' => [
        'Apps, platforms and hardware that people can use or buy today',
        'Built by a team in Africa or the African diaspora, or made mainly for African users',
        'A named founder or team behind the product',
    ],

    'not_listed' => [
        'Foreign products that are only sold or marketed in Africa',
        'Agencies, consultancies, resellers, and information or "status check" websites',
        'Betting, loan, forex and guaranteed-return products',
        'Ideas, waiting lists and products that are no longer working',
    ],

];
