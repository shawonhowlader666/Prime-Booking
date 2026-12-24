<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\PmsRefused;
use App\Exceptions\PmsUnreachable;
use App\Http\Controllers\Admin\Concerns\ChangesPmsHotels;
use App\Http\Controllers\Controller;
use App\Models\PmsBooking;
use App\Models\PmsDocument;
use App\Models\PmsHotel;
use App\Models\PmsPackage;
use App\Models\Property;
use App\Services\Pms\BookingSync;
use App\Services\Pms\HotelAccounts;
use App\Services\Pms\PmsClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Super admin: open and control hotels' accounts in Prime PMS. */
class PmsHotelController extends Controller
{
    use ChangesPmsHotels;

    private const MESSAGES = [
        'domain.regex'  => 'Write the web address like hotelname.com, without spaces.',
        'domain.unique' => 'Another hotel already uses this web address.',
    ];

    public function __construct(private readonly HotelAccounts $accounts, private readonly PmsClient $client)
    {
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $ending = $request->query('state') === 'ending';
        $locked = $request->query('state') === 'locked';
        $state  = in_array($request->query('state'), [PmsHotel::DRAFT, PmsHotel::OPEN, PmsHotel::CLOSED], true) ? $request->query('state') : null;

        $deleted = $request->query('state') === 'deleted';

        $hotels = PmsHotel::with('property:id,name', 'documents')
            ->when($deleted, fn ($q) => $q->onlyTrashed())
            ->withCount(['bookings as unsent_count' => fn ($q) => $q->whereIn('state', [PmsBooking::DUE, PmsBooking::REFUSED])])
            ->when($state, fn ($q) => $q->where('state', $state))
            ->when($ending, fn ($q) => $q->open()->where('expires_on', '<=', site_today(7)))
            ->when($locked, fn ($q) => $q->locked())
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => collect(['name', 'code', 'city', 'phone', 'owner_name', 'owner_email', 'owner_phone'])
                ->each(fn ($column) => $q->orWhere($column, 'like', '%' . addcslashes($search, '%_\\') . '%'))))
            ->latest('id')->paginate(per_page())->withQueryString();

        return view('admin.pms.index', [
            'hotels'     => $hotels,
            'search'     => $search,
            'state'      => $state,
            'ending'     => $ending,
            'locked'     => $locked,
            'deleted'    => $deleted,
            'configured' => $this->client->isConfigured(),
            'totals'     => [
                'open'    => PmsHotel::open()->count(),
                'stopped' => PmsHotel::locked()->count(),
                'ending'  => PmsHotel::open()->whereBetween('expires_on', [site_today(), site_today(7)])->count(),
                'papers'  => PmsDocument::where('status', PmsDocument::PENDING)->count(),
                'unsent'  => PmsBooking::whereIn('state', [PmsBooking::DUE, PmsBooking::REFUSED])->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $property = $request->filled('property') ? $this->freeProperties()->with('vendor')->find((int) $request->query('property')) : null;

        // Only what the hotel already gave Prime Booking; everything else stays empty.
        $hotel = new PmsHotel([
            'property_id' => $property?->id,
            'name'        => $property?->name,
            'star_rating' => $property?->star_rating,
            'phone'       => $property?->contact_phone,
            'email'       => $property?->contact_email,
            'address'     => $property?->address,
            'city'        => $property?->city,
            'owner_name'  => $property?->vendor?->name,
            'owner_email' => $property?->vendor?->email,
            'owner_phone' => $property?->vendor?->phone,
            'modules'     => $this->suggestedModules((int) $property?->star_rating),
        ]);

        return view('admin.pms.form', $this->formData($hotel));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->cleanDomain($request);
        $data  = $this->withMenus($request->validate($this->rules() + $this->documentRules('documents.*.'), self::MESSAGES));
        $files = $request->file('documents', []);

        $hotel = DB::transaction(function () use ($data, $files, $request) {
            $hotel = $this->accounts->draft(collect($data)->except('documents')->all(), $request->user());
            foreach ($files as $type => $entry) {
                $this->storeDocument($hotel, (string) $type, $entry['file'], $data['documents'][$type], $request);
            }

            return $hotel;
        });
        $this->log('pms_hotel_created', $hotel, "PMS account {$hotel->code} saved for {$hotel->name}");

        return $this->openAccount($hotel);
    }

    /** Try again for an account that is saved here but not opened in the PMS yet. */
    public function open(PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::DRAFT, 404);

        return $this->openAccount($hotel);
    }

    public function show(PmsHotel $hotel)
    {
        $hotel->load(['property:id,name,slug,status', 'documents.reviewer:id,name', 'payments.recorder:id,name']);

        return view('admin.pms.show', [
            'hotel'      => $hotel,
            'configured' => $this->client->isConfigured(),
            'problems'   => $hotel->bookings()->with('booking:id,booking_reference,guest_name,check_in,check_out,status')
                ->where(fn ($q) => $q->whereIn('state', [PmsBooking::DUE, PmsBooking::REFUSED])->orWhere('overbooked', true))
                ->latest('updated_at')->limit(50)->get(),
            'sent'       => $hotel->bookings()->where('state', PmsBooking::SENT)->count(),
        ]);
    }

    public function edit(PmsHotel $hotel)
    {
        return view('admin.pms.form', $this->formData($hotel));
    }

    public function update(Request $request, PmsHotel $hotel): RedirectResponse
    {
        $this->cleanDomain($request);
        $data = $this->withMenus($request->validate($this->rules($hotel), self::MESSAGES));

        return $this->attempt($hotel, function () use ($hotel, $data) {
            $this->accounts->update($hotel, $data);
            $this->log('pms_hotel_updated', $hotel, "PMS account {$hotel->code} changed");

            return 'Changes saved.';
        }, back: false);
    }

    public function suspend(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $stop = $request->validate(['suspended' => 'required|boolean'])['suspended'];

        return $this->attempt($hotel, function () use ($hotel, $stop) {
            $this->accounts->setSuspended($hotel, (bool) $stop);
            $this->log($stop ? 'pms_hotel_suspended' : 'pms_hotel_resumed', $hotel, "PMS account {$hotel->code} " . ($stop ? 'suspended' : 'allowed again'));

            return $stop ? 'The hotel cannot work in the PMS now.' : 'The hotel can work in the PMS again.';
        });
    }

    public function close(PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);

        return $this->attempt($hotel, function () use ($hotel) {
            $this->accounts->close($hotel);
            $this->log('pms_hotel_closed', $hotel, "PMS account {$hotel->code} closed");

            return 'The account is closed. Its bills and history are kept.';
        });
    }

    public function reopen(PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::CLOSED, 404);

        return $this->attempt($hotel, function () use ($hotel) {
            $this->accounts->reopen($hotel);
            $this->log('pms_hotel_reopened', $hotel, "PMS account {$hotel->code} opened again");

            return 'The account is open again.';
        });
    }

    /** Out of the lists and locked in the PMS. Nothing is erased, so it can be put back. */
    public function destroy(Request $request, PmsHotel $hotel): RedirectResponse
    {
        $request->validate(['code' => ['required', Rule::in([$hotel->code])]], ['code.*' => "Write {$hotel->code} to delete this account."]);

        return $this->attempt($hotel, function () use ($hotel) {
            if ($hotel->state === PmsHotel::OPEN) {
                $this->accounts->close($hotel);
            }
            $hotel->delete();
            $this->log('pms_hotel_deleted', $hotel, "PMS account {$hotel->code} of {$hotel->name} deleted");

            return "{$hotel->name} is deleted. You find it under Deleted and can put it back.";
        }, to: route('admin.pms.index'));
    }

    public function restore(int $id): RedirectResponse
    {
        $hotel = PmsHotel::onlyTrashed()->findOrFail($id);
        $hotel->restore();
        $this->log('pms_hotel_restored', $hotel, "PMS account {$hotel->code} of {$hotel->name} put back");

        return redirect()->route('admin.pms.show', $hotel)->with('success', $hotel->state === PmsHotel::CLOSED ? 'The account is back. Press "Open again" to let its staff work.' : 'The account is back.');
    }

    public function payment(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $data = $request->validate([
            'amount'     => 'required|numeric|min:1|max:99999999',
            'method'     => 'required|string|max:50',
            'reference'  => 'nullable|string|max:100',
            'paid_until' => 'nullable|date|after_or_equal:' . site_today(),
        ]);

        return $this->attempt($hotel, function () use ($hotel, $data, $request) {
            $this->accounts->recordPayment($hotel, $data, $request->user());
            $this->log('pms_payment_recorded', $hotel, "PMS payment of {$data['amount']} BDT recorded for {$hotel->code}");

            return 'Payment recorded.';
        });
    }

    /** More or less time without a payment, for example until the owner can pay. */
    public function extend(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $data = $request->validate(['expires_on' => 'required|date_format:Y-m-d|after_or_equal:' . site_today(), 'reason' => 'required|string|min:3|max:150']);
        $old  = $hotel->expires_on?->toDateString() ?? 'no end date';

        return $this->attempt($hotel, function () use ($hotel, $data, $old) {
            $this->accounts->setExpiry($hotel, $data['expires_on']);
            $this->log('pms_hotel_extended', $hotel, "PMS account {$hotel->code} end date {$old} to {$data['expires_on']}: {$data['reason']}");

            return "{$hotel->name} is valid until " . $hotel->expires_on->format('d M Y') . '.' . ($hotel->subscription_status === 'SUSPENDED' ? ' It is still suspended.' : '');
        });
    }

    public function passwordLink(PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);

        return $this->attempt($hotel, function () use ($hotel) {
            session()->flash('password_link', $this->accounts->newPasswordLink($hotel));
            $this->log('pms_password_link', $hotel, "New owner password link made for {$hotel->code}");

            return "A new link was sent to {$hotel->owner_email}.";
        }, to: route('admin.pms.show', $hotel));
    }

    /** Opens the hotel's PMS in this browser. The PMS records who came in and why. */
    public function supportLogin(Request $request, PmsHotel $hotel): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN, 404);
        $reason = $request->validate(['reason' => 'required|string|min:5|max:255'])['reason'];

        try {
            $url = $this->accounts->supportUrl($hotel, $request->user(), $reason);
        } catch (PmsRefused | PmsUnreachable $e) {
            return redirect()->route('admin.pms.show', $hotel)->with('error', $e->getMessage());
        }
        $this->log('pms_support_login', $hotel, "Opened the PMS of {$hotel->code}: {$reason}");

        return redirect()->away($url);
    }

    /** Send the room types and every booking the PMS did not take, now. */
    public function resend(PmsHotel $hotel, BookingSync $bookings): RedirectResponse
    {
        abort_unless($hotel->state === PmsHotel::OPEN && $hotel->property_id, 404);

        return $this->attempt($hotel, function () use ($hotel, $bookings) {
            $hotel->bookings()->where('state', PmsBooking::REFUSED)->update(['state' => PmsBooking::DUE]);
            $hotel->bookings()->where('state', PmsBooking::DUE)->update(['next_attempt_at' => null, 'attempts' => 0]);
            $this->accounts->sendRooms($hotel);
            if ($hotel->rooms_pending) {
                throw new PmsUnreachable((string) $hotel->last_error);
            }
            // The rest follows within a minute, see pms:deliver.
            $hotel->bookings()->where('state', PmsBooking::DUE)->orderBy('id')->limit(20)->pluck('booking_id')->each(fn ($id) => $bookings->deliver((int) $id));
            $left = $hotel->bookings()->whereIn('state', [PmsBooking::DUE, PmsBooking::REFUSED])->count();

            return $left === 0 ? 'Rooms and bookings are up to date in the PMS.' : "Sent. {$left} booking(s) are still waiting; see the list below.";
        });
    }

    public function refresh(): RedirectResponse
    {
        try {
            $count = $this->accounts->refreshAll();
        } catch (PmsRefused | PmsUnreachable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Live status read for {$count} hotel(s).");
    }

    public function storeDocumentFor(Request $request, PmsHotel $hotel): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(config('pms.documents')))]] + $this->documentRules('', required: true));
        $this->storeDocument($hotel, $data['type'], $request->file('file'), $data, $request);
        $this->log('pms_document_added', $hotel, config("pms.documents.{$data['type']}.label") . " added for {$hotel->code}");

        return redirect()->route('admin.pms.show', $hotel)->with('success', 'Paper added.');
    }

    public function document(PmsDocument $document)
    {
        abort_unless(Storage::disk(PmsDocument::DISK)->exists($document->path), 404);
        $this->log('pms_document_viewed', $document->hotel, "{$document->label} of {$document->hotel->code} opened");

        return Storage::disk(PmsDocument::DISK)->response($document->path, $document->original_name, [
            'Content-Type'  => $document->mime,
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function reviewDocument(Request $request, PmsDocument $document): RedirectResponse
    {
        $data = $request->validate([
            'status'      => ['required', Rule::in([PmsDocument::APPROVED, PmsDocument::REJECTED])],
            'review_note' => 'nullable|string|max:500|required_if:status,' . PmsDocument::REJECTED,
        ], ['review_note.required_if' => 'Write why the paper is rejected.']);

        $document->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        $this->log('pms_document_' . $data['status'], $document->hotel, "{$document->label} of {$document->hotel->code} {$data['status']}");

        return redirect()->route('admin.pms.show', $document->pms_hotel_id)->with('success', "{$document->label}: {$data['status']}.");
    }

    private function openAccount(PmsHotel $hotel): RedirectResponse
    {
        return $this->attempt($hotel, function () use ($hotel) {
            session()->flash('password_link', $this->accounts->open($hotel));
            $this->log('pms_hotel_opened', $hotel, "PMS account {$hotel->code} opened for {$hotel->name}");

            return "The account is open. The password link was sent to {$hotel->owner_email}.";
        }, back: false);
    }

    private function storeDocument(PmsHotel $hotel, string $type, UploadedFile $file, array $data, Request $request): void
    {
        $hotel->documents()->create([
            'type'          => $type,
            'number'        => $data['number'] ?? null,
            'expires_on'    => $data['expires_on'] ?? null,
            'path'          => $file->store("pms-documents/{$hotel->id}", PmsDocument::DISK),
            'original_name' => mb_substr($file->getClientOriginalName(), -200),
            'mime'          => (string) $file->getMimeType(),
            'size'          => (int) $file->getSize(),
            'uploaded_by'   => $request->user()->id,
        ]);
    }

    private function cleanDomain(Request $request): void
    {
        if ($request->has('domain') && (is_string($request->input('domain')) || $request->input('domain') === null)) {
            $request->merge(['domain' => PmsHotel::cleanDomain($request->input('domain'))]);
        }
    }

    private function rules(?PmsHotel $hotel = null): array
    {
        $opened = $hotel && $hotel->state !== PmsHotel::DRAFT;

        return [
            'name'        => 'required|string|max:255',
            'star_rating' => 'required|integer|min:0|max:7',
            'phone'       => 'required|string|max:50',
            'email'       => 'nullable|email|max:255',
            'address'     => 'required|string|max:500',
            'city'        => 'required|string|max:100',
            // Once linked, bookings belong to that hotel, so the link stays.
            'property_id' => $hotel?->property_id ? 'exclude' : ['nullable', 'integer', Rule::exists('properties', 'id'), Rule::unique('pms_hotels')->ignore($hotel)],
            // The owner's sign-in belongs to the owner after opening.
            'owner_name'  => $opened ? 'exclude' : 'required|string|max:255',
            'owner_email' => $opened ? 'exclude' : 'required|email|max:255',
            'owner_phone' => $opened ? 'exclude' : 'required|string|max:30',
            'package_id'                => ['nullable', 'integer', Rule::exists('pms_packages', 'id')],
            'plan'                      => 'nullable|required_without:package_id|string|max:50',
            'monthly_fee'               => 'required|numeric|min:0|max:99999999',
            // Without an end date a hotel is never locked, so only a free one may have none.
            'expires_on'                => [Rule::requiredIf((float) request('monthly_fee') > 0), 'nullable', 'date'],
            'subscription_status'       => ['required', Rule::in(['ACTIVE', 'TRIAL', 'SUSPENDED', 'EXPIRED'])],
            'tax_percentage'            => 'required|numeric|min:0|max:100',
            'service_charge_percentage' => 'required|numeric|min:0|max:100',
            'domain'                    => ['nullable', 'string', 'max:191', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/D', Rule::unique('pms_hotels')->ignore($hotel)],
            'notes'                     => 'nullable|string|max:2000',
        ] + self::menuRules();
    }

    public static function menuRules(): array
    {
        return [
            'modules'    => 'required|array|min:1',
            'modules.*'  => ['string', 'distinct', Rule::in(array_keys(config('pms.modules')))],
            'menus_sent' => 'nullable|boolean',
            'menus'      => 'nullable|array',
            'menus.*'    => ['string', Rule::in(collect(config('pms.menus'))->flatMap(fn (array $list) => array_keys($list))->all())],
        ];
    }

    /** Turn the menu tick boxes into the menus that are off, and name the plan after its package. */
    private function withMenus(array $data): array
    {
        if (! empty($data['menus_sent'])) {
            $data = PmsPackage::menusFrom($data['modules'], $data['menus'] ?? []) + $data;
        }
        if (! empty($data['package_id'])) {
            $data['plan'] = PmsPackage::whereKey($data['package_id'])->value('name');
        }
        unset($data['menus'], $data['menus_sent']);

        return $data;
    }

    private function documentRules(string $prefix, bool $required = false): array
    {
        $rules = [
            $prefix . 'number'     => 'nullable|string|max:100',
            $prefix . 'expires_on' => 'nullable|date',
            $prefix . 'file'       => [$required ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ];

        return $required ? $rules : ['documents' => 'nullable|array:' . implode(',', array_keys(config('pms.documents')))] + $rules;
    }

    private function formData(PmsHotel $hotel): array
    {
        return [
            'hotel'      => $hotel,
            'properties' => $hotel->exists && $hotel->property_id ? collect() : $this->freeProperties()->orderBy('name')->get(['id', 'name', 'city']),
            'packages'   => PmsPackage::where('is_active', true)->orWhere('id', $hotel->package_id)->orderBy('monthly_fee')->get(),
            'configured' => $this->client->isConfigured(),
        ];
    }

    private function freeProperties()
    {
        return Property::whereNotIn('id', PmsHotel::withTrashed()->whereNotNull('property_id')->select('property_id'));
    }

    /** @return list<string> */
    private function suggestedModules(int $stars): array
    {
        return collect(config('pms.modules_by_stars'))->filter(fn ($m, int $from) => $from <= $stars)->last();
    }
}
