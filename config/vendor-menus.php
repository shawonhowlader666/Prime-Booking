<?php

/*
|--------------------------------------------------------------------------
| Menus of the vendor panel
|--------------------------------------------------------------------------
| An admin can switch each of these off for one vendor (Vendor Tenants > Menus).
| The menu disappears and its pages refuse to open. The dashboard and the profile
| are always on. The first entry whose "routes" match decides, so narrow ones stand first.
*/

return [
    'notifications'  => ['label' => 'Notifications', 'group' => 'Overview', 'entry' => 'vendor.notifications', 'routes' => ['vendor.notifications', 'vendor.notifications.*']],

    'properties-add' => ['label' => 'Add Property', 'group' => 'Property Management', 'entry' => ['vendor.properties.create', 'vendor.property.create'], 'routes' => ['vendor.properties.create', 'vendor.property.create', 'vendor.properties.store']],
    'properties'     => ['label' => 'Property List', 'group' => 'Property Management', 'entry' => 'vendor.properties.index', 'routes' => ['vendor.properties.*']],
    'availability'   => ['label' => 'Rates & Availability', 'group' => 'Property Management', 'entry' => 'vendor.availability.index', 'routes' => ['vendor.availability.*', 'vendor.rooms.availability', 'vendor.rooms.ical.*']],
    'rooms'          => ['label' => 'Room Categories', 'group' => 'Property Management', 'entry' => null, 'routes' => ['vendor.rooms.*']],

    'bookings-add'   => ['label' => 'Add Booking', 'group' => 'Reservations', 'entry' => 'vendor.bookings.create', 'routes' => ['vendor.bookings.create', 'vendor.bookings.store-manual', 'vendor.bookings.quote-manual']],
    'bookings'       => ['label' => 'All Bookings', 'group' => 'Reservations', 'entry' => 'vendor.bookings.index', 'routes' => ['vendor.bookings.*']],
    'inquiries'      => ['label' => 'Guest Inquiries', 'group' => 'Reservations', 'entry' => 'vendor.inquiries', 'routes' => ['vendor.inquiries', 'vendor.inquiries.*']],

    'packages'       => ['label' => 'Tour Packages', 'group' => 'Marketing', 'entry' => 'vendor.packages.index', 'routes' => ['vendor.packages.*']],
    'promotions'     => ['label' => 'Promo Codes', 'group' => 'Marketing', 'entry' => 'vendor.promotions.index', 'routes' => ['vendor.promotions.*']],
    'messages'       => ['label' => 'Guest Messages', 'group' => 'Marketing', 'entry' => 'vendor.messages.index', 'routes' => ['vendor.messages.*']],
    'reviews'        => ['label' => 'Guest Reviews', 'group' => 'Marketing', 'entry' => 'vendor.reviews.index', 'routes' => ['vendor.reviews.*']],

    'accounts'       => ['label' => 'Accounts & Statements', 'group' => 'Finance', 'entry' => 'vendor.accounts.index', 'routes' => ['vendor.accounts.*']],
    'earnings'       => ['label' => 'Earnings Overview', 'group' => 'Finance', 'entry' => 'vendor.earnings', 'routes' => ['vendor.earnings', 'vendor.earnings.*']],
    'payouts'        => ['label' => 'Payouts', 'group' => 'Finance', 'entry' => 'vendor.payouts.index', 'routes' => ['vendor.payouts.*']],
    'reports'        => ['label' => 'Financial Reports', 'group' => 'Finance', 'entry' => 'vendor.reports', 'routes' => ['vendor.reports']],
    'plans'          => ['label' => 'SaaS Plans & Billing', 'group' => 'Finance', 'entry' => 'vendor.plans.index', 'routes' => ['vendor.plans.*']],

    'support'        => ['label' => 'Support & Help', 'group' => 'My Account', 'entry' => 'vendor.support', 'routes' => ['vendor.support', 'vendor.support.*']],
    'pms'            => ['label' => 'Hotel PMS link', 'group' => 'My Account', 'entry' => null, 'routes' => []],
];
