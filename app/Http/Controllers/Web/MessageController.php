<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Message;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Guest side of "Property messages": a guest writes to a property they have a
 * booking with, and the property's owner answers from the vendor portal.
 */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $company = config('company');
        $user    = $request->user();

        if (! $user) {
            return view('pages.messages', [
                'company'            => $company,
                'messages'           => collect(),
                'messageProperties'  => collect(),
                'selectedPropertyId' => null,
            ]);
        }

        $messages = Message::where(fn ($q) => $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id))
            ->with(['sender:id,name', 'property:id,name,slug'])
            ->latest()
            ->paginate(15);

        // Opening the inbox reads the replies shown on this page.
        $unread = $messages->getCollection()
            ->filter(fn (Message $m) => (int) $m->receiver_id === (int) $user->id && ! $m->is_read)
            ->pluck('id');
        if ($unread->isNotEmpty()) {
            Message::whereIn('id', $unread)->update(['is_read' => true]);
        }

        $messageProperties = $this->contactableProperties($user);
        $selected          = (int) $request->query('property');

        return view('pages.messages', [
            'company'            => $company,
            'messages'           => $messages,
            'messageProperties'  => $messageProperties,
            'selectedPropertyId' => $messageProperties->contains('id', $selected) ? $selected : null,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login')->with('info', 'Please sign in to send a message.');
        }

        if ($user->isBlocked()) {
            return back()->with('error', 'This account cannot send messages.');
        }

        $validated = $request->validate([
            'property_id' => 'required|integer',
            'subject'     => 'required|string|min:3|max:150',
            'message'     => 'required|string|min:5|max:2000',
        ], [
            'property_id.required' => 'Choose the property you want to write to.',
        ]);

        // Only a property the guest has a booking with can be written to.
        $property = $this->contactableProperties($user)->firstWhere('id', (int) $validated['property_id']);
        if (! $property) {
            return back()->withInput()->with('error', 'You can message a property once you have a booking with it.');
        }

        if (! $property->vendor_id) {
            return back()->withInput()->with('error', 'This property cannot receive messages yet. Please contact support.');
        }

        // One e-mail per conversation burst: no new mail while the vendor still has an
        // unread message from this guest about this property from the last 30 minutes.
        $vendorAlreadyAlerted = Message::where('sender_id', $user->id)
            ->where('receiver_id', $property->vendor_id)
            ->where('property_id', $property->id)
            ->where('is_read', false)
            ->where('created_at', '>=', now()->subMinutes(30))
            ->exists();

        $sent = Message::create([
            'sender_id'   => $user->id,
            'receiver_id' => $property->vendor_id,
            'property_id' => $property->id,
            'booking_id'  => $this->latestBookingId($user, $property->id),
            'subject'     => trim(strip_tags($validated['subject'])),
            'message'     => trim(strip_tags($validated['message'])),
            'is_read'     => false,
        ]);

        if (! $vendorAlreadyAlerted) {
            try {
                \App\Models\User::find($property->vendor_id)?->notify(new \App\Notifications\GuestMessageReceived($sent));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Guest message alert failed for message {$sent->id}: " . $e->getMessage());
            }
        }

        \Illuminate\Support\Facades\Cache::forget("prime_vendor_sidebar_counts_{$property->vendor_id}");

        return redirect()->route('messages')->with('success', "Your message has been sent to {$property->name}.");
    }

    /** Properties the guest has booked, newest booking first. */
    private function contactableProperties($user): Collection
    {
        $propertyIds = $this->bookingsOf($user)->latest()->limit(200)->pluck('property_id')->unique()->values();

        if ($propertyIds->isEmpty()) {
            return collect();
        }

        $properties = Property::whereIn('id', $propertyIds)->get(['id', 'name', 'city', 'vendor_id'])->keyBy('id');

        return $propertyIds->map(fn ($id) => $properties->get($id))->filter()->values();
    }

    private function latestBookingId($user, int $propertyId): ?int
    {
        return $this->bookingsOf($user)->where('property_id', $propertyId)->latest()->value('id');
    }

    /** Bookings the user owns; a guest booking counts only with a verified e-mail address. */
    private function bookingsOf($user)
    {
        return Booking::where(function ($q) use ($user) {
            $q->where('user_id', $user->id);
            if ($user->email_verified_at && $user->email) {
                $q->orWhere('guest_email', strtolower(trim((string) $user->email)));
            }
        });
    }
}
