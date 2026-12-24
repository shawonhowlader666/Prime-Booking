<?php

/*
|--------------------------------------------------------------------------
| Admin panel permissions
|--------------------------------------------------------------------------
| The one list behind the tick boxes of a staff role, the sidebar and the
| server check. Every named /admin route must match an item here (or be a
| super-admin-only route); a route nobody listed is refused to staff.
|
| group  = sidebar menu. "section" is the older whole-section key of
|          config/admin-sections.php, still used by admins limited that way.
| item   = submenu.
|   entry     route opened by the menu link (an item whose route does not exist is ignored)
|   routes    route names that belong to it; the longest matching pattern wins
|   abilities what can be ticked, "view" first. Without "view" nothing else counts.
|   rules     route name => ability, where the HTTP method alone does not tell
|
| Default ability of a route: GET = view (…create = create, …edit = edit,
| …export/print = export when the item has it), DELETE = delete,
| POST …store = create, everything else = edit.
*/

$crud = ['view' => 'View', 'create' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'];

return [
    'overview' => [
        'label' => 'Overview', 'icon' => 'fa-chart-pie', 'section' => null,
        'items' => [
            'dashboard' => ['label' => 'Dashboard (sales & revenue figures)', 'entry' => 'admin.dashboard', 'routes' => ['admin.dashboard'], 'abilities' => ['view' => 'View']],
        ],
    ],

    'reservations' => [
        'label' => 'Reservations', 'icon' => 'fa-receipt', 'section' => 'reservations',
        'items' => [
            'bookings' => [
                'label' => 'All Bookings', 'entry' => 'admin.bookings.index', 'routes' => ['admin.bookings.*'],
                'abilities' => $crud + ['money' => 'Payment & refund', 'export' => 'Export'],
                'rules' => [
                    'admin.bookings.store-manual' => 'create', 'admin.bookings.quote-manual' => 'create',
                    'admin.bookings.update-payment' => 'money', 'admin.bookings.gateway-refund' => 'money',
                ],
            ],
            'inquiries' => [
                'label' => 'Guest Inquiries', 'entry' => 'admin.inquiries.index', 'routes' => ['admin.inquiries.*'], 'also' => ['support'],
                'abilities' => ['view' => 'View', 'edit' => 'Reply', 'delete' => 'Delete'],
            ],
            'reviews' => [
                'label' => 'Guest Reviews', 'entry' => 'admin.reviews.index', 'routes' => ['admin.reviews.*'],
                'abilities' => ['view' => 'View', 'edit' => 'Show / hide', 'delete' => 'Delete'],
            ],
        ],
    ],

    'properties' => [
        'label' => 'Hotels & Resorts', 'icon' => 'fa-hotel', 'section' => 'properties',
        'items' => [
            'properties' => [
                'label' => 'All Hotels & Resorts', 'entry' => 'admin.properties.index', 'routes' => ['admin.properties.*'],
                'abilities' => $crud + ['approve' => 'Approve / publish'],
                'rules' => ['admin.properties.approve' => 'approve', 'admin.properties.reject' => 'approve', 'admin.properties.toggle-status' => 'approve'],
            ],
            'rooms' => ['label' => 'Rooms of a hotel', 'entry' => 'admin.rooms.index', 'menu' => false, 'routes' => ['admin.rooms.*'], 'abilities' => $crud],
            'availability' => [
                'label' => 'Extranet Room Calendar', 'entry' => 'admin.rooms.availability', 'routes' => ['admin.rooms.availability', 'admin.rooms.availability.*'],
                'abilities' => ['view' => 'View', 'edit' => 'Edit rates & rooms'],
            ],
            'listing-options' => ['label' => 'Listing options', 'entry' => 'admin.catalog.index', 'routes' => ['admin.catalog.*', 'admin.amenities.*'], 'abilities' => $crud],
        ],
    ],

    'marketing' => [
        'label' => 'Marketing', 'icon' => 'fa-bullhorn', 'section' => 'marketing',
        'items' => [
            'promotions' => ['label' => 'Promotions Manager', 'entry' => 'admin.promotions.index', 'routes' => ['admin.promotions.*'], 'abilities' => $crud],
            'packages'   => ['label' => 'Tour Packages', 'entry' => 'admin.packages.index', 'routes' => ['admin.packages.*'], 'abilities' => $crud],
            'deals'      => ['label' => 'Deals & Offers', 'entry' => 'admin.deals.index', 'routes' => ['admin.deals.*'], 'abilities' => $crud],
            'coupons'    => ['label' => 'Promo Coupons', 'entry' => 'admin.coupons.index', 'routes' => ['admin.coupons.*'], 'abilities' => $crud],
            'transfers'  => ['label' => 'Airport Transfers', 'entry' => 'admin.transfers.index', 'routes' => ['admin.transfers.*'], 'abilities' => $crud],
            'price-alerts' => ['label' => 'Guest Price Alerts', 'entry' => 'admin.price-alerts.index', 'routes' => ['admin.price-alerts.*'], 'abilities' => ['view' => 'View', 'delete' => 'Delete']],
            'search-insights' => ['label' => 'Search Insights', 'entry' => 'admin.search-insights.index', 'routes' => ['admin.search-insights.*'], 'abilities' => ['view' => 'View']],
        ],
    ],

    'trips' => [
        'label' => 'Trip Board', 'icon' => 'fa-route', 'section' => 'trips',
        'items' => [
            'trip-dashboard' => ['label' => 'Dashboard (sales & commission figures)', 'entry' => 'admin.trips.index', 'routes' => ['admin.trips.index'], 'abilities' => ['view' => 'View']],
            'trips' => [
                'label' => 'Trips', 'entry' => 'admin.trips.list', 'routes' => ['admin.trips.*'],
                'abilities' => ['view' => 'View', 'edit' => 'Edit', 'approve' => 'Approve, hide, cancel', 'money' => 'Pin, boost, commission, discount', 'delete' => 'Delete'],
                'rules' => [
                    'admin.trips.approve' => 'approve', 'admin.trips.reject' => 'approve', 'admin.trips.visibility' => 'approve',
                    'admin.trips.cancel' => 'approve', 'admin.trips.bulk' => 'approve', 'admin.trips.controls' => 'money',
                ],
            ],
            'trip-bookings' => ['label' => 'Seat Bookings', 'entry' => 'admin.trips.bookings', 'routes' => ['admin.trips.bookings', 'admin.trips.bookings.*'], 'abilities' => ['view' => 'View', 'edit' => 'Cancel seats']],
            'trip-payments' => ['label' => 'Payments & Refunds', 'entry' => 'admin.trips.payments', 'routes' => ['admin.trips.payments', 'admin.trips.payments.*'], 'abilities' => ['view' => 'View', 'money' => 'Record refund'],
                'rules' => ['admin.trips.payments.refunded' => 'money', 'admin.trips.payments.refund' => 'money']],
            'trip-payouts' => ['label' => 'Organizer Payouts', 'entry' => 'admin.trips.payouts', 'routes' => ['admin.trips.payouts', 'admin.trips.payouts.*'], 'abilities' => ['view' => 'View', 'approve' => 'Approve / pay'],
                'rules' => ['admin.trips.payouts.settle' => 'approve']],
            'trip-organizers' => ['label' => 'Organizers & Commission', 'entry' => 'admin.trips.organizers', 'routes' => ['admin.trips.organizers', 'admin.trips.organizers.*'], 'abilities' => ['view' => 'View', 'edit' => 'Edit']],
            'trip-feedback' => ['label' => 'Reports & Reviews', 'entry' => 'admin.trips.feedback', 'routes' => ['admin.trips.feedback', 'admin.trips.reports.*', 'admin.trips.reviews.*'], 'abilities' => ['view' => 'View', 'edit' => 'Close / hide']],
            'trip-slides' => ['label' => 'Slides', 'entry' => 'admin.trips.slides', 'routes' => ['admin.trips.slides', 'admin.trips.slides.*'], 'abilities' => $crud],
            'trip-settings' => ['label' => 'Trip Settings', 'entry' => 'admin.trips.settings', 'routes' => ['admin.trips.settings', 'admin.trips.settings.*'], 'abilities' => ['view' => 'View', 'edit' => 'Edit']],
        ],
    ],

    'finance' => [
        'label' => 'Accounts & Finance', 'icon' => 'fa-scale-balanced', 'section' => 'finance',
        'items' => [
            'accounts' => ['label' => 'Financial Overview', 'entry' => 'admin.accounts.index', 'routes' => ['admin.accounts.index'], 'abilities' => ['view' => 'View']],
            'ledger' => [
                'label' => 'General Ledger (Audit)', 'entry' => 'admin.accounts.ledger', 'routes' => ['admin.accounts.*'],
                'abilities' => ['view' => 'View', 'create' => 'Manual entry', 'export' => 'Export'],
                'rules' => ['admin.accounts.manual-entry' => 'create'],
            ],
            'settlements' => [
                'label' => 'Vendor Settlements', 'entry' => 'admin.accounts.vendor-statements', 'routes' => ['admin.accounts.vendor-statements', 'admin.accounts.vendor-statements.*'],
                'abilities' => ['view' => 'View', 'export' => 'Print statement'],
            ],
            'transactions' => ['label' => 'Payment Transactions', 'entry' => 'admin.transactions.index', 'routes' => ['admin.transactions.*'], 'abilities' => ['view' => 'View']],
            'payouts' => [
                'label' => 'Payout Approvals', 'entry' => 'admin.payouts.index', 'routes' => ['admin.payouts.*'],
                'abilities' => ['view' => 'View', 'create' => 'Add', 'approve' => 'Approve / pay'],
                'rules' => ['admin.payouts.update-status' => 'approve'],
            ],
        ],
    ],

    'users' => [
        'label' => 'Users & Vendors', 'icon' => 'fa-users-gear', 'section' => 'users',
        'items' => [
            'users'   => ['label' => 'User Directory', 'entry' => 'admin.users.index', 'routes' => ['admin.users.*'], 'abilities' => $crud],
            'tenants' => ['label' => 'Vendor Tenants', 'entry' => 'admin.tenants.index', 'routes' => ['admin.tenants.*'], 'abilities' => $crud, 'rules' => ['admin.tenants.restore' => 'delete']],
            'subscriptions' => [
                'label' => 'Partner Plan Requests', 'entry' => 'admin.subscriptions.index', 'routes' => ['admin.subscriptions.*'],
                'abilities' => ['view' => 'View', 'approve' => 'Approve / reject'],
                'rules' => ['admin.subscriptions.approve' => 'approve', 'admin.subscriptions.reject' => 'approve'],
            ],
        ],
    ],

    'staff' => [
        'label' => 'Staff & HR', 'icon' => 'fa-id-badge', 'section' => 'staff',
        'items' => [
            'staff' => [
                'label' => 'All Staff', 'entry' => 'admin.staff.index', 'routes' => ['admin.staff.*'],
                'abilities' => $crud + ['export' => 'Export'],
                // Leaving and rejoining change who is employed: the same power as removing.
                'rules' => ['admin.staff.offboard' => 'delete', 'admin.staff.rejoin' => 'delete', 'admin.staff.restore' => 'delete'],
            ],
            'staff-access' => [
                'label' => 'Login access & passwords', 'entry' => 'admin.staff.index', 'menu' => false, 'routes' => ['admin.staff.access.*'], 'sensitive' => true,
                'abilities' => ['view' => 'View', 'edit' => 'Give role, reset password'],
            ],
            'staff-roles' => ['label' => 'Roles & Permissions', 'entry' => 'admin.staff-roles.index', 'routes' => ['admin.staff-roles.*'], 'abilities' => $crud, 'sensitive' => true,
                'rules' => ['admin.staff-roles.duplicate' => 'create']],
            'staff-departments' => ['label' => 'Departments', 'entry' => 'admin.staff-departments.index', 'routes' => ['admin.staff-departments.*'], 'abilities' => $crud],
            'staff-attendance' => [
                'label' => 'Attendance', 'entry' => 'admin.staff-attendance.index', 'routes' => ['admin.staff-attendance.*'],
                'abilities' => ['view' => 'View', 'edit' => 'Mark / correct', 'export' => 'Export'],
            ],
            'staff-leave' => [
                'label' => 'Leave & Holidays', 'entry' => 'admin.staff-leave.index', 'routes' => ['admin.staff-leave.*'],
                'abilities' => ['view' => 'View', 'create' => 'Add for staff', 'approve' => 'Approve / reject', 'edit' => 'Leave types & holidays'],
                'rules' => [
                    'admin.staff-leave.decide' => 'approve', 'admin.staff-leave.cancel' => 'approve', 'admin.staff-leave.store' => 'create',
                    'admin.staff-leave.types.*' => 'edit', 'admin.staff-leave.holidays.*' => 'edit',
                ],
            ],
            'staff-payroll' => [
                'label' => 'Payroll & Salary', 'entry' => 'admin.staff-payroll.index', 'routes' => ['admin.staff-payroll.*'],
                'abilities' => ['view' => 'View salaries', 'create' => 'Prepare month', 'edit' => 'Adjust', 'approve' => 'Approve / pay', 'export' => 'Export'],
                'rules' => [
                    'admin.staff-payroll.generate' => 'create', 'admin.staff-payroll.approve' => 'approve', 'admin.staff-payroll.pay' => 'approve',
                    'admin.staff-payroll.reopen' => 'approve', 'admin.staff-payroll.advances.*' => 'approve',
                ],
            ],
            'staff-documents' => [
                'label' => 'Staff documents (NID, contract …)', 'entry' => 'admin.staff.index', 'menu' => false, 'routes' => ['admin.staff.documents.*'],
                'abilities' => ['view' => 'View', 'create' => 'Upload', 'delete' => 'Delete'],
            ],
        ],
    ],

    'loyalty' => [
        'label' => 'VIP & Loyalty', 'icon' => 'fa-crown', 'section' => 'loyalty',
        'items' => [
            'vip-settings' => ['label' => 'PrimeVIP Tier Rules', 'entry' => 'admin.vip.settings', 'routes' => ['admin.vip.*'], 'abilities' => ['view' => 'View', 'edit' => 'Edit']],
            'vip-members'  => ['label' => 'PrimeVIP Members', 'entry' => 'admin.vip.members', 'routes' => ['admin.vip.members'], 'abilities' => ['view' => 'View']],
            'rewards' => [
                'label' => 'Rewards Engine', 'entry' => 'admin.rewards.index', 'routes' => ['admin.rewards.*'],
                'abilities' => ['view' => 'View', 'edit' => 'Settings', 'approve' => 'Approve / reject'],
                'rules' => ['admin.rewards.approve' => 'approve', 'admin.rewards.reject' => 'approve'],
            ],
            'reward-partners' => ['label' => 'Reward Partners', 'entry' => 'admin.reward-partners.index', 'routes' => ['admin.reward-partners.*'], 'abilities' => $crud],
        ],
    ],

    'content' => [
        'label' => 'CMS & Content', 'icon' => 'fa-file-lines', 'section' => 'content',
        'items' => [
            'cms'  => ['label' => 'Web Pages', 'entry' => 'admin.cms.index', 'routes' => ['admin.cms.*'], 'abilities' => $crud],
            'hero' => ['label' => 'Hero Slider', 'entry' => 'admin.content.hero', 'routes' => ['admin.content.hero', 'admin.content.hero.*'], 'abilities' => $crud],
            'destinations' => ['label' => 'Destinations', 'entry' => 'admin.destinations.index', 'routes' => ['admin.destinations.*', 'admin.featured-destinations.*', 'admin.content.destinations', 'admin.content.destinations.*'], 'abilities' => $crud,
                'rules' => ['admin.featured-destinations.ajax-add' => 'create']],
            'blog' => ['label' => 'Travel Blog & Stories', 'entry' => 'admin.blog.index', 'routes' => ['admin.blog.*'], 'abilities' => $crud],
        ],
    ],

    'support' => [
        'label' => 'Helpdesk & Support', 'icon' => 'fa-headset', 'section' => 'support',
        'items' => [
            'support' => ['label' => 'Support Tickets', 'entry' => 'admin.support.index', 'routes' => ['admin.support.*'], 'abilities' => ['view' => 'View', 'edit' => 'Reply / assign', 'delete' => 'Delete']],
        ],
    ],

    'system' => [
        'label' => 'System', 'icon' => 'fa-gear', 'section' => 'system',
        'items' => [
            'settings' => ['label' => 'Settings', 'entry' => 'admin.settings.index', 'routes' => ['admin.settings.*', 'admin.site-settings.*'], 'abilities' => ['view' => 'View', 'edit' => 'Edit'],
                'rules' => ['admin.site-settings.seed' => 'edit']],
            'email-templates' => ['label' => 'Email Templates', 'entry' => 'admin.email-templates.index', 'routes' => ['admin.email-templates.*'], 'abilities' => ['view' => 'View', 'edit' => 'Edit']],
            'activity-log' => ['label' => 'Activity Audit Logs', 'entry' => 'admin.activity.index', 'routes' => ['admin.activity.*'], 'abilities' => ['view' => 'View']],
            'system-health' => ['label' => 'System Health', 'entry' => 'admin.system.health', 'routes' => ['admin.system.health'], 'abilities' => ['view' => 'View']],
        ],
    ],
];
