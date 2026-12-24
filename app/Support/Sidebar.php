<?php

namespace App\Support;

use App\Http\Controllers\Web\AmenityController;
use App\Models\User;

/** The side menu: three tabs, each with sections. Only what this person may open in this hotel. */
class Sidebar
{
    /**
     * An item is [name, permission or null, route, route parameter]. A group is [name, icon, items].
     *
     * @return array<string, array<string, list<array>>>
     */
    private static function map(): array
    {
        $services = [];
        foreach (AmenityController::CATEGORIES as $key => $name) {
            $services[] = [$name, 'amenities.view', 'amenities', ['category' => $key]];
        }

        return [
            'Hotels' => [
                'Universal' => [
                    ['Dashboard', 'home', ['Dashboard', 'dashboard.view', 'dashboard']],
                    ['Activity log', 'paper', ['Activity log', 'settings.manage', 'activity']],
                    ['Payments', 'wallet', ['Payments', 'billing.view', 'transactions']],
                    ['Room Book', 'door', [
                        ['Arrivals & departures', 'reservations.view', 'desk'], ['Bookings', 'reservations.view', 'reservations'],
                        ['Room status', 'reservations.view', 'rooms.status'], ['Booking board', 'reservations.view', 'matrix'], ['Guests', 'guests.view', 'guests']]],
                    ['Room Facilities', 'remote', [['Facilities', 'rooms.setup', 'lists.index', 'facilities'], ['Room sizes', 'rooms.setup', 'lists.index', 'sizes']]],
                    ['House keeping', 'hanger', [
                        ['Assign rooms', 'housekeeping.manage', 'housekeeping.assign'], ['Cleaning tasks', 'housekeeping.view', 'housekeeping.cleaning'],
                        ['Checklist', 'housekeeping.view', 'lists.index', 'checklist'], ['Room QR codes', 'housekeeping.manage', 'housekeeping.qrlist'],
                        ['Work report', 'housekeeping.manage', 'housekeeping.report']]],
                    ['Cab Facility', 'car', [['Cars', 'transport.view', 'cabs.index'], ['Trips', 'transport.view', 'cabs.bookings']]],
                    ['Items Manage', 'items', [
                        ['Units', 'inventory.view', 'lists.index', 'units'], ['Items', 'inventory.view', 'inventory.items'], ['Damaged', 'inventory.view', 'inventory.destroyed'],
                        ['Categories', 'inventory.view', 'lists.index', 'categories'], ['Suppliers', 'inventory.view', 'inventory.suppliers']]],
                    ['Personalised', 'rings', [...$services, ['Services & prices', 'amenities.manage', 'amenities.settings']]],
                ],
                'Reports' => [
                    ['Booking report', 'reports.view', 'reports.booking'], ['Purchases', 'inventory.view', 'inventory.reports.purchase'], ['Stock report', 'inventory.view', 'inventory.reports.stock']],
                'Rooms Settings' => [
                    ['Bed types', 'rooms.setup', 'lists.index', 'beds'], ['Room types & prices', 'rooms.setup', 'room-types'], ['Agents', 'rooms.setup', 'lists.index', 'agents'],
                    ['Complimentary items', 'rooms.setup', 'lists.index', 'complimentary'], ['Floors', 'rooms.setup', 'floors'], ['Rooms', 'rooms.setup', 'rooms'],
                    ['Photos', 'rooms.setup', 'room-photos'], ['Offer codes', 'rooms.setup', 'lists.index', 'offers']],
            ],
            'HRMS' => [
                'Usual' => [
                    ['HR Dashboard', 'home', ['HR Dashboard', 'hrms.view', 'hrms.dashboard']],
                    ['Duty Changes', 'duty', [['Duty roster', 'hrms.view', 'hrms.roster'], ['Shifts', 'hrms.view', 'hrms.shifts']]],
                ],
                'Employees' => [
                    ['All employees', 'hrms.view', 'hrms.employees'], ['Leave', 'hrms.view', 'hrms.leaves'], ['Attendance', 'hrms.view', 'hrms.attendance'],
                    ['Departments', 'hrms.view', 'hrms.departments'], ['Employee loans', 'payroll.manage', 'hrms.loans'], ['Appraisal', 'hrms.manage', 'hrms.appraisals'],
                    ['Add employee', 'hrms.manage', 'hrms.employees.add']],
                'Payroll' => [['Salary', 'payroll.manage', 'hrms.payroll'], ['Salary report', 'payroll.manage', 'hrms.payroll.report']],
            ],
            'Tuning' => [
                'Configuration' => [
                    ['Hotel details', 'building', ['Hotel details', 'settings.manage', 'settings.hotel']],
                    ['Staff accounts', 'users', ['Staff accounts', 'staff.manage', 'admin.users']],
                    ['Roles & permissions', 'tuning', ['Roles & permissions', 'staff.manage', 'admin.role.permission']],
                    ['Prime Booking', 'sync', ['Prime Booking', 'sync.view', 'sync-hub']],
                    ['My plan', 'card', ['My plan', null, 'subscription.show']],
                ],
                'Application' => [['Calendar', 'communication.use', 'calendar'], ['Inbox', 'communication.use', 'inbox'], ['Chat', 'communication.use', 'chat']],
            ],
        ];
    }

    /**
     * Ready to print: every entry has name, icon (or null), url, here, and children for a group.
     *
     * @return array<string, array{here: bool, sections: array<string, list<array>>}>
     */
    public static function for(User $user): array
    {
        $tabs = [];
        foreach (self::map() as $tab => $sections) {
            foreach ($sections as $section => $rows) {
                $shown = [];
                foreach ($rows as $row) {
                    $last = end($row);
                    if (! is_array($last) || ! array_is_list($last)) {
                        $shown[] = self::link($user, $row);
                    } elseif (! is_array($last[0])) {
                        $link = self::link($user, $last);
                        $shown[] = $link ? [...$link, 'icon' => $row[1]] : null;
                    } elseif ($children = array_values(array_filter(array_map(fn ($item) => self::link($user, $item), $last)))) {
                        $shown[] = ['name' => $row[0], 'icon' => $row[1], 'children' => $children, 'here' => in_array(true, array_column($children, 'here'), true)];
                    }
                }
                if ($shown = array_values(array_filter($shown))) {
                    $tabs[$tab]['sections'][$section] = $shown;
                    $tabs[$tab]['here'] = ($tabs[$tab]['here'] ?? false) || in_array(true, array_column($shown, 'here'), true);
                }
            }
        }

        return $tabs;
    }

    private static function link(User $user, array $item): ?array
    {
        [$name, $permission, $route, $parameter] = [...$item, null];
        if ($permission !== null && ! $user->can($permission)) {
            return null;
        }
        $menu = Menus::forRoute($route, is_string($parameter) ? $parameter : null);
        // Nothing to see under Prime Booking for a hotel that is not sold there.
        if ($menu !== null && (! $user->hotel->hasMenu($menu) || ($menu === 'prime-booking' && ! $user->hotel->prime_booking_property_id))) {
            return null;
        }
        $here = match (true) {
            is_string($parameter) => request()->routeIs('lists.*') && request()->route('list') === $parameter,
            is_array($parameter) => request()->routeIs($route) && request()->query('category', 'SPA') === $parameter['category'],
            default => request()->routeIs($route),
        };

        return ['name' => $name, 'icon' => null, 'url' => route($route, $parameter ?? []), 'here' => $here];
    }
}
