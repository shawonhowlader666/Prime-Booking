<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Notifications\InquiryReplied;
use Illuminate\Http\Request;

class InquiryManagementController extends Controller
{
    /** Statuses that mean the guest has been answered. */
    private const ANSWERED = ['answered', 'responded', 'resolved'];

    public function index(Request $request)
    {
        $query = Inquiry::with(['property:id,name,city', 'vendor:id,name,email'])->latest('id');

        if ($request->filled('service_type') && $request->service_type !== 'all') {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'responded') {
                $query->whereIn('status', self::ANSWERED);
            } else {
                $query->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', self::ANSWERED));
            }
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('destination', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $inquiries = $query->paginate(per_page(20))->withQueryString();

        $answered = Inquiry::whereIn('status', self::ANSWERED)->count();
        $total    = Inquiry::count();

        $stats = [
            'total'     => $total,
            'pending'   => $total - $answered,
            'responded' => $answered,
            'emergency' => Inquiry::whereIn('service_type', ['Air Ambulance', 'Helicopter Charter', 'Medical Evacuation'])->count(),
        ];

        return view('admin.inquiries.index', compact('inquiries', 'stats'));
    }

    /** Answer the guest: the reply is stored on the inquiry and e-mailed when an address is known. */
    public function reply(Request $request, $id)
    {
        $validated = $request->validate(['reply' => 'required|string|max:2000']);

        $inquiry = Inquiry::findOrFail($id);
        $emailed = InquiryReplied::answer($inquiry, trim($validated['reply']), auth()->id());

        return back()->with('success', $emailed
            ? "Reply saved and e-mailed to {$inquiry->name} ({$inquiry->email})."
            : "Reply saved. {$inquiry->name} left no e-mail address — contact them on {$inquiry->phone}.");
    }

    public function destroy($id)
    {
        Inquiry::findOrFail($id)->delete();

        return redirect()->route('admin.inquiries.index')->with('success', 'Inquiry message deleted successfully.');
    }
}
