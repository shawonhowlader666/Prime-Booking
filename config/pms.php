<?php

/*
| Prime PMS: the hotel management system hotels use at their desk.
|
| Both applications hold the same secret and sign every request with it. Put here the same
| value as PRIME_BOOKING_SECRET in the PMS. To rotate it, set the old value as PREVIOUS on
| both sides first, then change the secret.
*/

return [
    'url'             => rtrim((string) env('PMS_URL', ''), '/'),
    'secret'          => env('PMS_SECRET'),
    'previous_secret' => env('PMS_PREVIOUS_SECRET'),

    'tolerance_seconds' => 300,
    'timeout_seconds'   => 15,

    // A guest is waiting while this request runs, so it gives up early.
    'hold_timeout_seconds' => 2.5,

    // After a failed hold, checkouts skip the PMS for this long instead of each waiting for it.
    'hold_pause_seconds' => 30,

    // Same keys as config/pms.php in the PMS.
    'modules' => [
        'core'          => 'Front desk & billing',
        'housekeeping'  => 'Housekeeping',
        'hrms'          => 'HR & payroll',
        'inventory'     => 'Stock & suppliers',
        'amenities'     => 'Extra services',
        'transport'     => 'Cab & transport',
        'communication' => 'Calendar, chat & inbox',
    ],

    // Suggested modules by star rating; the highest matching row is used.
    'modules_by_stars' => [
        0 => ['core', 'housekeeping'],
        3 => ['core', 'housekeeping', 'hrms', 'inventory'],
        4 => ['core', 'housekeeping', 'hrms', 'inventory', 'amenities', 'transport', 'communication'],
    ],

    // Papers a hotel in Bangladesh can be asked for. "expected" ones are shown as missing until uploaded.
    'documents' => [
        'trade_licence' => ['label' => 'Trade licence', 'expected' => true],
        'owner_nid'     => ['label' => 'Owner NID / passport', 'expected' => true],
        'tin'           => ['label' => 'TIN certificate', 'expected' => true],
        'bin'           => ['label' => 'BIN / VAT certificate', 'expected' => false],
        'hotel_licence' => ['label' => 'Hotel licence', 'expected' => false],
        'fire_licence'  => ['label' => 'Fire licence', 'expected' => false],
        'agreement'     => ['label' => 'Signed agreement', 'expected' => false],
        'other'         => ['label' => 'Other paper', 'expected' => false],
    ],
];
