<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Currency
    |--------------------------------------------------------------------------
    |
    | The storefront prices everything in Egyptian pounds.
    |
    */
    'currency' => 'EGP',

    /*
    |--------------------------------------------------------------------------
    | Low stock threshold
    |--------------------------------------------------------------------------
    |
    | A variant with this many units or fewer online is flagged as "few left".
    |
    */
    'low_stock_threshold' => 3,

    /*
    |--------------------------------------------------------------------------
    | Recently viewed
    |--------------------------------------------------------------------------
    */
    'recently_viewed_limit' => 8,

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */
    'suggestions_limit' => 5,

    /*
    |--------------------------------------------------------------------------
    | Contact
    |--------------------------------------------------------------------------
    */
    'contact_email' => env('STOREFRONT_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS')),

    'whatsapp_number' => env('STOREFRONT_WHATSAPP_NUMBER'),

    /*
    |--------------------------------------------------------------------------
    | Egyptian governorates
    |--------------------------------------------------------------------------
    */
    'governorates' => [
        'Alexandria',
        'Aswan',
        'Asyut',
        'Beheira',
        'Beni Suef',
        'Cairo',
        'Dakahlia',
        'Damietta',
        'Faiyum',
        'Gharbia',
        'Giza',
        'Ismailia',
        'Kafr El Sheikh',
        'Luxor',
        'Matrouh',
        'Minya',
        'Monufia',
        'New Valley',
        'North Sinai',
        'Port Said',
        'Qalyubia',
        'Qena',
        'Red Sea',
        'Sharqia',
        'Sohag',
        'South Sinai',
        'Suez',
    ],
];
