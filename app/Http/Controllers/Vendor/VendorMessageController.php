<?php

declare(strict_types=1);

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vendor side of "Property messages": what guests wrote to this vendor's
 * properties, and the vendor's answers.
 */
class VendorMessageController extends Controller
{
    /** GET /vendor/messages */
    public function index(): View
    {
        $vendorId = (int) auth()->id();

        $messages = $this->guestMessages($vendorId)
            ->with(['sender:id,name', 'property:id,name,city', 'booking:id,booking_reference'])
            ->latest()
            ->paginate(per_page())->withQueryString();

        // Answers already given, keyed by the guest message they follow.
        $replies = Message::where('sender_id', $vendorId)
            ->whereIn('receiver_id', $messages->pluck('sender_id')->unique())
            ->whereIn('property_id', $messages->pluck('property_id')->unique())
            ->oldest()
            ->get()
            ->groupBy(fn (Message $m) => $m->receiver_id . ':' . $m->property_id);

        return view('vendor.messages.index', compact('messages', 'replies'));
    }

    /** POST /vendor/messages/{id}/reply */
    public function reply(Request $request, int $id): RedirectResponse
    {
        $vendorId = (int) auth()->id();

        $validated = $request->validate([
            'reply' => 'required|string|min:2|max:2000',
        ]);

        $original = $this->guestMessages($vendorId)->findOrFail($id);

        Message::create([
            'sender_id'   => $vendorId,
            'receiver_id' => $original->sender_id,
            'property_id' => $original->property_id,
            'booking_id'  => $original->booking_id,
            'subject'     => \Illuminate\Support\Str::limit('Re: ' . preg_replace('/^(Re:\s*)+/i', '', (string) $original->subject), 250, ''),
            'message'     => trim(strip_tags($validated['reply'])),
            'is_read'     => false,
        ]);

        // Answering covers everything this guest wrote about this property so far.
        Message::where('sender_id', $original->sender_id)
            ->where('receiver_id', $vendorId)
            ->where('property_id', $original->property_id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
        \Illuminate\Support\Facades\Cache::forget("prime_vendor_sidebar_counts_{$vendorId}");

        return back()->with('success', 'Your reply has been sent to the guest.');
    }

    /** Messages guests sent to this vendor about the vendor's own properties. */
    private function guestMessages(int $vendorId)
    {
        return Message::where('receiver_id', $vendorId)
            ->whereHas('property', fn ($q) => $q->where('vendor_id', $vendorId))
            ->whereHas('sender', fn ($q) => $q->where('role', 'customer'));
    }
}
