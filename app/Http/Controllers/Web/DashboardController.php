<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\HousekeepingTask;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\FrontDeskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(FrontDeskService $desk): View
    {
        $hotelId = $this->hotelId();
        $with = ['guest', 'room', 'roomType'];

        return view('pages.dashboard', [
            'kpis' => $desk->today($hotelId),
            'arrivals' => $desk->arrivals($hotelId)->with($with)->orderBy('check_in_date')->limit(10)->get(),
            'departures' => $desk->departures($hotelId)->with($with)->orderBy('check_out_date')->limit(10)->get(),
            'revenue' => Gate::allows('billing.view') ? $desk->revenueByDay($hotelId) : [],
            'myTasks' => HousekeepingTask::with('room')->where('assigned_to_user_id', auth()->id())
                ->where('status', '!=', 'COMPLETED')->latest('id')->limit(10)->get(),
        ]);
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q'));
        $like = "%{$query}%";
        $results = ['guests' => collect(), 'reservations' => collect(), 'rooms' => collect()];

        if (mb_strlen($query) >= 2) {
            if (Gate::allows('guests.view')) {
                $results['guests'] = Guest::where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))->limit(20)->get();
            }
            if (Gate::allows('reservations.view')) {
                $results['reservations'] = Reservation::with(['guest', 'room'])->where(fn ($q) => $q->where('reservation_code', 'like', $like)
                    ->orWhere('ota_reference', 'like', $like)
                    ->orWhereIn('guest_id', $results['guests']->pluck('id')))->latest('id')->limit(20)->get();
                $results['rooms'] = Room::with('roomType')->where('room_number', 'like', $like)->limit(20)->get();
            }
        }

        return view('pages.search', compact('query', 'results'));
    }
}
