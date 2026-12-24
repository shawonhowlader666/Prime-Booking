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

    /*
     | Menus Prime Booking can switch off one by one inside a module that is on. "routes" and "api" are
     | the pages and API addresses that close with the menu; the first match counts, so narrow ones come
     | first. Pages that are not listed (dashboard, bookings, rooms, room types, bills, hotel details, plan)
     | are always there, because online bookings need them. Keep the keys equal to Prime Booking's config/pms.php.
     */
    'menus' => [
        'desk' => ['module' => 'core', 'label' => 'Arrivals & departures', 'routes' => ['desk']],
        'board' => ['module' => 'core', 'label' => 'Booking board', 'routes' => ['matrix'], 'api' => ['reservations/matrix']],
        'room-status' => ['module' => 'core', 'label' => 'Room status', 'routes' => ['rooms.status']],
        'guests' => ['module' => 'core', 'label' => 'Guests', 'routes' => ['guests', 'guests.*'], 'api' => ['guests', 'guests/*']],
        'payments' => ['module' => 'core', 'label' => 'Payments', 'routes' => ['transactions']],
        'booking-report' => ['module' => 'core', 'label' => 'Booking report', 'routes' => ['reports.booking']],
        'floors' => ['module' => 'core', 'label' => 'Floors', 'routes' => ['floors', 'floors.*']],
        'photos' => ['module' => 'core', 'label' => 'Photos', 'routes' => ['room-photos', 'room-photos.*']],
        'offers' => ['module' => 'core', 'label' => 'Offer codes', 'routes' => ['list:offers']],
        'agents' => ['module' => 'core', 'label' => 'Agents', 'routes' => ['list:agents']],
        'facilities' => ['module' => 'core', 'label' => 'Facilities', 'routes' => ['list:facilities']],
        'beds' => ['module' => 'core', 'label' => 'Bed types', 'routes' => ['list:beds']],
        'sizes' => ['module' => 'core', 'label' => 'Room sizes', 'routes' => ['list:sizes']],
        'complimentary' => ['module' => 'core', 'label' => 'Complimentary items', 'routes' => ['list:complimentary']],
        'staff' => ['module' => 'core', 'label' => 'Staff accounts', 'routes' => ['admin.users', 'admin.user.*', 'admin.role.assign']],
        'roles' => ['module' => 'core', 'label' => 'Roles & permissions', 'routes' => ['admin.role.*']],
        'prime-booking' => ['module' => 'core', 'label' => 'Prime Booking', 'routes' => ['sync-hub', 'sync-hub.*']],
        'activity' => ['module' => 'core', 'label' => 'Activity log', 'routes' => ['activity']],

        'assign-rooms' => ['module' => 'housekeeping', 'label' => 'Assign rooms', 'routes' => ['housekeeping.assign', 'housekeeping.assign.*'], 'api' => ['housekeeping/tasks/*/assign']],
        'checklist' => ['module' => 'housekeeping', 'label' => 'Checklist', 'routes' => ['list:checklist']],
        'qr-codes' => ['module' => 'housekeeping', 'label' => 'Room QR codes', 'routes' => ['housekeeping.qrlist']],
        'cleaning-report' => ['module' => 'housekeeping', 'label' => 'Work report', 'routes' => ['housekeeping.report']],
        'cleaning' => ['module' => 'housekeeping', 'label' => 'Cleaning tasks', 'routes' => ['housekeeping.*'], 'api' => ['housekeeping/*']],

        'hr-dashboard' => ['module' => 'hrms', 'label' => 'HR Dashboard', 'routes' => ['hrms.dashboard']],
        'employees' => ['module' => 'hrms', 'label' => 'Employees', 'routes' => ['hrms.employees', 'hrms.employees.*'], 'api' => ['hrms/employees']],
        'attendance' => ['module' => 'hrms', 'label' => 'Attendance', 'routes' => ['hrms.attendance', 'hrms.attendance.*'], 'api' => ['hrms/attendance/*']],
        'roster' => ['module' => 'hrms', 'label' => 'Duty roster', 'routes' => ['hrms.roster', 'hrms.roster.*']],
        'shifts' => ['module' => 'hrms', 'label' => 'Shifts', 'routes' => ['hrms.shifts', 'hrms.shifts.*']],
        'leave' => ['module' => 'hrms', 'label' => 'Leave', 'routes' => ['hrms.leaves', 'hrms.leaves.*'], 'api' => ['hrms/leaves']],
        'salary' => ['module' => 'hrms', 'label' => 'Salary', 'routes' => ['hrms.payroll', 'hrms.payroll.*']],
        'loans' => ['module' => 'hrms', 'label' => 'Employee loans', 'routes' => ['hrms.loans', 'hrms.loans.*']],
        'appraisals' => ['module' => 'hrms', 'label' => 'Appraisal', 'routes' => ['hrms.appraisals', 'hrms.appraisals.*']],
        'departments' => ['module' => 'hrms', 'label' => 'Departments', 'routes' => ['hrms.departments', 'hrms.departments.*'], 'api' => ['hrms/departments']],

        'stock-categories' => ['module' => 'inventory', 'label' => 'Categories', 'routes' => ['list:categories']],
        'stock-units' => ['module' => 'inventory', 'label' => 'Units', 'routes' => ['list:units']],
        'suppliers' => ['module' => 'inventory', 'label' => 'Suppliers', 'routes' => ['inventory.suppliers', 'inventory.suppliers.*']],
        'damaged' => ['module' => 'inventory', 'label' => 'Damaged', 'routes' => ['inventory.destroyed', 'inventory.damage'], 'api' => ['inventory/damage']],
        'purchases' => ['module' => 'inventory', 'label' => 'Purchases', 'routes' => ['inventory.reports.purchase', 'inventory.purchase'], 'api' => ['inventory/purchase']],
        'stock-report' => ['module' => 'inventory', 'label' => 'Stock report', 'routes' => ['inventory.reports.stock'], 'api' => ['inventory/valuation']],
        'items' => ['module' => 'inventory', 'label' => 'Items', 'routes' => ['inventory.*'], 'api' => ['inventory/*']],

        'service-setup' => ['module' => 'amenities', 'label' => 'Services & prices', 'routes' => ['amenities.settings', 'amenities.services.*']],
        'sell-service' => ['module' => 'amenities', 'label' => 'Sell a service', 'routes' => ['amenities', 'amenities.*'], 'api' => ['amenities/*']],

        'trips' => ['module' => 'transport', 'label' => 'Trips', 'routes' => ['cabs.bookings', 'cabs.bookings.*'], 'api' => ['cabs/*']],
        'cars' => ['module' => 'transport', 'label' => 'Cars', 'routes' => ['cabs.*'], 'api' => ['cabs']],

        'chat' => ['module' => 'communication', 'label' => 'Chat', 'routes' => ['chat', 'chat.*']],
        'inbox' => ['module' => 'communication', 'label' => 'Inbox', 'routes' => ['inbox', 'inbox.*']],
        'calendar' => ['module' => 'communication', 'label' => 'Calendar', 'routes' => ['calendar', 'calendar.*']],
    ],

    // Permissions that are about one menu only: they stop with it, so other pages do not show its data.
    'menu_permissions' => ['guests.view' => 'guests', 'payroll.manage' => 'salary', 'sync.view' => 'prime-booking'],

    // The plan's last days: people who manage the hotel see a warning on every page.
    'expiry_warning_days' => 7,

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

    // Phone or e-mail shown to hotels where they are told to contact support.
    'support_contact' => env('PMS_SUPPORT_CONTACT'),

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
