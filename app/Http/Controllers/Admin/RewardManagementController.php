<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RewardPayoutRequest;
use App\Models\RewardPointLot;
use App\Models\RewardTransaction;
use App\Models\UserReward;
use App\Models\SiteSetting;
use App\Services\RewardPointService;
use Illuminate\Http\Request;

class RewardManagementController extends Controller
{
    public function index(Request $request, RewardPointService $rewardService)
    {
        $status = $request->input('status', 'all');
        $query = panel_search(RewardPayoutRequest::with('user'), ['account_number', 'account_name', 'user.name', 'user.email', 'user.phone'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $payouts = $query->paginate(per_page())->withQueryString();

        $stats = [
            'total_points_in_circulation' => (int) UserReward::sum('points_balance'),
            'total_points_redeemed'       => (int) UserReward::sum('total_redeemed_points'),
            'pending_payouts_count'       => RewardPayoutRequest::where('status', 'pending')->count(),
            'pending_payouts_amount'      => (float) RewardPayoutRequest::where('status', 'pending')->sum('amount'),
            'approved_payouts_amount'     => (float) RewardPayoutRequest::where('status', 'approved')->sum('amount'),
            'spend_per_point'             => $rewardService->getSpendPerPoint(),
            'point_value_bdt'             => $rewardService->getPointValueInBdt(),
            'min_redemption_points'       => $rewardService->getMinRedemptionPoints(),
            'payout_gateways'             => array_keys($rewardService->getPayoutGateways()),
            'validity_months'             => $rewardService->getValidityMonths(),
            'release_days'                => $rewardService->getReleaseDays(),
            'max_redeem_percent'          => $rewardService->getMaxRedeemPercent(),
            'expiry_notice_days'          => $rewardService->getExpiryNoticeDays(),
            'pending_points'              => (int) RewardPointLot::where('status', RewardPointLot::PENDING)->sum('points'),
            'expired_points'              => (int) -RewardTransaction::where('type', 'expired')->sum('points'),
        ];

        // Every member's points: usable now, waiting for the stay to end, earned and spent so far.
        $memberSearch = trim((string) $request->query('member', ''));
        $pendingLots  = RewardPointLot::where('status', RewardPointLot::PENDING)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(points) as pending_points');

        $members = \App\Models\User::query()
            ->leftJoin('user_rewards', 'user_rewards.user_id', '=', 'users.id')
            ->leftJoinSub($pendingLots, 'pending_lots', 'pending_lots.user_id', '=', 'users.id')
            ->where(fn ($q) => $q->where('users.role', 'customer')->orWhereNotNull('user_rewards.id'))
            ->when($memberSearch !== '', function ($q) use ($memberSearch) {
                $like = '%' . addcslashes($memberSearch, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like)->orWhere('users.phone', 'like', $like));
            })
            ->select('users.id', 'users.name', 'users.email', 'users.phone')
            ->selectRaw('COALESCE(user_rewards.points_balance, 0) as points_balance')
            ->selectRaw('COALESCE(user_rewards.total_earned_points, 0) as total_earned_points')
            ->selectRaw('COALESCE(user_rewards.total_redeemed_points, 0) as total_redeemed_points')
            ->selectRaw('COALESCE(pending_lots.pending_points, 0) as pending_points')
            ->orderByDesc('points_balance')->orderByDesc('pending_points')->orderBy('users.id')
            ->paginate(per_page(), ['*'], 'members_page')
            ->withQueryString();

        return view('admin.rewards.index', compact('payouts', 'stats', 'status', 'members', 'memberSearch'));
    }

    public function updateSettings(Request $request, RewardPointService $rewardService)
    {
        $request->validate([
            'reward_spend_per_point'        => 'required|numeric|min:1',
            'reward_point_value_bdt'        => 'required|numeric|min:0.1',
            'reward_min_redemption_points'  => 'required|integer|min:1',
            'reward_payout_gateways'        => 'required|array|min:1',
            'reward_payout_gateways.*'      => ['string', \Illuminate\Validation\Rule::in(array_keys(RewardPointService::PAYOUT_GATEWAYS))],
            // Left out of a request = keep the current value.
            'reward_points_validity_months' => 'sometimes|required|integer|min:0|max:120',
            'reward_release_days'           => 'sometimes|required|integer|min:0|max:90',
            'reward_max_redeem_percent'     => 'sometimes|required|numeric|min:1|max:100',
            'reward_expiry_notice_days'     => 'sometimes|required|integer|min:0|max:90',
        ], [
            'reward_payout_gateways.required' => 'Keep at least one payout method switched on.',
        ]);

        SiteSetting::set('reward_spend_per_point', $request->reward_spend_per_point);
        SiteSetting::set('reward_point_value_bdt', $request->reward_point_value_bdt);
        SiteSetting::set('reward_min_redemption_points', $request->reward_min_redemption_points);
        SiteSetting::set('reward_payout_gateways', implode(',', array_unique($request->reward_payout_gateways)));

        if ($request->has('reward_release_days')) {
            SiteSetting::set('reward_release_days', (int) $request->reward_release_days);
        }
        if ($request->has('reward_max_redeem_percent')) {
            SiteSetting::set('reward_max_redeem_percent', $request->reward_max_redeem_percent);
        }
        if ($request->has('reward_expiry_notice_days')) {
            SiteSetting::set('reward_expiry_notice_days', (int) $request->reward_expiry_notice_days);
        }

        // A new validity period reaches points guests already hold: switched on, every point
        // without a date gets the full period from today; switched off, nothing expires.
        if ($request->has('reward_points_validity_months')) {
            $months = (int) $request->reward_points_validity_months;
            if ($months !== $rewardService->getValidityMonths()) {
                SiteSetting::set('reward_points_validity_months', $months);
                $rewardService->applyValidityToOpenLots();
            }
        }

        return back()->with('success', '✅ Reward loyalty rules updated successfully!');
    }

    public function approvePayout(Request $request, $id, RewardPointService $rewardService)
    {
        $request->validate(['admin_note' => 'nullable|string|max:500']);
        $payout = RewardPayoutRequest::findOrFail($id);
        if (! $rewardService->approvePayout($payout, $request->input('admin_note') ?: 'Approved and paid by Admin')) {
            return back()->with('error', "Payout #{$id} was already processed.");
        }

        return back()->with('success', "✅ Payout #{$id} of ৳{$payout->amount} approved successfully!");
    }

    public function rejectPayout(Request $request, $id, RewardPointService $rewardService)
    {
        $request->validate(['admin_note' => 'nullable|string|max:500']);
        $payout = RewardPayoutRequest::findOrFail($id);
        $reason = $request->input('admin_note') ?: 'Account details invalid or unverified';
        if (! $rewardService->rejectPayout($payout, $reason)) {
            return back()->with('error', "Payout #{$id} was already processed.");
        }

        return back()->with('success', "❌ Payout #{$id} rejected and {$payout->points} Points refunded to user.");
    }
}
