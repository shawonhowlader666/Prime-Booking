<?php

/*
 | Modules, permissions and built-in roles of the PMS.
 |
 | A permission belongs to one module. When Prime Booking switches a module off for a
 | hotel, every permission in it stops working for that hotel, whatever the role says.
 */

return [

    'timezone' => env('PMS_TIMEZONE', 'Asia/Dhaka'),

    // Where database copies are kept. Best outside the website folder.
    'backup_path' => env('PMS_BACKUP_PATH') ?: storage_path('app/backups'),

    // Load balancer or proxy addresses in front of the site: "*", or a list separated by commas.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Modules that can be switched per hotel. "core" is always on.
    'modules' => [
        'core' => 'Front desk & billing',
        'housekeeping' => 'Housekeeping',
        'hrms' => 'HR & payroll',
        'inventory' => 'Stock & suppliers',
        'amenities' => 'Extra services',
        'transport' => 'Cab & transport',
        'communication' => 'Calendar, chat & inbox',
    ],

    // Modules a new hotel starts with, by star rating. The highest matching row is used,
    // so a guest house gets a short menu and a large hotel gets everything.
    'modules_by_stars' => [
        0 => ['core', 'housekeeping'],
        3 => ['core', 'housekeeping', 'hrms', 'inventory'],
        4 => ['core', 'housekeeping', 'hrms', 'inventory', 'amenities', 'transport', 'communication'],
    ],

    'permissions' => [
        'dashboard.view' => ['core', 'See the dashboard'],
        'reservations.view' => ['core', 'See bookings and room status'],
        'reservations.manage' => ['core', 'Create, change and cancel bookings, check in and out'],
        'guests.view' => ['core', 'See guest details'],
        'rooms.status' => ['core', 'Change room status'],
        'rooms.setup' => ['core', 'Set up rooms, room types, floors, offers'],
        'billing.view' => ['core', 'See bills and payments'],
        'billing.manage' => ['core', 'Add charges and take payments'],
        'reports.view' => ['core', 'See booking reports'],
        'settings.manage' => ['core', 'Change hotel settings'],
        'staff.manage' => ['core', 'Manage staff accounts and roles'],
        'sync.view' => ['core', 'See Prime Booking connection'],
        'housekeeping.view' => ['housekeeping', 'See cleaning tasks'],
        'housekeeping.manage' => ['housekeeping', 'Assign and complete cleaning'],
        'hrms.view' => ['hrms', 'See employees, attendance and leave'],
        'hrms.manage' => ['hrms', 'Manage employees, attendance and leave'],
        'payroll.manage' => ['hrms', 'See and run payroll'],
        'inventory.view' => ['inventory', 'See stock and suppliers'],
        'inventory.manage' => ['inventory', 'Receive, issue and write off stock'],
        'amenities.view' => ['amenities', 'See extra services'],
        'amenities.manage' => ['amenities', 'Sell and set up extra services'],
        'transport.view' => ['transport', 'See cabs and trips'],
        'transport.manage' => ['transport', 'Manage cabs and trips'],
        'communication.use' => ['communication', 'Use calendar, chat and inbox'],
    ],

    // Built-in roles. "*" means everything. A hotel can change any of them except the owner.
    'roles' => [
        'HOTEL_OWNER' => ['name' => 'Hotel Owner', 'permissions' => ['*']],
        'MANAGER' => ['name' => 'Manager', 'permissions' => ['*']],
        'RECEPTIONIST' => ['name' => 'Receptionist', 'permissions' => [
            'dashboard.view', 'reservations.view', 'reservations.manage', 'guests.view', 'rooms.status',
            'billing.view', 'billing.manage', 'housekeeping.view', 'amenities.view', 'amenities.manage',
            'transport.view', 'transport.manage', 'communication.use',
        ]],
        'HOUSEKEEPER' => ['name' => 'Housekeeper', 'permissions' => [
            'dashboard.view', 'rooms.status', 'housekeeping.view', 'housekeeping.manage', 'communication.use',
        ]],
        'ACCOUNTANT' => ['name' => 'Accountant', 'permissions' => [
            'dashboard.view', 'reservations.view', 'guests.view', 'billing.view', 'billing.manage', 'reports.view',
            'hrms.view', 'payroll.manage', 'inventory.view', 'communication.use',
        ]],
    ],

    /*
     | Connection with Prime Booking. Both applications hold the same secret and sign every
     | request with it. To rotate: put the old value in PREVIOUS on both sides, then change SECRET.
     */
    'prime_booking' => [
        'url' => rtrim((string) env('PRIME_BOOKING_URL', ''), '/'),
        'secret' => env('PRIME_BOOKING_SECRET'),
        'previous_secret' => env('PRIME_BOOKING_PREVIOUS_SECRET'),
        'tolerance_seconds' => 300,
        'timeout_seconds' => 10,
        // How far ahead availability is sent.
        'horizon_days' => (int) env('PRIME_BOOKING_HORIZON_DAYS', 365),
        'hold_minutes' => 35,
    ],
];
