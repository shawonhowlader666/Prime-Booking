<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\InternalEmail;
use App\Models\User;
use App\Services\CommunicationHubService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function __construct(private readonly CommunicationHubService $hub) {}

    public function chat(Request $request): View
    {
        return view('pages.chat', $this->hub->conversation($request->user(), $request->integer('with') ?: null));
    }

    public function sendChatMessage(Request $request): RedirectResponse
    {
        $data = $request->validate(['receiver_id' => 'nullable|integer|tenant_exists:users', 'message' => 'required|string|max:1000']);
        $this->hub->say($request->user(), isset($data['receiver_id']) ? (int) $data['receiver_id'] : null, $data['message']);

        return redirect()->route('chat', array_filter(['with' => $data['receiver_id'] ?? null]));
    }

    public function inbox(Request $request): View
    {
        $folder = in_array($request->query('folder'), ['sent', 'trash'], true) ? $request->query('folder') : 'inbox';

        return view('pages.inbox', [
            'folder' => $folder,
            'emails' => $this->hub->mail($request->user(), $folder)->paginate(20)->withQueryString(),
            'staff' => User::where('is_active', true)->whereKeyNot($request->user()->id)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function sendEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'email', Rule::exists('users', 'email')->where('hotel_id', $this->hotelId())->where('is_active', true)],
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
        ], ['to.exists' => 'Choose someone who works at this hotel.']);
        $this->hub->sendMail($request->user(), $data['to'], $data['subject'], $data['body']);

        return back()->with('success', 'Message sent.');
    }

    public function trashEmail(Request $request, int $id): RedirectResponse
    {
        $mail = InternalEmail::where('recipient_email', $request->user()->email)->findOrFail($id);
        $mail->update(['is_trash' => ! $mail->is_trash]);

        return back()->with('success', $mail->is_trash ? 'Moved to bin.' : 'Restored.');
    }

    public function calendar(Request $request): View
    {
        $request->validate(['month' => 'nullable|date_format:Y-m']);
        $first = CarbonImmutable::parse($request->query('month', now()->format('Y-m')).'-01');

        return view('pages.calendar', [
            'first' => $first,
            'events' => CalendarEvent::with('user:id,name')->where('start_time', '>=', $first)->where('start_time', '<', $first->addMonth())
                ->orderBy('start_time')->get()->groupBy(fn ($e) => $e->start_time->toDateString()),
        ]);
    }

    public function createCalendarEvent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'event_type' => 'required|in:MEETING,EVENT,MAINTENANCE,TRAINING,OTHER',
            'start_time' => 'required|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'description' => 'nullable|string|max:2000',
        ]);
        CalendarEvent::create([...$data, 'hotel_id' => $this->hotelId(), 'user_id' => $request->user()->id]);

        return back()->with('success', 'Event saved.');
    }

    public function destroyCalendarEvent(CalendarEvent $event): RedirectResponse
    {
        abort_unless($event->user_id === auth()->id() || auth()->user()->can('settings.manage'), 403);
        $event->delete();

        return back()->with('success', 'Event removed.');
    }
}
