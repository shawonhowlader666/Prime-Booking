<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $query = panel_search(Payout::with('vendor'), ['vendor_name', 'reference_number', 'account_number', 'vendor.name', 'vendor.email'])->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', filter_date('start_date') ?? '0001-01-01');
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', filter_date('end_date') ?? '9999-12-31');
        }

        $payouts = $query->paginate(per_page())->withQueryString();

        // The cards follow the filter, over all its pages.
        $sums = (clone $query)->reorder()->toBase()
            ->selectRaw("COALESCE(SUM(amount), 0) AS volume, COALESCE(SUM(CASE WHEN status = 'paid' THEN amount END), 0) AS paid, COALESCE(SUM(CASE WHEN status = 'pending' THEN amount END), 0) AS pending, COUNT(CASE WHEN status = 'pending' THEN 1 END) AS waiting")
            ->first();

        // Whoever owns a hotel can be paid: vendors, and staff accounts that run platform hotels.
        $payees = User::where(fn ($q) => $q->where('role', 'vendor')->orWhereHas('properties'))
            ->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.payouts.index', compact('payouts', 'payees', 'sums'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // A payout always belongs to an account. Without one it was never taken off anybody's
            // balance, so the same money could be asked for and paid again.
            'vendor_id'        => 'required|integer|exists:users,id',
            'amount'           => 'required|numeric|min:1|max:99999999',
            'payment_method'   => 'required|string|max:100',
            'account_details'  => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'notes'            => 'nullable|string|max:2000',
        ], [], ['vendor_id' => 'vendor']);

        $accounting = app(\App\Services\AccountingService::class);

        $error = DB::transaction(function () use ($validated, $accounting): ?string {
            // Lock the payee so two payouts recorded together cannot both pass the balance check.
            $payee = User::whereKey($validated['vendor_id'])->lockForUpdate()->first();
            if (! $payee || ! ($payee->role === 'vendor' || $payee->properties()->exists())) {
                return 'Choose an account that owns at least one property.';
            }

            $available = (float) $accounting->getSingleVendorAccounting((int) $payee->id)['withdrawable_balance'];
            if ((float) $validated['amount'] > $available) {
                return "\"{$payee->name}\" can be paid at most ৳" . number_format($available, 2)
                    . ' now (earnings of finished stays, less payouts already paid or waiting). Requested: ৳'
                    . number_format((float) $validated['amount'], 2) . '.';
            }

            Payout::create($validated + ['vendor_name' => $payee->name, 'status' => 'pending']);

            return null;
        });

        if ($error !== null) {
            return back()->withInput()->with('error', $error);
        }

        return back()->with('success', 'Direct Vendor Payout request recorded successfully!');
    }

    public function updateStatus(Request $request, $id)
    {
        $rules = [
            'status' => 'required|in:pending,paid,rejected',
        ];

        // Reference number is MANDATORY when approving a payout — prevents undocumented transfers
        if ($request->status === 'paid') {
            $rules['reference_number'] = 'required|string|min:5|max:100';
        } else {
            $rules['reference_number'] = 'nullable|string|max:100';
        }

        $request->validate($rules);

        $payout = Payout::findOrFail($id);
        $oldStatus = $payout->status;

        // The transfer reference becomes the ledger entry's number, and that number is unique.
        // A reference that is already in the ledger means this transfer was recorded before.
        $reference = trim((string) $request->reference_number);
        if ($request->status === 'paid' && (
            \App\Models\AccountingLedger::where('txn_reference', $reference)->exists()
            || Payout::where('reference_number', $reference)->where('status', 'paid')->whereKeyNot($payout->id)->exists()
        )) {
            return back()->withInput()->with('error', "Reference \"{$reference}\" is already recorded for another transaction. Enter this transfer's own reference number.");
        }

        // A payout is settled exactly once. Re-opening a paid or rejected payout would let the
        // same money be recorded in the ledger twice.
        if ($oldStatus !== 'pending') {
            return back()->with('error', "Payout #{$payout->id} is already " . strtoupper((string) $oldStatus) . ' and cannot be changed.');
        }
        if ($request->status === 'pending') {
            return back();
        }

        // Four-eyes rule for large transfers: only a Super Admin may mark them paid.
        $threshold = (float) config('app.payout_super_admin_threshold', 100000);
        if ($request->status === 'paid' && (float) $payout->amount > $threshold && ! auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Payouts above BDT ' . number_format($threshold) . ' need Super Admin approval.');
        }

        // Never pay out to an archived, banned or suspended vendor without a deliberate unblock.
        if ($request->status === 'paid' && $payout->vendor && ($payout->vendor->trashed() || $payout->vendor->isBlocked())) {
            return back()->with('error', 'This vendor is archived, banned or suspended. Restore the account before paying out.');
        }

        $updateData = [
            'status'           => $request->status,
            'reference_number' => $request->reference_number ?? $payout->reference_number,
        ];

        // Track who processed this and when
        if ($request->status === 'paid' && $oldStatus !== 'paid') {
            $updateData['processed_by'] = auth()->user()->name ?? 'Administrator';
            $updateData['processed_at'] = now();
        }

        $settled = DB::transaction(function () use ($payout, $updateData, $request, $oldStatus) {
            // Re-read under a lock so two admins clicking "paid" together settle it once.
            $locked = Payout::whereKey($payout->id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'pending') {
                return false;
            }
            $payout->update($updateData);

            // Auto-record payout debit transaction in general ledger
            if ($request->status === 'paid' && $oldStatus !== 'paid') {
                app(\App\Services\AccountingService::class)->recordManualEntry([
                    'txn_reference'     => $request->reference_number ?: ('TXN-PO-' . strtoupper(\Illuminate\Support\Str::random(8))),
                    'type'              => 'payout',
                    'category'          => 'vendor_settlement',
                    'vendor_id'         => $payout->vendor_id,
                    'gross_amount'      => (float) $payout->amount,
                    'commission_amount' => 0.00,
                    'gateway_fee'       => 0.00,
                    'net_amount'        => (float) $payout->amount,
                    'payment_method'    => strtolower($payout->payment_method ?? 'bank_transfer'),
                    'description'       => "Disbursed Vendor Settlement Payout #{$payout->id} to {$payout->vendor_name}",
                    'notes'             => "Account: {$payout->account_details} | Ref: " . ($request->reference_number ?? $payout->reference_number),
                ]);
            }

            return true;
        });

        if (! $settled) {
            return back()->with('error', "Payout #{$payout->id} was already settled by someone else a moment ago. Nothing was changed.");
        }

        return back()->with('success', "Payout #{$payout->id} status updated to " . strtoupper($request->status) . " and ledger synced successfully!");
    }
}
