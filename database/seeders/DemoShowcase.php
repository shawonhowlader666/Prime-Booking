<?php

namespace Database\Seeders;

use App\Models\Appraisal;
use App\Models\Attendance;
use App\Models\AmenityService as Service;
use App\Models\BedType;
use App\Models\Cab;
use App\Models\CalendarEvent;
use App\Models\Commission;
use App\Models\ComplementaryService;
use App\Models\Department;
use App\Models\DutyRoster;
use App\Models\EmployeeLeave;
use App\Models\FloorPlan;
use App\Models\Hotel;
use App\Models\HotelRole;
use App\Models\HousekeepingChecklist;
use App\Models\HousekeepingTask;
use App\Models\ItemCategory;
use App\Models\ItemSupplier;
use App\Models\ItemUnit;
use App\Models\Payroll;
use App\Models\Promocode;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomImage;
use App\Models\RoomSize;
use App\Models\RoomType;
use App\Models\Shift;
use App\Models\SyncEvent;
use App\Models\User;
use App\Services\AmenityService;
use App\Services\CabService;
use App\Services\CommunicationHubService;
use App\Services\FolioBillingService;
use App\Services\HousekeepingService;
use App\Services\InventoryService;
use App\Services\LoanService;
use App\Services\PayrollService;
use App\Services\PricingService;
use App\Services\ReservationService;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Five weeks of work in one hotel, so that every page of the PMS can be shown with data. */
class DemoShowcase
{
    private const DAYS = 35;

    private const GUESTS = [
        ['Ayesha', 'Siddiqua'], ['Rafiq', 'Ahmed'], ['Tanvir', 'Hasan'], ['Sharmin', 'Sultana'], ['Mahmud', 'Karim'], ['Priya', 'Saha'],
        ['Zahid', 'Chowdhury'], ['Lamia', 'Haque'], ['Arif', 'Khan'], ['Shila', 'Barua'], ['Nayeem', 'Islam'], ['Rokeya', 'Begum'],
    ];

    /** @var Collection<string, User> */
    private Collection $staff;

    public function __construct(private readonly Hotel $hotel, private readonly User $owner, private readonly string $password) {}

    /** @param  Closure  $today  makes the guests who are in the hotel now and come later */
    public function fill(Closure $today): void
    {
        $this->rooms();
        $this->staff();
        try {
            $this->history();
        } finally {
            Carbon::setTestNow();
        }
        $today();
        $this->bookings();
        $this->housekeeping();
        $this->hrms();
        $this->stock();
        $this->services();
        $this->talk();
    }

    private function rooms(): void
    {
        $facilities = ['Air conditioning', 'Free Wi-Fi', 'Smart TV', 'Mini bar', 'Safe', 'Hair dryer', 'Tea & coffee', 'City view'];
        foreach ($facilities as $name) {
            RoomFacility::create(['name' => $name, 'is_active' => true]);
        }
        $beds = collect([['King', 2], ['Twin', 2], ['Super king', 3]])->map(fn ($b) => BedType::create(['name' => $b[0], 'capacity' => $b[1], 'is_active' => true]));
        $sizes = collect([['Medium', 320], ['Large', 420], ['Suite', 780]])->map(fn ($z) => RoomSize::create(['title' => $z[0], 'size_sqft' => $z[1], 'is_active' => true]));

        foreach (RoomType::orderBy('id')->get() as $i => $type) {
            $type->update(['bed_type_id' => $beds[$i]->id, 'room_size_id' => $sizes[$i]->id, 'amenities' => array_slice($facilities, 0, 5 + $i), 'description' => 'Quiet room with a view of the city.']);
            RatePlan::create(['room_type_id' => $type->id, 'title' => 'Winter', 'start_date' => today()->addDays(20)->toDateString(), 'end_date' => today()->addDays(50)->toDateString(),
                'price_per_night' => round($type->base_price * 1.2, -2), 'is_active' => true]);
            RoomImage::create(['room_type_id' => $type->id, 'image_url' => $this->picture($type, $i), 'caption' => "{$type->name} (drawing for the demo)", 'is_featured' => true]);
        }
        foreach (Room::orderBy('id')->get()->groupBy('floor') as $floor => $rooms) {
            FloorPlan::create(['floor_name' => "Floor {$floor}", 'floor_number' => (int) $floor, 'number_of_rooms' => $rooms->count(), 'start_room_number' => $rooms->first()->room_number]);
        }
        foreach ([['Sylhet Tours', 8, 'Travel agent'], ['Corporate desk', 5, 'Company'], ['Airport counter', 10, 'Walk-in']] as [$name, $rate, $channel]) {
            Commission::create(['agent_name' => $name, 'rate_percentage' => $rate, 'channel' => $channel, 'is_active' => true]);
        }
        foreach (['Welcome drink', 'Breakfast for two', 'Newspaper', 'Airport pickup (suite)'] as $title) {
            ComplementaryService::create(['title' => $title, 'description' => 'Free for the guest.', 'is_active' => true]);
        }
        foreach ([['WELCOME10', 'PERCENT', 10, 'ACTIVE'], ['EID1000', 'FLAT', 1000, 'ACTIVE'], ['SUMMER15', 'PERCENT', 15, 'PAUSED']] as [$code, $kind, $value, $status]) {
            Promocode::create(['code' => $code, 'discount_type' => $kind, 'discount_value' => $value, 'valid_from' => today()->subMonth()->toDateString(), 'valid_to' => today()->addMonths(3)->toDateString(), 'status' => $status, 'is_active' => true]);
        }
    }

