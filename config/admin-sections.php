<?php

/*
|--------------------------------------------------------------------------
| Admin panel sections
|--------------------------------------------------------------------------
| A super admin can limit an "admin" account to some of these sections
| (support desk, accountant, content editor ...). An admin with no limit
| set keeps the whole panel; a super admin is never limited.
|
| "paths" are the first URL segment after /admin. A path listed under two
| sections opens for an account that holds either of them.
*/

return [
    'reservations' => [
        'label' => 'Reservations',
        'hint'  => 'Bookings, front desk, guest inquiries and reviews',
        'paths' => ['bookings', 'inquiries', 'reviews'],
    ],
    'properties' => [
        'label' => 'Hotels & Rooms',
        'hint'  => 'Properties, rooms, availability and listing options',
        'paths' => ['properties', 'rooms', 'listing-options', 'amenities'],
    ],
    'marketing' => [
        'label' => 'Marketing',
        'hint'  => 'Promotions, packages, deals, coupons, transfers, price alerts and search insights',
        'paths' => ['promotions', 'packages', 'deals', 'coupons', 'transfers', 'price-alerts', 'search-insights'],
    ],
    'trips' => [
        'label' => 'Trip Board',
        'hint'  => 'Member trips, seat bookings, boosts, refunds, organizer payouts and commission',
        'paths' => ['trip-board'],
    ],
    'finance' => [
        'label' => 'Accounts & Finance',
        'hint'  => 'Ledger, vendor settlements, payouts and payment transactions',
        'paths' => ['accounts', 'payouts', 'transactions'],
    ],
    'users' => [
        'label' => 'Users & Vendors',
        'hint'  => 'User directory, vendors and partner plan requests',
        'paths' => ['users', 'tenants', 'subscriptions', 'pms'],
    ],
    'staff' => [
        'label' => 'Staff & HR',
        'hint'  => 'Staff records, attendance, leave and payroll',
        'paths' => ['staff', 'staff-roles', 'staff-departments', 'staff-attendance', 'staff-leave', 'staff-payroll'],
    ],
    'loyalty' => [
        'label' => 'VIP & Loyalty',
        'hint'  => 'VIP programme, reward points and reward partners',
        'paths' => ['vip', 'rewards', 'reward-partners'],
    ],
    'content' => [
        'label' => 'Website Content',
        'hint'  => 'Pages, hero, blog and destinations',
        'paths' => ['cms', 'content', 'blog', 'destinations', 'featured-destinations'],
    ],
    'support' => [
        'label' => 'Helpdesk & Support',
        'hint'  => 'Vendor support tickets and guest inquiries',
        'paths' => ['support', 'inquiries'],
    ],
    'system' => [
        'label' => 'System',
        'hint'  => 'Settings, e-mail templates, audit log and system health',
        'paths' => ['settings', 'site-settings', 'email-templates', 'activity-log', 'system'],
    ],
];
