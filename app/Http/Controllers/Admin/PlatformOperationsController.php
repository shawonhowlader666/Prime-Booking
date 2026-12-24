<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BannedIp;
use App\Models\PaymentTransaction;
use App\Models\PriceAlert;
use App\Models\SearchLog;
use App\Models\VendorSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Operational registers an administrator needs for full control of the platform:
 * partner plan requests, every gateway payment attempt, guest price alerts,
 * what guests search for, and blocked network addresses.
 */
class PlatformOperationsController extends Controller
{
    // ── Partner plan requests ────────────────────────────────────────────

    public function subscriptions(Request $request)
    {
        $query = panel_search(VendorSubscription::with('vendor:id,name,email,phone'), ['vendor.name', 'vendor.email', 'vendor.phone'])->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $subscriptions = $query->paginate(per_page())->withQueryString();

        $stats = [
            'pending'   => VendorSubscription::where('status', 'pending')->count(),
            'active'    => VendorSubscription::where('status', 'active')->count(),
            'cancelled' => VendorSubscription::where('status', 'cancelled')->count(),
            'revenue'   => (float) VendorSubscription::where('status', 'active')->sum('price'),
        ];

        return view('admin.operations.subscriptions', compact('subscriptions', 'stats'));
    }

    /** The plan fee was received: the requested plan replaces the vendor's current one, starting now. */
    public function approveSubscription(Request $request, $id)
    {
        $subscription = VendorSubscription::findOrFail($id);

        if ($subscription->status !== 'pending') {
            return back()->with('error', 'Only a pending plan request can be activated.');
        }

        DB::transaction(function () use ($subscription) {
            VendorSubscription::where('vendor_id', $subscription->vendor_id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            $subscription->update([
                'status'    => 'active',
                'starts_at' => now(),
                'ends_at'   => $subscription->billing_cycle === 'yearly' ? now()->addYear() : now()->addMonth(),
            ]);
        });

        $this->audit('subscription_activated', 'VendorSubscription', $subscription->id,
            "Plan \"{$subscription->plan_name}\" activated for vendor #{$subscription->vendor_id}");

        return back()->with('success', "{$subscription->plan_name} is now active for this partner.");
    }

    public function rejectSubscription(Request $request, $id)
    {
        $subscription = VendorSubscription::findOrFail($id);

        if (! in_array($subscription->status, ['pending', 'active'], true)) {
            return back()->with('error', 'This plan is already closed.');
        }

        $was = $subscription->status;
        $subscription->update(['status' => 'cancelled']);

        $this->audit('subscription_cancelled', 'VendorSubscription', $subscription->id,
            "Plan \"{$subscription->plan_name}\" ({$was}) cancelled for vendor #{$subscription->vendor_id}");

        return back()->with('success', $was === 'pending' ? 'Plan request declined.' : 'Active plan cancelled.');
    }

    // ── Gateway payment attempts ─────────────────────────────────────────

    public function transactions(Request $request)
    {
        $query = PaymentTransaction::with('booking:id,booking_reference,guest_name,property_id')->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('gateway') && $request->gateway !== 'all') {
            $query->where('gateway_code', $request->gateway);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('txn_id', 'like', "%{$search}%")
                  ->orWhereHas('booking', fn ($b) => $b->where('booking_reference', 'like', "%{$search}%")
                      ->orWhere('guest_name', 'like', "%{$search}%"));
            });
        }
        if ($from = filter_date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = filter_date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $transactions = $query->paginate(per_page())->withQueryString();

        $stats = [
            'verified_amount' => (float) PaymentTransaction::where('status', 'verified')->sum('amount'),
            'verified'        => PaymentTransaction::where('status', 'verified')->count(),
            'failed'          => PaymentTransaction::whereIn('status', ['failed', 'cancelled'])->count(),
            'initiated'       => PaymentTransaction::where('status', 'initiated')->count(),
        ];

        $gateways = PaymentTransaction::query()->select('gateway_code')->distinct()->orderBy('gateway_code')->pluck('gateway_code');

        return view('admin.operations.transactions', compact('transactions', 'stats', 'gateways'));
    }

    // ── Guest price alerts ───────────────────────────────────────────────

    public function priceAlerts(Request $request)
    {
        $query = PriceAlert::with(['property:id,name,city', 'user:id,name'])->latest('id');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhereHas('property', fn ($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        $alerts = $query->paginate(per_page())->withQueryString();

        $stats = [
            'total'    => PriceAlert::count(),
            'active'   => PriceAlert::where('status', 'active')->count(),
            'notified' => PriceAlert::whereNotNull('last_notified_at')->count(),
        ];

        return view('admin.operations.price-alerts', compact('alerts', 'stats'));
    }

    public function destroyPriceAlert($id)
    {
        PriceAlert::findOrFail($id)->delete();

        return back()->with('success', 'Price alert removed.');
    }

    // ── What guests search for ───────────────────────────────────────────

    public function searchInsights(Request $request)
    {
        $days  = in_array((int) $request->get('days', 30), [7, 30, 90, 365], true) ? (int) $request->get('days', 30) : 30;
        $since = now()->subDays($days);

        $topDestinations = SearchLog::where('created_at', '>=', $since)
            ->whereNotNull('resolved_city')->where('resolved_city', '!=', '')
            ->select('resolved_city', DB::raw('COUNT(*) as searches'), DB::raw('AVG(result_count) as avg_results'),
                DB::raw('SUM(CASE WHEN resulted_in_booking = 1 THEN 1 ELSE 0 END) as bookings'))
            ->groupBy('resolved_city')->orderByDesc('searches')->limit(20)->get();

        $noResults = SearchLog::where('created_at', '>=', $since)
            ->where('result_count', 0)
            ->whereNotNull('query')->where('query', '!=', '')
            ->select('query', DB::raw('COUNT(*) as searches'), DB::raw('MAX(created_at) as last_at'))
            ->groupBy('query')->orderByDesc('searches')->limit(20)->get();

        $total = SearchLog::where('created_at', '>=', $since)->count();

        $stats = [
            'total'      => $total,
            'no_results' => SearchLog::where('created_at', '>=', $since)->where('result_count', 0)->count(),
            'booked'     => SearchLog::where('created_at', '>=', $since)->where('resulted_in_booking', 1)->count(),
        ];

        $recent = panel_search(SearchLog::where('created_at', '>=', $since), ['query'])->latest('id')->paginate(per_page())->withQueryString();

        return view('admin.operations.search-insights', compact('topDestinations', 'noResults', 'stats', 'recent', 'days'));
    }

    // ── Blocked network addresses ────────────────────────────────────────

    public function bannedIps()
    {
        $ips = panel_search(BannedIp::query(), ['ip_address', 'reason'])->latest('id')->paginate(per_page())->withQueryString();

        return view('admin.operations.banned-ips', compact('ips'));
    }

    public function storeBannedIp(Request $request)
    {
        $validated = $request->validate([
            'ip_address' => 'required|ip|unique:banned_ips,ip_address',
            'reason'     => 'nullable|string|max:255',
        ]);

        if ($validated['ip_address'] === $request->ip()) {
            return back()->with('error', 'That is the address you are using right now. Blocking it would lock you out.');
        }

        $ban = new BannedIp();
        $ban->ip_address = $validated['ip_address'];
        $ban->reason     = $validated['reason'] ?? null;
        $ban->banned_by  = auth()->id();
        $ban->save();

        Cache::forget('pb_banned_ips');
        $this->audit('ip_banned', 'BannedIp', $ban->id, "IP {$ban->ip_address} blocked" . ($ban->reason ? ": {$ban->reason}" : ''));

        return back()->with('success', "{$ban->ip_address} is blocked from the website.");
    }

    public function destroyBannedIp($id)
    {
        $ban = BannedIp::findOrFail($id);
        $ip  = $ban->ip_address;
        $ban->delete();

        Cache::forget('pb_banned_ips');
        $this->audit('ip_unbanned', 'BannedIp', (int) $id, "IP {$ip} unblocked");

        return back()->with('success', "{$ip} can reach the website again.");
    }

    private function audit(string $action, string $modelType, int $modelId, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'user_name'   => auth()->user()?->name ?? 'Admin',
                'action'      => $action,
                'model_type'  => $modelType,
                'model_id'    => $modelId,
                'description' => $description,
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            // The audit trail must never block the action itself.
        }
    }
}
