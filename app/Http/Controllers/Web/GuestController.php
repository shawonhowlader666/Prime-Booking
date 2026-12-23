<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $like = "%{$search}%";

        return view('pages.guests', [
            'search' => $search,
            'guests' => Guest::withCount('reservations')->withMax('reservations', 'check_in_date')
                ->when($search !== '', fn ($q) => $q->where(fn ($any) => $any->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like)))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Guest $guest): View
    {
        return view('pages.guest-show', [
            'guest' => $guest,
            'reservations' => $guest->reservations()->with(['room', 'roomType'])->latest('id')->paginate(20),
        ]);
    }

    public function update(Request $request, Guest $guest): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'id_type' => 'required|in:NID,PASSPORT,DRIVING_LICENSE',
            'id_number' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:2000',
        ]);
        $guest->fill([...$data, 'is_vip' => $request->boolean('is_vip')]);
        if (filled($data['id_number'] ?? null)) {
            $guest->id_number_encrypted = $data['id_number'];
        }
        $guest->save();

        return back()->with('success', 'Guest details saved.');
    }
}
