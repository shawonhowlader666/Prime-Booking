<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //

    /**
     * For tests about something else that need a booking confirmed at once: every hotel takes
     * "Pay at the hotel" and asks for no deposit. The deposit rules are in PayAtHotelDepositTest.
     */
    protected function payAtHotelWithoutDeposit(): void
    {
        \App\Models\SiteSetting::set('pay_at_hotel_deposit_percent', '0');
        \App\Models\Property::query()->update(['pay_at_hotel' => true]);
        \App\Models\Property::creating(function ($property) {
            $property->pay_at_hotel ??= true;
        });
    }
}
