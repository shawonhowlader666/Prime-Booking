<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\PushAvailability;
use App\Models\AuditLog;
use App\Models\RoomType;
use App\Models\SyncEvent;
use App\Services\AuditService;
use App\Services\PrimeBooking\AvailabilitySync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('pages.common-settings', ['hotel' => $this->hotel()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'bin_number' => 'nullable|string|max:50',
            'tax_percentage' => 'required|numeric|min:0|max:100',
            'service_charge_percentage' => 'required|numeric|min:0|max:100',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time' => 'required|date_format:H:i',
        ]);
        $old = $hotel->only(array_keys($data));
        $hotel->update($data);
        AuditService::log($hotel->id, 'HOTEL_SETTINGS_SAVED', $hotel, $old, $data);

        return back()->with('success', 'Hotel settings saved.');
    }

    public function sync(AvailabilitySync $sync): View
    {
        return view('pages.sync-hub', [
            'hotel' => $this->hotel(),
            'linked' => $sync->isLinked($this->hotel()),
            'roomTypes' => RoomType::withCount(['rooms' => fn ($q) => $q->where('is_active', true)])->orderBy('name')->get(),
            'events' => SyncEvent::latest('id')->limit(50)->get(),
        ]);
    }

    public function syncNow(AvailabilitySync $sync): RedirectResponse
    {
        if (! $sync->isLinked($this->hotel())) {
            return back()->withErrors(['sync' => 'This hotel is not connected to Prime Booking yet.']);
        }
        PushAvailability::dispatch($this->hotelId());

        return back()->with('success', 'Free rooms are being sent to Prime Booking.');
    }

    public function activity(): View
    {
        return view('pages.activity', [
            'logs' => AuditLog::with('user:id,name')->where('entity_type', '!=', 'HTTP_REQUEST')->latest('id')->simplePaginate(50),
        ]);
    }
}
