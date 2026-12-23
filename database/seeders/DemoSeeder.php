<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Hotel;
use App\Models\ItemCategory;
use App\Models\ItemSupplier;
use App\Models\ItemUnit;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Shift;
use App\Models\User;
use App\Services\CommunicationHubService;
use App\Services\FolioBillingService;
use App\Services\InventoryService;
use App\Services\PayrollService;
use App\Services\PricingService;
use App\Services\PrimeBooking\HotelProvisioner;
use App\Services\ReservationService;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Three practice hotels (guest house, 3 star, 5 star) made with the same services the
 * application uses. The 5 star hotel has every menu open and something on every page.
 *
 * php artisan db:seed --class=DemoSeeder      the password is printed, or set DEMO_PASSWORD
 *
 * On a live server only the 5 star hotel is made, and only with a DEMO_PASSWORD of 12 or more
 * characters. It is a hotel like any other, so it cannot see the real ones.
 */
class DemoSeeder extends Seeder
{
    private const HOTELS = [
        ['DEMO-1', 'Surma Guest House', 1, 'Sylhet', 'owner@surma.test', 0, 0, [['Single', 700, 4], ['Double', 1200, 4]]],
        ['DEMO-3', 'Hotel Karnaphuli', 3, 'Chattogram', 'owner@karnaphuli.test', 10, 0, [['Standard', 2500, 12], ['Deluxe', 3800, 8]]],
        ['DEMO-5', 'Sundarban Grand Hotel', 5, 'Dhaka', 'owner@sundarban.test', 15, 10, [['Deluxe King', 9500, 30], ['Executive Twin', 13000, 20], ['Suite', 32000, 5]]],
    ];

    private const GUESTS = [['Tariq', 'Rahman'], ['Nusrat', 'Jahan'], ['Imran', 'Hossain'], ['Farhana', 'Akter'], ['Sajib', 'Das'], ['Mitu', 'Chakma'], ['Kamal', 'Uddin'], ['Rumana', 'Islam']];

    public function run(TenantContext $tenant, HotelProvisioner $provisioner): void
    {
        $password = (string) getenv('DEMO_PASSWORD') ?: Str::password(14, symbols: false);
        $live = app()->isProduction();
        if ($live && strlen((string) getenv('DEMO_PASSWORD')) < 12) {
            throw new RuntimeException('Set DEMO_PASSWORD (12 or more characters) to make the demo hotel on a live server.');
        }

        foreach ($live ? array_slice(self::HOTELS, 2) : self::HOTELS as [$code, $name, $stars, $city, $email, $vat, $service, $types]) {
            if (Hotel::where('code', $code)->exists()) {
                continue;
            }
            ['hotel' => $hotel, 'owner' => $owner] = $provisioner->create([
                'code' => $code, 'name' => $name, 'star_rating' => $stars, 'city' => $city, 'phone' => '01700000000', 'tax_percentage' => $vat, 'service_charge_percentage' => $service,
                'subscription_plan' => $stars.' star', 'subscription_status' => 'ACTIVE', 'monthly_fee' => 1000 * $stars, 'subscription_expires_at' => now()->addYear(),
                'owner' => ['name' => "{$name} Owner", 'email' => $email],
            ]);
            $owner->update(['password' => $password]);
            $tenant->runFor($hotel, fn () => $this->fill($hotel->refresh(), $owner, $types, $password));
        }
        $this->command?->info('Demo ready. Everything is in owner@sundarban.test'.($live ? '.' : '; smaller hotels: owner@surma.test, owner@karnaphuli.test.')
            .($live ? '' : " Password of new demo hotels: {$password}"));
    }

