<?php

/*
| Ready-made staff roles. They are created once by the migration; after that each role is
| edited in the panel, and "Reset to default" on a role puts this list back.
|
| permissions: item => abilities of config/admin-permissions.php ("*" = every ability).
*/

$v = ['view'];

return [
    'full-admin' => [
        'name' => 'Full Administrator', 'color' => '#7367f0', 'full_access' => true,
        'description' => 'The whole panel. Only a Super Admin can give this role.', 'permissions' => [],
    ],
    'operations-manager' => [
        'name' => 'Operations Manager', 'color' => '#1890ff',
        'description' => 'Runs daily work: bookings, hotels, vendors, support. Sees money, does not pay it out.',
        'permissions' => [
            'trip-dashboard' => $v, 'trips' => ['view', 'edit', 'approve'], 'trip-bookings' => '*', 'trip-payments' => $v, 'trip-payouts' => $v, 'trip-organizers' => $v, 'trip-feedback' => '*',
            'dashboard' => $v, 'bookings' => ['view', 'create', 'edit', 'money', 'export'], 'inquiries' => '*', 'reviews' => '*',
            'properties' => ['view', 'create', 'edit', 'approve'], 'rooms' => ['view', 'create', 'edit'], 'availability' => '*', 'listing-options' => ['view', 'create', 'edit'],
            'promotions' => $v, 'packages' => $v, 'deals' => $v, 'coupons' => $v, 'transfers' => ['view', 'create', 'edit'], 'search-insights' => $v,
            'accounts' => $v, 'settlements' => $v, 'transactions' => $v, 'payouts' => $v,
            'users' => ['view', 'create', 'edit'], 'tenants' => ['view', 'create', 'edit'], 'subscriptions' => '*',
            'support' => ['view', 'edit'], 'staff' => $v, 'staff-attendance' => $v, 'staff-leave' => ['view', 'approve'], 'activity-log' => $v,
        ],
    ],
    'reservation-agent' => [
        'name' => 'Reservation Agent', 'color' => '#28c76f',
        'description' => 'Takes and changes bookings, answers guests.',
        'permissions' => [
            'bookings' => ['view', 'create', 'edit'], 'inquiries' => ['view', 'edit'], 'reviews' => $v,
            'properties' => $v, 'rooms' => $v, 'availability' => $v, 'packages' => $v, 'transfers' => $v, 'support' => ['view', 'edit'],
        ],
    ],
    'hotel-listing-manager' => [
        'name' => 'Hotel Listing Manager', 'color' => '#00a8c6',
        'description' => 'Adds hotels and rooms, keeps rates and the room calendar right, works with vendors.',
        'permissions' => [
            'properties' => ['view', 'create', 'edit', 'approve'], 'rooms' => '*', 'availability' => '*', 'listing-options' => ['view', 'create', 'edit'],
            'tenants' => ['view', 'create', 'edit'], 'subscriptions' => $v, 'reviews' => $v, 'destinations' => $v,
        ],
    ],
    'accountant' => [
        'name' => 'Accountant', 'color' => '#ff9f43',
        'description' => 'Ledger, settlements, payouts and salary payment.',
        'permissions' => [
            'trip-dashboard' => $v, 'trip-bookings' => $v, 'trip-payments' => '*', 'trip-payouts' => '*',
            'dashboard' => $v, 'bookings' => ['view', 'money', 'export'], 'accounts' => '*', 'ledger' => '*', 'settlements' => '*', 'transactions' => '*', 'payouts' => '*',
            'tenants' => $v, 'subscriptions' => $v, 'rewards' => ['view', 'approve'], 'staff' => $v, 'staff-payroll' => '*',
        ],
    ],
    'hr-manager' => [
        'name' => 'HR Manager', 'color' => '#d6336c',
        'description' => 'Staff records, departments, attendance, leave and payroll preparation. Does not give login access.',
        'permissions' => [
            'staff' => '*', 'staff-departments' => '*', 'staff-attendance' => '*', 'staff-leave' => '*',
            'staff-payroll' => ['view', 'create', 'edit', 'export'], 'staff-documents' => '*', 'staff-access' => $v, 'staff-roles' => $v,
        ],
    ],
    'marketing-manager' => [
        'name' => 'Marketing Manager', 'color' => '#ea5455',
        'description' => 'Promotions, coupons, deals, packages, loyalty and search insights.',
        'permissions' => [
            'promotions' => '*', 'packages' => '*', 'deals' => '*', 'coupons' => '*', 'transfers' => $v, 'price-alerts' => $v, 'search-insights' => '*',
            'vip-settings' => $v, 'vip-members' => $v, 'rewards' => $v, 'reward-partners' => ['view', 'create', 'edit'],
            'hero' => '*', 'blog' => ['view', 'create', 'edit'], 'destinations' => $v, 'properties' => $v,
        ],
    ],
    'content-editor' => [
        'name' => 'Content Editor', 'color' => '#13c2c2',
        'description' => 'Website pages, blog, hero slider and destinations.',
        'permissions' => ['cms' => ['view', 'create', 'edit'], 'hero' => '*', 'destinations' => ['view', 'create', 'edit'], 'blog' => '*'],
    ],
    'support-agent' => [
        'name' => 'Support Agent', 'color' => '#597ef7',
        'description' => 'Answers tickets and inquiries. Sees bookings, changes nothing in them.',
        'permissions' => ['trips' => $v, 'trip-bookings' => $v, 'trip-feedback' => $v, 'support' => ['view', 'edit'], 'inquiries' => ['view', 'edit'], 'bookings' => $v, 'reviews' => ['view', 'edit'], 'users' => $v, 'properties' => $v],
    ],
    'auditor' => [
        'name' => 'Auditor (view only)', 'color' => '#8c8c8c',
        'description' => 'Reads bookings, finance and the audit log. Changes nothing.',
        'permissions' => [
            'trip-dashboard' => $v, 'trips' => $v, 'trip-bookings' => $v, 'trip-payments' => $v, 'trip-payouts' => $v,
            'dashboard' => $v, 'bookings' => ['view', 'export'], 'properties' => $v, 'accounts' => $v, 'ledger' => ['view', 'export'], 'settlements' => '*',
            'transactions' => $v, 'payouts' => $v, 'subscriptions' => $v, 'rewards' => $v, 'activity-log' => $v,
        ],
    ],
];
