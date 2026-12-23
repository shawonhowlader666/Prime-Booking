<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TenantSubscription;
use Illuminate\View\View;

/** The hotel's plan, read only. Prime Booking takes the payment and changes the plan. */
class SubscriptionController extends Controller
{
    public function show(): View
    {
        $hotel = $this->hotel();

        return view('pages.subscription', [
            'hotel' => $hotel,
            'details' => [
                'plan_name' => $hotel->subscription_plan,
                'is_active' => $hotel->isSubscriptionActive(),
                'monthly_fee' => $hotel->monthly_fee,
                'expires_at' => $hotel->subscription_expires_at,
                'days_remaining' => $hotel->daysUntilExpiry(),
                'history' => TenantSubscription::where('hotel_id', $hotel->id)->latest()->limit(50)->get(),
            ],
        ]);
    }
}