    private function fill(Hotel $hotel, User $owner, array $types, string $password): void
    {
        $at = Str::after($owner->email, '@');
        $floor = 0;
        foreach ($types as [$name, $price, $count]) {
            $type = RoomType::create(['name' => $name, 'code' => Str::upper(Str::slug($name)), 'base_price' => $price, 'max_adults' => 2, 'max_children' => 1, 'is_active' => true]);
            for ($i = 0; $i < $count; $i++) {
                $floor += $i % 10 === 0 ? 1 : 0;
                Room::create(['room_type_id' => $type->id, 'room_number' => (string) ($floor * 100 + $i % 10 + 1), 'floor' => (string) $floor, 'status' => 'AVAILABLE', 'cleanliness' => 'CLEAN', 'is_active' => true]);
            }
        }
        foreach ([['RECEPTIONIST', 'Reception', 18000], ['HOUSEKEEPER', 'Cleaner', 12000], ['MANAGER', 'Manager', 45000]] as [$role, $name, $salary]) {
            User::create(['name' => $name, 'email' => Str::lower($name).'@'.$at, 'role' => $role, 'salary' => $salary, 'joining_date' => '2025-01-01', 'password' => $password, 'is_active' => true]);
        }
        if ($hotel->star_rating === 5) {
            (new DemoShowcase($hotel, $owner, $password))->fill(fn () => $this->stays($hotel, $owner));

            return;
        }
        $this->stays($hotel, $owner);

        if (in_array('hrms', $hotel->modules)) {
            Department::create(['name' => 'Front office', 'code' => 'FO', 'is_active' => true]);
            Shift::create(['name' => 'Morning', 'start_time' => '07:00', 'end_time' => '15:00', 'is_active' => true]);
            app(PayrollService::class)->draft($hotel->id, now()->format('Y-m'));
        }
        if (in_array('inventory', $hotel->modules)) {
            $item = app(InventoryService::class)->createItem($hotel->id, ['name' => 'Soap 25 g', 'sku' => 'SOAP-25', 'purchase_price' => 12, 'current_stock' => 400, 'min_alert_stock' => 50,
                'category_id' => ItemCategory::create(['name' => 'Toiletries', 'is_active' => true])->id, 'unit_id' => ItemUnit::create(['name' => 'Piece', 'short_code' => 'pc', 'is_active' => true])->id,
                'supplier_id' => ItemSupplier::create(['name' => 'Karim Traders', 'is_active' => true])->id], $owner->id);
            app(InventoryService::class)->recordPurchaseIn($hotel->id, $item->id, 100, 14, 'INV-1', $owner->id);
            app(InventoryService::class)->recordDamageWriteOff($hotel->id, $item->id, 5, $owner->id, 'Wet');
        }
        if (in_array('communication', $hotel->modules)) {
            app(CommunicationHubService::class)->say($owner, null, 'Good morning everyone.');
        }
    }

    /** Guests who left, are staying, arrive today and come later. */
    private function stays(Hotel $hotel, User $owner): void
    {
        $service = app(ReservationService::class);
        $pricing = app(PricingService::class);
        foreach (RoomType::all() as $t => $type) {
            foreach ([[0, 2, true], [0, 3, true], [0, 1, false], [3, 5, false], [10, 14, false]] as $i => [$from, $to, $arrived]) {
                [$first, $last] = self::GUESTS[($t * 5 + $i) % count(self::GUESTS)];
                [$in, $out] = [today()->addDays($from)->toDateString(), today()->addDays($to)->toDateString()];
                $total = $pricing->calculateStayPrice($hotel, $type, $in, $out)['grand_total'];
                $stay = $service->createReservation(['hotel_id' => $hotel->id, 'room_type_id' => $type->id, 'check_in_date' => $in, 'check_out_date' => $out, 'adults' => 2,
                    'guest_first_name' => $first, 'guest_last_name' => $last, 'guest_phone' => '0171100'.str_pad((string) ($t * 10 + $i), 4, '0', STR_PAD_LEFT),
                    'total_amount' => $total, 'paid_amount' => round($total / 2), 'payment_method' => $i % 2 ? 'BKASH' : 'CASH'], $owner);
                if ($arrived) {
                    $stay = $service->checkIn($stay, $owner);
                    app(FolioBillingService::class)->addItem($stay->folio, ['item_type' => 'FOOD_BEVERAGE', 'description' => 'Breakfast', 'unit_price' => 250, 'quantity' => 2], $owner);
                }
                if ($i === 1) {
                    app(FolioBillingService::class)->recordPayment($stay->folio, ['payment_method' => 'CASH', 'amount' => $stay->folio->refresh()->balance], $owner);
                    $service->checkOut($stay->refresh(), $owner);
                }
            }
        }
    }
}