    /** A plain drawing: photos of a real hotel would not be ours to show. */
    private function picture(RoomType $type, int $i): string
    {
        [$wall, $bed] = [['#dbeafe', '#1d4ed8'], ['#dcfce7', '#15803d'], ['#fef3c7', '#b45309']][$i % 3];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500"><rect width="800" height="500" fill="'.$wall.'"/><rect y="380" width="800" height="120" fill="#a8a29e"/>'
            .'<rect x="80" y="70" width="190" height="170" fill="#fff" stroke="#78716c" stroke-width="8"/><path d="M175 70v170M80 155h190" stroke="#78716c" stroke-width="6"/>'
            .'<rect x="330" y="200" width="400" height="120" rx="14" fill="#78350f"/><rect x="330" y="290" width="400" height="120" rx="14" fill="'.$bed.'"/>'
            .'<rect x="360" y="255" width="150" height="55" rx="14" fill="#fff"/><rect x="550" y="255" width="150" height="55" rx="14" fill="#fff"/></svg>';
        $path = "rooms/{$this->hotel->id}/demo-".Str::slug($type->name).'.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    private function staff(): void
    {
        $at = Str::after($this->owner->email, '@');
        $departments = collect([['Front office', 'FO'], ['Housekeeping', 'HK'], ['Accounts', 'AC'], ['Food & beverage', 'FB']])
            ->mapWithKeys(fn ($d) => [$d[1] => Department::create(['name' => $d[0], 'code' => $d[1], 'is_active' => true])]);
        HotelRole::create(['key' => 'NIGHT_DESK', 'name' => 'Night desk', 'description' => 'Reception at night, without setup.', 'permissions' => ['dashboard.view', 'reservations.view', 'reservations.manage', 'guests.view', 'billing.view']]);

        $people = [
            ['accounts', 'Sabbir Hossain', 'ACCOUNTANT', 'AC', 'Accountant', 35000], ['reception2', 'Nadia Islam', 'RECEPTIONIST', 'FO', 'Receptionist', 20000],
            ['night', 'Jamal Uddin', 'NIGHT_DESK', 'FO', 'Night receptionist', 21000], ['cleaner2', 'Morium Khatun', 'HOUSEKEEPER', 'HK', 'Room attendant', 12500],
            ['cleaner3', 'Shahin Mia', 'HOUSEKEEPER', 'HK', 'Room attendant', 12500],
        ];
        foreach ($people as $n => [$mail, $name, $role, $department, $job, $salary]) {
            User::create(['name' => $name, 'email' => "{$mail}@{$at}", 'role' => $role, 'department_id' => $departments[$department]->id, 'designation' => $job, 'salary' => $salary,
                'phone' => '0180000000'.$n, 'joining_date' => '2025-03-01', 'password' => $this->password, 'is_active' => true]);
        }
        foreach (['reception' => ['FO', 'Receptionist'], 'cleaner' => ['HK', 'Room attendant'], 'manager' => ['FO', 'Hotel manager']] as $mail => [$department, $job]) {
            User::where('email', "{$mail}@{$at}")->firstOrFail()->update(['department_id' => $departments[$department]->id, 'designation' => $job]);
        }
        $this->staff = User::where('hotel_id', $this->hotel->id)->whereKeyNot($this->owner->id)->get()->keyBy(fn (User $u) => Str::before($u->email, '@'));
        $departments['FO']->update(['head_user_id' => $this->staff['manager']->id]);
    }

    /** One stay for each past day, lived through on its own dates: arrival, food, payment, leaving, cleaning. */
    private function history(): void
    {
        $service = app(ReservationService::class);
        $billing = app(FolioBillingService::class);
        $types = RoomType::orderBy('id')->get();
        $agents = Commission::pluck('id');
        $inside = collect();
        $start = today();

        for ($ago = self::DAYS; $ago >= 1; $ago--) {
            $day = $start->copy()->subDays($ago);
            Carbon::setTestNow($day->copy()->setTime(11, 15));
            foreach (HousekeepingTask::whereIn('status', ['PENDING', 'IN_PROGRESS'])->get() as $n => $task) {
                $done = app(HousekeepingService::class)->assignTask($this->hotel->id, ['room_id' => $task->room_id, 'assigned_to_user_id' => $this->staff[['cleaner', 'cleaner2', 'cleaner3'][($ago + $n) % 3]]->id]);
                app(HousekeepingService::class)->completeTask($this->hotel->id, $done->id);
            }
            foreach ($inside->filter(fn (Reservation $r) => $r->check_out_date->lte($day)) as $key => $stay) {
                $due = (float) $stay->folio->refresh()->balance;
                if ($due > 0) {
                    $billing->recordPayment($stay->folio, ['payment_method' => ['CASH', 'CARD_POS', 'BKASH', 'NAGAD'][$ago % 4], 'amount' => $due], $this->staff['reception']);
                }
                $service->checkOut($stay->refresh(), $this->staff['reception']);
                $inside->forget($key);
            }

            Carbon::setTestNow($day->copy()->setTime(14, 30));
            $stay = $this->book($types[$ago % $types->count()], $ago, 0, min($ago, 1 + $ago % 3), ['source' => $ago % 5 === 0 ? 'AGENT' : 'DIRECT_WALKIN', 'agent_id' => $ago % 5 === 0 ? $agents[$ago % 3] : null], $this->staff['reception']);
            if ($ago % 11 === 0) {
                $service->cancel($stay, 'Guest changed the plan', 0, $this->staff['manager']);
                $billing->refund($stay->folio->refresh(), ['amount' => $billing->refundable($stay->folio), 'payment_method' => 'CASH', 'idempotency_key' => (string) Str::uuid()], $this->staff['manager']);

                continue;
            }
            $stay = $service->checkIn($stay, $this->staff['reception']);
            $billing->addItem($stay->folio, ['item_type' => 'FOOD_BEVERAGE', 'description' => ['Dinner', 'Lunch', 'Breakfast'][$ago % 3], 'unit_price' => 650, 'quantity' => 2], $this->staff['reception']);
            $inside->push($stay);
        }

        // Two guests are still here and leave today; the others have left this morning.
        Carbon::setTestNow();
        foreach ($inside->slice(0, -2) as $stay) {
            if (($due = (float) $stay->folio->refresh()->balance) > 0) {
                $billing->recordPayment($stay->folio, ['payment_method' => 'CARD_POS', 'amount' => $due], $this->staff['reception']);
            }
            $service->checkOut($stay->refresh(), $this->staff['reception']);
        }
    }

    private function book(RoomType $type, int $n, int $from, int $nights, array $more, User $by): Reservation
    {
        [$first, $last] = self::GUESTS[$n % count(self::GUESTS)];
        [$in, $out] = [today()->addDays($from)->toDateString(), today()->addDays($from + $nights)->toDateString()];
        $total = app(PricingService::class)->calculateStayPrice($this->hotel, $type, $in, $out)['grand_total'];

        return app(ReservationService::class)->createReservation(['hotel_id' => $this->hotel->id, 'room_type_id' => $type->id, 'check_in_date' => $in, 'check_out_date' => $out, 'adults' => 2,
            'guest_first_name' => $first, 'guest_last_name' => $last, 'guest_phone' => '0191200'.str_pad((string) ($n % count(self::GUESTS)), 4, '0', STR_PAD_LEFT),
            'total_amount' => $total, 'paid_amount' => round($total * 0.3), 'payment_method' => $n % 2 ? 'BKASH' : 'CASH', ...$more], $by);
    }

    /** A family that booked three rooms together, and one guest who did not come. */
    private function bookings(): void
    {
        $type = RoomType::orderBy('id')->firstOrFail();
        $total = app(PricingService::class)->calculateStayPrice($this->hotel, $type, today()->addDays(6)->toDateString(), today()->addDays(8)->toDateString())['grand_total'] * 3;
        app(ReservationService::class)->createGroup(['hotel_id' => $this->hotel->id, 'room_type_id' => $type->id, 'check_in_date' => today()->addDays(6)->toDateString(), 'check_out_date' => today()->addDays(8)->toDateString(),
            'adults' => 2, 'guest_first_name' => 'Hasina', 'guest_last_name' => 'Family', 'guest_phone' => '01912009999', 'total_amount' => $total, 'paid_amount' => 15000, 'payment_method' => 'BKASH',
            'special_requests' => 'Rooms next to each other', 'idempotency_key' => (string) Str::uuid()], 3, $this->owner);
        app(ReservationService::class)->markNoShow($this->book($type, 7, 0, 1, ['paid_amount' => 0], $this->owner), 0, $this->owner);
    }

    private function housekeeping(): void
    {
        foreach ([['Change bed sheets', 'Daily'], ['Clean bathroom', 'Daily'], ['Refill soap and water', 'Daily'], ['Check air conditioner', 'Weekly'], ['Wash curtains', 'Monthly']] as [$what, $type]) {
            HousekeepingChecklist::create(['checkpoint' => $what, 'type' => $type, 'is_active' => true]);
        }
        foreach (HousekeepingTask::where('status', 'PENDING')->limit(2)->get() as $i => $task) {
            app(HousekeepingService::class)->assignTask($this->hotel->id, ['room_id' => $task->room_id, 'assigned_to_user_id' => $this->staff[$i ? 'cleaner2' : 'cleaner']->id, 'priority' => $i ? 'MEDIUM' : 'HIGH', 'notes' => 'Guest arrives this evening']);
        }
        $broken = Room::where('status', 'AVAILABLE')->where('cleanliness', 'CLEAN')->latest('id')->firstOrFail();
        app(HousekeepingService::class)->setRoomStatus($broken, 'MAINTENANCE');
    }

    private function hrms(): void
    {
        $shifts = collect([['Morning', '07:00', '15:00'], ['Evening', '15:00', '23:00'], ['Night', '23:00', '07:00']])
            ->map(fn ($s) => Shift::create(['name' => $s[0], 'start_time' => $s[1], 'end_time' => $s[2], 'is_active' => true]));
        foreach ($this->staff->values() as $n => $person) {
            for ($ago = 0; $ago < 7; $ago++) {
                $status = match (true) {
                    ($n + $ago) % 9 === 8 => 'ABSENT', ($n + $ago) % 6 === 5 => 'LATE', default => 'PRESENT'
                };
                Attendance::create(['user_id' => $person->id, 'date' => today()->subDays($ago)->toDateString(), 'status' => $status, 'clock_in' => $status === 'ABSENT' ? null : ($status === 'LATE' ? '07:40' : '06:55'),
                    'clock_out' => $status === 'ABSENT' || $ago === 0 ? null : '15:05', 'overtime_hours' => $ago === 2 ? 1 : 0]);
                DutyRoster::create(['user_id' => $person->id, 'shift_id' => $shifts[$n % 3]->id, 'duty_date' => today()->addDays($ago)->toDateString(), 'status' => 'SCHEDULED']);
            }
        }
        foreach ([['cleaner3', 'SICK', -4, 2, 'APPROVED', 'Fever'], ['reception2', 'CASUAL', 5, 1, 'PENDING', 'Family programme'], ['night', 'ANNUAL', 12, 5, 'PENDING', 'Going to the village']] as [$who, $type, $from, $days, $status, $why]) {
            EmployeeLeave::create(['user_id' => $this->staff[$who]->id, 'leave_type' => $type, 'start_date' => today()->addDays($from)->toDateString(), 'end_date' => today()->addDays($from + $days - 1)->toDateString(),
                'total_days' => $days, 'reason' => $why, 'status' => $status, 'approved_by_user_id' => $status === 'APPROVED' ? $this->staff['manager']->id : null]);
        }
        $loans = app(LoanService::class);
        foreach ([['cleaner', 12000, 2000, 95, 'Medical care for the family'], ['reception', 20000, 4000, 60, 'House repair'], ['night', 6000, 0, 20, 'School fees']] as [$who, $amount, $part, $ago, $why]) {
            $loans->give($this->staff[$who], ['amount' => $amount, 'installment' => $part, 'given_on' => today()->subDays($ago)->toDateString(), 'purpose' => $why], $this->owner->id);
        }
        foreach ([['reception', 5, 'Always polite, handles busy evenings alone.'], ['cleaner', 4, 'Rooms are ready on time. Should write down missing linen.'], ['night', 3, 'Good with guests, was late four times.']] as $n => [$who, $rating, $comment]) {
            Appraisal::create(['user_id' => $this->staff[$who]->id, 'reviewer_id' => $this->staff['manager']->id, 'reviewed_on' => today()->subDays(10 + $n)->toDateString(), 'rating' => $rating, 'comment' => $comment]);
        }
        $payroll = app(PayrollService::class);
        $payroll->draft($this->hotel->id, $last = now()->subMonthNoOverflow()->format('Y-m'));
        Payroll::where('month_year', $last)->get()->each(fn (Payroll $p) => $payroll->markPaid($p, 'BANK_TRANSFER', 'SAL-'.$p->id));
        $payroll->draft($this->hotel->id, now()->format('Y-m'));
    }

    private function stock(): void
    {
        $stock = app(InventoryService::class);
        $units = collect([['Piece', 'pc'], ['Kilogram', 'kg'], ['Litre', 'ltr']])->map(fn ($u) => ItemUnit::create(['name' => $u[0], 'short_code' => $u[1], 'is_active' => true])->id);
        $kinds = collect(['Toiletries', 'Linen', 'Cleaning', 'Kitchen'])->map(fn ($n) => ItemCategory::create(['name' => $n, 'is_active' => true])->id);
        $suppliers = collect([['Karim Traders', '01811000001'], ['Dhaka Linen House', '01811000002']])->map(fn ($x) => ItemSupplier::create(['name' => $x[0], 'company_name' => $x[0], 'phone' => $x[1], 'address' => 'Dhaka', 'is_active' => true])->id);
        $items = [['Soap 25 g', 'SOAP-25', 12, 400, 50, 0, 0, 0], ['Shampoo 30 ml', 'SHAM-30', 18, 350, 60, 0, 0, 0], ['Bath towel', 'TOWEL', 320, 120, 30, 1, 0, 1], ['Bed sheet', 'SHEET', 850, 90, 25, 1, 0, 1],
            ['Floor cleaner', 'FLOOR', 140, 8, 15, 2, 2, 0], ['Rice', 'RICE', 78, 200, 40, 3, 1, 0]];
        foreach ($items as $n => [$name, $sku, $price, $count, $low, $kind, $unit, $supplier]) {
            $item = $stock->createItem($this->hotel->id, ['name' => $name, 'sku' => $sku, 'purchase_price' => $price, 'current_stock' => $count, 'min_alert_stock' => $low,
                'category_id' => $kinds[$kind], 'unit_id' => $units[$unit], 'supplier_id' => $suppliers[$supplier]], $this->owner->id);
            if ($sku !== 'FLOOR') { // stays low, to show the warning
                $stock->recordPurchaseIn($this->hotel->id, $item->id, 50, $price * 1.05, 'INV-10'.$n, $this->owner->id);
            }
            if ($kind < 2) {
                $stock->recordRoomIssue($this->hotel->id, $item->id, 4, '101', $this->staff['cleaner']->id);
                $stock->recordDamageWriteOff($this->hotel->id, $item->id, 2, $this->owner->id, 'Torn or wet');
            }
        }
    }

    private function services(): void
    {
        $guests = Reservation::with('guest')->where('status', 'CHECKED_IN')->orderBy('id')->get();
        foreach ([['SPA', 'Aroma massage', 60, 3500], ['SWIMMING_POOL', 'Pool day pass', 120, 800], ['JACUZZI', 'Jacuzzi hour', 60, 2500], ['BANQUET', 'Banquet hall', 240, 60000], ['PEDICURE', 'Pedicure', 45, 1200], ['THEATER', 'Private film show', 150, 5000]] as $n => [$kind, $name, $minutes, $price]) {
            $service = Service::create(['category' => $kind, 'name' => $name, 'duration_minutes' => $minutes, 'price' => $price, 'tax_percentage' => 15, 'capacity' => $n === 3 ? 200 : 4, 'is_active' => true]);
            $stay = $guests[$n % $guests->count()];
            app(AmenityService::class)->bookAmenity($this->hotel->id, $service->id, $stay->id, $stay->guest_id, $stay->room_id, today()->addDays($n % 2)->toDateString(), '17:00 - 18:00', 1, $n % 2 ? 'CASH' : 'ROOM_CHARGE');
        }
        $cabs = app(CabService::class);
        foreach ([['Toyota Noah', 'Dhaka Metro-CHA 11-2345', 'Microbus', 7, 'Abul Kalam', 2500], ['Toyota Axio', 'Dhaka Metro-GA 22-6789', 'Sedan', 4, 'Selim Reza', 1500]] as $n => [$car, $number, $type, $seats, $driver, $fare]) {
            $cab = $cabs->createCab($this->hotel->id, ['car_name' => $car, 'car_number' => $number, 'car_type' => $type, 'fuel_type' => 'Octane', 'seat_capacity' => $seats, 'driver_name' => $driver, 'driver_phone' => '0182000000'.$n, 'base_fare' => $fare]);
            foreach ([['PICKUP', 'Airport', $this->hotel->name, 0, true], ['SIGHTSEEING', $this->hotel->name, 'Lalbagh Fort', 1, false]] as [$trip, $from, $to, $day, $room]) {
                $stay = $guests[$n % $guests->count()];
                $cabs->bookCab($this->hotel->id, ['cab_id' => $cab->id, 'reservation_id' => $stay->id, 'customer_name' => $stay->guest->full_name, 'customer_phone' => $stay->guest->phone, 'booking_date' => today()->addDays($day)->toDateString(),
                    'booking_time' => '10:00', 'transport_type' => $trip, 'pickup_location' => $from, 'drop_location' => $to, 'payment_status' => 'PAID', 'post_to_room' => $room]);
            }
        }
    }

    private function talk(): void
    {
        $hub = app(CommunicationHubService::class);
        $hub->say($this->owner, null, 'Good morning everyone.');
        $hub->say($this->staff['reception'], null, 'Good morning. Six arrivals today.');
        $hub->say($this->staff['manager'], $this->owner->id, 'The monthly report is ready.');
        $hub->sendMail($this->staff['manager'], $this->owner->email, 'Monthly report', 'The report of last month is ready. Please have a look.');
        $hub->sendMail($this->staff['accounts'], $this->owner->email, 'Salary sheet', 'The salary sheet of this month waits for your approval.');
        $hub->sendMail($this->owner, $this->staff['manager']->email, 'Winter price', 'Please check the winter price before Friday.');
        foreach ([['Staff meeting', 'MEETING', 1, 10], ['Lift service', 'MAINTENANCE', 3, 14], ['Fire safety training', 'TRAINING', 5, 11], ['Wedding in the banquet hall', 'EVENT', 8, 18]] as [$title, $type, $days, $hour]) {
            $at = today()->addDays($days)->setTime($hour, 0);
            CalendarEvent::create(['user_id' => $this->owner->id, 'title' => $title, 'event_type' => $type, 'start_time' => $at, 'end_time' => $at->copy()->addHours(2)]);
        }
        foreach (['AVAILABILITY', 'BOOKING_CHECKED_IN', 'AVAILABILITY'] as $type) {
            SyncEvent::create(['event_type' => $type, 'payload' => ['demo' => true], 'status' => 'SUCCESS', 'attempts' => 1, 'response_body' => '{"success":true}']);
        }
    }
}
