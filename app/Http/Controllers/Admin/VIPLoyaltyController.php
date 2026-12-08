<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\VIPLoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VIPLoyaltyController extends Controller
{
    public function __construct(private readonly VIPLoyaltyService $vip) {}

    /** Tier rules: completed stays, spend (BDT) and discount for each tier. */
    public function settings()
    {
        return view('admin.vip.settings', ['vipSettings' => $this->vip->settings()]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'vip_silver_threshold'   => 'required|integer|min:1|max:1000',
            'vip_gold_threshold'     => 'required|integer|min:1|max:1000',
            'vip_platinum_threshold' => 'required|integer|min:1|max:1000',
            'vip_diamond_threshold'  => 'required|integer|min:1|max:1000',
            'vip_gold_spend'         => 'nullable|numeric|min:0|max:999999999',
            'vip_platinum_spend'     => 'nullable|numeric|min:0|max:999999999',
            'vip_diamond_spend'      => 'nullable|numeric|min:0|max:999999999',
            'vip_bronze_discount'    => 'nullable|numeric|min:0|max:100',
            'vip_silver_discount'    => 'required|numeric|min:0|max:100',
            'vip_gold_discount'      => 'required|numeric|min:0|max:100',
            'vip_platinum_discount'  => 'required|numeric|min:0|max:100',
            'vip_diamond_discount'   => 'required|numeric|min:0|max:100',
        ]);

        // A higher tier must ask for more stays than the tier below it.
        $order = ['silver', 'gold', 'platinum', 'diamond'];
        foreach ($order as $i => $tier) {
            if ($i > 0 && (int) $data["vip_{$tier}_threshold"] <= (int) $data["vip_{$order[$i - 1]}_threshold"]) {
                throw ValidationException::withMessages([
                    "vip_{$tier}_threshold" => ucfirst($tier) . ' must need more stays than ' . ucfirst($order[$i - 1]) . '.',
                ]);
            }
        }

        foreach ($data as $key => $value) {
            if ($value !== null) {
                SiteSetting::set($key, (string) $value);
            }
        }

        return back()->with('success', 'VIP tier rules saved. They apply to the next checkout.');
    }

    /** Every customer with the completed stays, spend and tier the site gives them. */
    public function members(Request $request)
    {
        $search     = trim((string) $request->query('search', ''));
        $tierFilter = (string) $request->query('tier', '');
        $tierFilter = in_array($tierFilter, VIPLoyaltyService::TIERS, true) ? $tierFilter : '';

        $stats = VIPLoyaltyService::qualifying(Booking::query()->whereNotNull('user_id'))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as stays, COALESCE(SUM(COALESCE(total_price, total_amount, 0)), 0) as spend');

        $query = User::query()
            ->where('role', 'customer')
            ->leftJoinSub($stats, 'vip_stats', 'vip_stats.user_id', '=', 'users.id')
            ->select('users.*')
            ->selectRaw('COALESCE(vip_stats.stays, 0) as vip_stays, COALESCE(vip_stats.spend, 0) as vip_spend');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $like)
                ->orWhere('users.email', 'like', $like)
                ->orWhere('users.phone', 'like', $like));
        }

        if ($tierFilter !== '') {
            $query->whereRaw($this->tierSql($tierFilter));
        }

        $users = $query->orderByDesc('vip_stays')->orderByDesc('users.id')->paginate(per_page(15))->withQueryString();

        $users->getCollection()->transform(function (User $user) {
            $user->vip = $this->vip->describe((int) $user->vip_stays, (float) $user->vip_spend);

            return $user;
        });

        return view('admin.vip.members', compact('users', 'search', 'tierFilter'));
    }

    /**
     * The tier rule as SQL over the joined totals. Only numbers from the saved rules are
     * written into the statement.
     */
    private function tierSql(string $tier): string
    {
        $rules = $this->vip->rules();
        $s = 'COALESCE(vip_stats.stays, 0)';
        $p = 'COALESCE(vip_stats.spend, 0)';
        $n = fn (string $t): int => (int) $rules['stays'][$t];
        $m = fn (string $t): float => (float) $rules['spend'][$t];
        $num = fn (float $v): string => number_format($v, 2, '.', '');

        $atLeast = [
            'Silver'   => "({$s} >= {$n('Silver')})",
            'Gold'     => $m('Gold') > 0 ? "({$s} >= {$n('Gold')} OR {$p} >= {$num($m('Gold'))})" : "({$s} >= {$n('Gold')})",
            'Platinum' => $m('Platinum') > 0 ? "({$s} >= {$n('Platinum')} OR {$p} >= {$num($m('Platinum'))})" : "({$s} >= {$n('Platinum')})",
            'Diamond'  => $m('Diamond') > 0 ? "({$s} >= {$n('Diamond')} AND {$p} >= {$num($m('Diamond'))})" : "({$s} >= {$n('Diamond')})",
        ];

        return match ($tier) {
            'Diamond'  => $atLeast['Diamond'],
            'Platinum' => "({$atLeast['Platinum']} AND NOT {$atLeast['Diamond']})",
            'Gold'     => "({$atLeast['Gold']} AND NOT {$atLeast['Platinum']} AND NOT {$atLeast['Diamond']})",
            'Silver'   => "({$atLeast['Silver']} AND NOT {$atLeast['Gold']} AND NOT {$atLeast['Platinum']} AND NOT {$atLeast['Diamond']})",
            default    => "(NOT {$atLeast['Silver']} AND NOT {$atLeast['Gold']} AND NOT {$atLeast['Platinum']} AND NOT {$atLeast['Diamond']})",
        };
    }
}
