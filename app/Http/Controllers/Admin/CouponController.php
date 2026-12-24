<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = panel_search(Coupon::query(), ['code'])->latest()->paginate(per_page())->withQueryString();

        // Counted over all coupons, not over the page in view.
        $stats = [
            'total'   => Coupon::count(),
            'active'  => Coupon::where('status', 'active')->count(),
            'used'    => (int) Coupon::sum('used_count'),
            'percent' => Coupon::where('type', 'percentage')->count(),
        ];

        return view('admin.coupons.index', compact('coupons', 'stats'));
    }

    /** One rule set for adding and editing, so an edit can never save what an add refuses. */
    private function validated(Request $request, ?int $id = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $percent = $request->input('type') === 'percentage';

        return $request->validate([
            'code'           => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', \Illuminate\Validation\Rule::unique('coupons', 'code')->ignore($id)],
            'type'           => 'required|in:fixed,percentage',
            'amount'         => $percent ? 'required|numeric|min:1|max:100' : 'required|numeric|min:1|max:9999999',
            'min_spend'      => 'nullable|numeric|min:0|max:999999999',
            'max_discount'   => 'nullable|numeric|min:1|max:999999999',
            'expires_at'     => 'nullable|date',
            'usage_limit'    => 'nullable|integer|min:1|max:100000000',
            'per_user_limit' => 'nullable|integer|min:1|max:1000',
            'status'         => 'nullable|in:active,inactive',
        ], [
            'code.regex'  => 'Use only letters, numbers, "-" and "_" in the code.',
            'amount.max'  => $percent ? 'A percentage coupon cannot be more than 100%.' : 'The amount is too large.',
        ]);
    }

    private function attributes(array $data): array
    {
        return [
            'code'           => $data['code'],
            'type'           => $data['type'],
            'amount'         => $data['amount'],
            'min_spend'      => $data['min_spend'] ?? 0,
            // A cap only means something for a percentage code.
            'max_discount'   => $data['type'] === 'percentage' ? ($data['max_discount'] ?? null) : null,
            'expires_at'     => $data['expires_at'] ?? null,
            'usage_limit'    => $data['usage_limit'] ?? null,
            'per_user_limit' => $data['per_user_limit'] ?? null,
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        Coupon::create($this->attributes($data) + ['used_count' => 0, 'status' => 'active']);

        return back()->with('success', 'Coupon "' . $data['code'] . '" created successfully!');
    }

    public function update(Request $request, $id)
    {
        $coupon = Coupon::findOrFail($id);
        $data   = $this->validated($request, (int) $coupon->id);

        $coupon->update($this->attributes($data) + ['status' => $data['status'] ?? $coupon->status]);

        return back()->with('success', 'Coupon updated successfully!');
    }

    public function toggle($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->update(['status' => $coupon->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', 'Coupon "' . $coupon->code . '" is now ' . $coupon->status . '.');
    }

    public function destroy($id)
    {
        try {
            $coupon = Coupon::findOrFail($id);
            $code   = $coupon->code;
            $coupon->delete();
            return back()->with('success', 'Coupon "' . $code . '" deleted.');
        } catch (\Exception $e) {
            return back()->with('error', 'Delete failed.');
        }
    }
}
