<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\CalendarEvent;
use App\Models\Department;
use App\Models\DutyRoster;
use App\Models\EmployeeLeave;
use App\Models\HotelPaymentGateway;
use App\Models\HousekeepingTask;
use App\Models\InternalEmail;
use App\Models\InventoryItem;
use App\Models\Payroll;
use App\Models\Room;
use App\Models\RoomImage;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\OpensHotels;
use Tests\TestCase;

class BackOfficeTest extends TestCase
{
    use OpensHotels, RefreshDatabase;

    private function ok(string $route, array $data = [], mixed $params = [], string $method = 'post'): void
    {
        $this->{$method}(route($route, $params), $data)->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_room_setup(): void
    {
        $hotel = $this->openHotel();
        $this->actingAs($this->owner($hotel));
        $type = ['name' => 'Twin', 'code' => 'TWN', 'base_price' => 1500, 'max_adults' => 2, 'max_children' => 1, 'is_active' => 1];
        $this->ok('room-types.store', $type);
        $id = $hotel->roomTypes()->value('id');
        $this->ok('room-types.update', [...$type, 'base_price' => 1800, 'amenities' => ['WiFi']], $id, 'put');
        $this->ok('floors.store', ['floor_name' => 'First', 'floor_number' => 1, 'number_of_rooms' => 10, 'start_room_number' => 101, 'room_type_id' => $id]);
        $this->ok('floors.store', ['floor_name' => 'First', 'floor_number' => 1, 'number_of_rooms' => 12, 'start_room_number' => 101, 'room_type_id' => $id]);
        $this->assertSame(12, Room::count());
        $this->post(route('rooms.store'), ['room_number' => '101', 'room_type_id' => $id, 'floor' => '1'])->assertSessionHasErrors('room_number');

        Storage::fake('public');
        $this->post(route('room-photos.store'), ['room_type_id' => $id, 'image' => UploadedFile::fake()->create('x.php', 10, 'text/php')])->assertSessionHasErrors('image');
        $this->ok('room-photos.store', ['room_type_id' => $id, 'image' => UploadedFile::fake()->image('a.jpg')]);
        $path = RoomImage::sole()->image_url;
        Storage::disk('public')->assertExists($path);
        $this->ok('room-photos.destroy', [], RoomImage::sole()->id, 'delete');
        Storage::disk('public')->assertMissing($path);
    }

    public function test_every_small_list_can_be_added_changed_and_removed(): void
    {
        $this->actingAs($this->owner($this->openHotel()));
        $rows = [
            'facilities' => ['name' => 'WiFi'], 'beds' => ['name' => 'King', 'capacity' => 2], 'sizes' => ['title' => 'Large', 'size_sqft' => 300],
            'agents' => ['agent_name' => 'Travel BD', 'rate_percentage' => 10], 'complimentary' => ['title' => 'Tea'],
            'offers' => ['code' => 'EID', 'discount_type' => 'PERCENT', 'discount_value' => 10, 'status' => 'ACTIVE'],
            'checklist' => ['checkpoint' => 'Bed sheet', 'type' => 'Room'], 'categories' => ['name' => 'Linen'], 'units' => ['name' => 'Piece', 'short_code' => 'pc'],
        ];
        foreach ($rows as $list => $row) {
            $this->ok('lists.store', $row, $list);
            preg_match('#lists/'.$list.'/(\d+)#', $this->get(route('lists.index', $list))->content(), $found);
            $this->ok('lists.update', $row, [$list, $found[1]], 'put');
            $this->ok('lists.destroy', [], [$list, $found[1]], 'delete');
        }
        $this->post(route('lists.store', 'offers'), [...$rows['offers'], 'discount_value' => 150])->assertSessionHasErrors('discount_value');
    }

    public function test_stock_never_goes_below_zero_and_cost_is_averaged(): void
    {
        $this->actingAs($this->owner($this->openHotel()));
        $this->ok('inventory.suppliers.store', ['name' => 'Karim Traders']);
        $this->ok('inventory.items.store', ['name' => 'Soap', 'purchase_price' => 10, 'current_stock' => 100]);
        $item = InventoryItem::sole();
        $this->ok('inventory.purchase', ['item_id' => $item->id, 'quantity' => 100, 'unit_cost' => 20]);
        $this->assertEquals([200, 15], [$item->refresh()->current_stock, $item->purchase_price]);
        $this->ok('inventory.issue', ['item_id' => $item->id, 'quantity' => 150]);
        $this->post(route('inventory.damage'), ['item_id' => $item->id, 'quantity' => 51, 'reason' => 'Wet'])->assertSessionHasErrors();
        $this->ok('inventory.damage', ['item_id' => $item->id, 'quantity' => 50, 'reason' => 'Wet']);
        $this->assertEquals(0, $item->refresh()->current_stock);
        $this->assertSame(4, StockMovement::count());
        $this->assertStringContainsString('Soap', $this->get(route('inventory.reports.stock', ['export' => 'csv']))->streamedContent());
        $this->assertStringContainsString('Soap', $this->get(route('inventory.reports.purchase', ['export' => 'csv']))->streamedContent());
    }

    public function test_hr_and_salary(): void
    {
        $hotel = $this->openHotel();
        $this->actingAs($owner = $this->owner($hotel));
        $this->ok('hrms.departments.store', ['name' => 'Front office']);
        $this->ok('hrms.employees.store', ['name' => 'Karim', 'email' => 'karim@example.test', 'role' => 'RECEPTIONIST', 'department_id' => Department::value('id'), 'salary' => 30000, 'joining_date' => '2025-01-01']);
        $this->assertNotEmpty(session('password_link'));
        $karim = User::where('email', 'karim@example.test')->sole();
        $month = now()->startOfMonth();

        $this->ok('hrms.attendance.record', ['user_id' => $karim->id, 'date' => today()->toDateString(), 'status' => 'PRESENT', 'clock_in' => '09:00']);
        $this->ok('hrms.attendance.record', ['user_id' => $karim->id, 'date' => today()->toDateString(), 'status' => 'LATE', 'clock_in' => '10:00']);
        $this->assertSame('LATE', Attendance::sole()->status);
        $this->ok('hrms.shifts.store', ['name' => 'Night', 'start_time' => '22:00', 'end_time' => '06:00']);
        $this->ok('hrms.roster.assign', ['user_id' => $karim->id, 'shift_id' => Shift::value('id'), 'duty_date' => today()->toDateString()]);
        $this->assertSame(1, DutyRoster::count());
        $this->get(route('hrms.roster'))->assertSee('Night');

        $this->ok('hrms.leaves.store', ['user_id' => $karim->id, 'leave_type' => 'UNPAID', 'start_date' => $month->toDateString(), 'end_date' => $month->copy()->addDays(2)->toDateString()]);
        $this->ok('hrms.leaves.status', ['status' => 'APPROVED'], EmployeeLeave::value('id'));

        $this->ok('hrms.payroll.generate', ['month_year' => $month->format('Y-m')]);
        $this->ok('hrms.payroll.generate', ['month_year' => $month->format('Y-m')]);
        $pay = Payroll::sole();
        $this->assertEquals([3000, 27000], [$pay->deductions, $pay->net_salary]);
        $this->ok('hrms.payroll.update', ['allowances' => 2000, 'overtime_amount' => 500, 'deductions' => 3000], $pay->id, 'put');
        $this->ok('hrms.payroll.pay', ['payment_method' => 'BKASH', 'transaction_reference' => 'S1'], $pay->id);
        $this->assertEquals(['PAID', 29500], [$pay->refresh()->status, $pay->net_salary]);
        $this->put(route('hrms.payroll.update', $pay->id), ['allowances' => 0, 'overtime_amount' => 0, 'deductions' => 0])->assertSessionHasErrors();
        $this->get(route('hrms.payroll.payslip', $pay->id))->assertOk()->assertSee('29,500');

        // Someone without the salary permission does not see it.
        $this->ok('admin.role.permission.save', ['role' => 'MANAGER', 'permissions' => ['dashboard.view', 'hrms.view', 'hrms.manage']]);
        $this->actingAs($this->staff($hotel, 'MANAGER'))->get(route('hrms.employees'))->assertOk()->assertDontSee('30,000');
        $this->get(route('hrms.payroll'))->assertForbidden();
    }

    public function test_services_and_transport_go_on_the_room_bill(): void
    {
        $hotel = $this->openHotel();
        [$type] = $this->rooms($hotel, 1, 1000);
        $stay = $this->book($this->owner($hotel), $type, ['check_in_now' => 1]);
        $this->ok('amenities.services.store', ['category' => 'SPA', 'name' => 'Massage', 'duration_minutes' => 60, 'price' => 500, 'tax_percentage' => 0]);
        $service = DB::table('amenity_services')->value('id');
        $this->ok('amenities.book', ['service_id' => $service, 'reservation_id' => $stay->id, 'booked_for_date' => today()->toDateString(), 'quantity' => 2, 'payment_method' => 'ROOM_CHARGE']);
        $this->assertEquals(3000, $stay->refresh()->total_amount);

        $this->ok('cabs.store', ['car_name' => 'Noah', 'car_number' => 'DHK-1', 'car_type' => 'Microbus', 'fuel_type' => 'Octane', 'seat_capacity' => 7]);
        $this->ok('cabs.bookings.store', ['cab_id' => DB::table('cabs')->value('id'), 'customer_name' => 'Rahim', 'transport_type' => 'PICKUP', 'booking_date' => today()->toDateString(),
            'booking_time' => '15:00', 'fare_amount' => 1200, 'reservation_id' => $stay->id, 'post_to_room' => 1]);
        $this->assertEquals(4200, $stay->refresh()->total_amount);
    }

    public function test_housekeeping_assignment(): void
    {
        $hotel = $this->openHotel();
        [, [$room]] = $this->rooms($hotel, 1);
        $cleaner = $this->staff($hotel, 'HOUSEKEEPER');
        $this->actingAs($this->owner($hotel));
        $this->ok('rooms.set-status', ['status' => 'DIRTY'], $room->id);
        $this->ok('housekeeping.assign.store', ['assigned_to_user_id' => $cleaner->id, 'room_ids' => [$room->id], 'priority' => 'HIGH']);
        $this->actingAs($cleaner)->get(route('housekeeping.room', $room))->assertOk();
        $this->ok('housekeeping.complete', [], HousekeepingTask::where('status', '!=', 'COMPLETED')->sole()->id);
        $this->assertSame('AVAILABLE', $room->refresh()->status);
    }

    public function test_messages_and_calendar_stay_private(): void
    {
        $hotel = $this->openHotel();
        [$owner, $a, $b] = [$this->owner($hotel), $this->staff($hotel, 'MANAGER'), $this->staff($hotel, 'RECEPTIONIST')];
        $this->actingAs($owner);
        $this->ok('chat.send', ['receiver_id' => $a->id, 'message' => 'Private words']);
        $this->ok('inbox.send', ['to' => $a->email, 'subject' => 'Private mail', 'body' => 'Hello']);
        $this->ok('calendar.store', ['title' => 'Staff meeting', 'event_type' => 'MEETING', 'start_time' => now()->format('Y-m-d\TH:i')]);
        $this->actingAs($a)->get(route('chat', ['with' => $owner->id]))->assertSee('Private words');
        $this->get(route('inbox'))->assertSee('Private mail');
        $this->ok('inbox.trash', [], InternalEmail::value('id'));
        $this->actingAs($b)->get(route('chat'))->assertDontSee('Private words');
        $this->get(route('inbox'))->assertDontSee('Private mail');
        $this->get(route('calendar'))->assertSee('Staff meeting');
        $this->delete(route('calendar.destroy', CalendarEvent::value('id')))->assertForbidden();
    }

    public function test_settings_and_payment_keys(): void
    {
        $hotel = $this->openHotel();
        $this->actingAs($this->owner($hotel));
        $this->ok('settings.hotel.save', ['name' => 'New name', 'tax_percentage' => 0, 'service_charge_percentage' => 0, 'check_in_time' => '14:00', 'check_out_time' => '11:00', 'bin_number' => '000123']);
        $this->assertSame('New name', $hotel->refresh()->name);
        $this->ok('settings.payments.save', ['gateway' => 'SSLCOMMERZ', 'environment' => 'sandbox', 'publishable_key' => 'store1', 'secret_key' => 'TopSecretKey']);
        $this->ok('settings.payments.save', ['gateway' => 'SSLCOMMERZ', 'environment' => 'live', 'publishable_key' => 'store1', 'secret_key' => '']);
        $this->assertSame('TopSecretKey', HotelPaymentGateway::sole()->secret_key);
        $this->assertStringNotContainsString('TopSecretKey', DB::table('hotel_payment_gateways')->value('secret_key'));
        $this->get(route('settings.payments'))->assertDontSee('TopSecretKey');
    }
}
