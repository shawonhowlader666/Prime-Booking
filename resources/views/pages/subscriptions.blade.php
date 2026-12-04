@extends('layouts.main', ['activePage' => 'subscription'])

@section('title', 'Payments and Subscriptions | Prime Booking')
@section('meta_description', 'Manage saved payment methods, email subscriptions, newsletter frequencies and booking reminders.')

@section('content')
<style>
/* Pb 1:1 3D Card Hover Elevation & Smooth Physics */
.pb-subscription-card {
    background: #ffffff;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    transform: translateZ(0);
}
.pb-subscription-card:hover {
    transform: translateY(-2.5px);
    box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.12), 0 4px 10px -2px rgba(15, 23, 42, 0.06);
    border-color: #cbd5e1 !important;
}
</style>

<div class="py-4" style="background-color: #f7f9fa; min-height: 88vh; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <div style="max-width: 1240px; margin: 0 auto; padding: 0 16px;">
        <div class="row g-4">
            
            {{-- Left User Account Sidebar Navigation (Exact Preservation) --}}
            <div class="col-lg-3 col-md-4" style="max-width: 270px;">
                <x-user-sidebar activePage="subscription" />
            </div>

            {{-- Right Column: 100% 1:1 Parity with Pb Payments and Subscriptions Screenshot --}}
            <div class="col-lg-9 col-md-8">
                
                {{-- ── SECTION 1: PAYMENT METHODS ── --}}
                <h3 class="fw-bold text-dark mb-3" style="font-size: 22px; letter-spacing: -0.3px;">Payment methods</h3>
                
                <div class="pb-subscription-card p-4 mb-5">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-dark fw-semibold" style="font-size: 15px;">Save my credit card information</span>
                            <span class="text-muted" style="cursor: pointer; font-size: 14px;" title="We use 256-bit SSL encryption to securely tokenize your card with zero plaintext storage.">
                                <i class="fa-regular fa-circle-question"></i>
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span id="label_save_card" class="fw-bold" style="font-size: 13.5px; color: {{ $prefs['save_card'] ? '#2067e1' : '#64748b' }}; width: 35px; text-align: right;">{{ $prefs['save_card'] ? 'YES' : 'NO' }}</span>
                            <div class="form-check form-switch m-0 p-0" style="min-height: auto;">
                                <input class="form-check-input subscription-toggle" type="checkbox" role="switch" id="toggle_save_card" @checked($prefs['save_card'])
                                       data-key="save_card" data-label="label_save_card"
                                       style="width: 44px; height: 24px; cursor: pointer;{{ $prefs['save_card'] ? ' background-color: #2067e1; border-color: #2067e1;' : '' }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── SECTION 2: EMAIL SUBSCRIPTIONS ── --}}
                <h3 class="fw-bold text-dark mb-3" style="font-size: 22px; letter-spacing: -0.3px;">Email subscriptions</h3>
                
                {{-- Newsletter Frequency Radio Row (1:1 Exact Parity) --}}
                <div class="pb-subscription-card p-4 mb-3">
                    <div class="fw-bold text-dark mb-3" style="font-size: 14.5px;">Newsletter</div>
                    <div class="d-flex flex-wrap align-items-center gap-4 gap-md-5">
                        <label class="d-flex align-items-center gap-2 m-0" style="cursor: pointer; font-size: 14.5px; color: #334155;">
                            <input type="radio" name="newsletter_freq" value="daily" class="subscription-radio" @checked($prefs['newsletter_frequency'] === 'daily') style="width: 18px; height: 18px; accent-color: #2067e1;">
                            <span @class(['fw-semibold' => $prefs['newsletter_frequency'] === 'daily'])>Daily</span>
                        </label>

                        <label class="d-flex align-items-center gap-2 m-0" style="cursor: pointer; font-size: 14.5px; color: #334155;">
                            <input type="radio" name="newsletter_freq" value="twice_week" class="subscription-radio" @checked($prefs['newsletter_frequency'] === 'twice_week') style="width: 18px; height: 18px; accent-color: #2067e1;">
                            <span @class(['fw-semibold' => $prefs['newsletter_frequency'] === 'twice_week'])>Twice a week</span>
                        </label>

                        <label class="d-flex align-items-center gap-2 m-0" style="cursor: pointer; font-size: 14.5px; color: #334155;">
                            <input type="radio" name="newsletter_freq" value="weekly" class="subscription-radio" @checked($prefs['newsletter_frequency'] === 'weekly') style="width: 18px; height: 18px; accent-color: #2067e1;">
                            <span @class(['fw-semibold' => $prefs['newsletter_frequency'] === 'weekly'])>Weekly</span>
                        </label>

                        <label class="d-flex align-items-center gap-2 m-0" style="cursor: pointer; font-size: 14.5px; color: #334155;">
                            <input type="radio" name="newsletter_freq" value="never" class="subscription-radio" @checked($prefs['newsletter_frequency'] === 'never') style="width: 18px; height: 18px; accent-color: #2067e1;">
                            <span @class(['fw-semibold' => $prefs['newsletter_frequency'] === 'never'])>Never</span>
                        </label>
                    </div>
                </div>

                {{-- Booking Assist Reminders Switch --}}
                <div class="pb-subscription-card p-4 mb-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-dark fw-semibold" style="font-size: 14.5px;">I would like to receive booking assist reminders</span>
                        <div class="d-flex align-items-center gap-3">
                            <span id="label_booking_assist" class="fw-bold" style="font-size: 13.5px; color: {{ $prefs['booking_assist'] ? '#2067e1' : '#64748b' }}; width: 35px; text-align: right;">{{ $prefs['booking_assist'] ? 'YES' : 'NO' }}</span>
                            <div class="form-check form-switch m-0 p-0">
                                <input class="form-check-input subscription-toggle" type="checkbox" role="switch" id="toggle_booking_assist" @checked($prefs['booking_assist'])
                                       data-key="booking_assist" data-label="label_booking_assist"
                                       style="width: 44px; height: 24px; cursor: pointer;{{ $prefs['booking_assist'] ? ' background-color: #2067e1; border-color: #2067e1;' : '' }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pb Promotions Email Switch --}}
                <div class="pb-subscription-card p-4 mb-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-dark fw-semibold" style="font-size: 14.5px;">I would like to receive emails about Prime promotions</span>
                        <div class="d-flex align-items-center gap-3">
                            <span id="label_promo_emails" class="fw-bold" style="font-size: 13.5px; color: {{ $prefs['promo_emails'] ? '#2067e1' : '#64748b' }}; width: 35px; text-align: right;">{{ $prefs['promo_emails'] ? 'YES' : 'NO' }}</span>
                            <div class="form-check form-switch m-0 p-0">
                                <input class="form-check-input subscription-toggle" type="checkbox" role="switch" id="toggle_promo_emails" @checked($prefs['promo_emails'])
                                       data-key="promo_emails" data-label="label_promo_emails"
                                       style="width: 44px; height: 24px; cursor: pointer;{{ $prefs['promo_emails'] ? ' background-color: #2067e1; border-color: #2067e1;' : '' }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Upcoming Trip Offers Switch (1:1 Exact Parity) --}}
                <div class="pb-subscription-card p-4 mb-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-dark fw-semibold" style="font-size: 14.5px;">I would like to know about information and offers related to my upcoming trip</span>
                        <div class="d-flex align-items-center gap-3">
                            <span id="label_trip_offers" class="fw-bold" style="font-size: 13.5px; color: {{ $prefs['trip_offers'] ? '#2067e1' : '#64748b' }}; width: 35px; text-align: right;">{{ $prefs['trip_offers'] ? 'YES' : 'NO' }}</span>
                            <div class="form-check form-switch m-0 p-0">
                                <input class="form-check-input subscription-toggle" type="checkbox" role="switch" id="toggle_trip_offers" @checked($prefs['trip_offers'])
                                       data-key="trip_offers" data-label="label_trip_offers"
                                       style="width: 44px; height: 24px; cursor: pointer;{{ $prefs['trip_offers'] ? ' background-color: #2067e1; border-color: #2067e1;' : '' }}">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

{{-- Saves each change to the account; a failed save puts the control back. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoint = @json(route('api.user.subscription.update'));
    const token = @json(csrf_token());

    function save(key, value) {
        return fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ key: key, value: value })
        }).then(function (res) {
            if (res.status === 401 || res.status === 419) {
                window.location.href = @json(route('login'));
                throw new Error('signed out');
            }
            return res.json().then(function (data) {
                if (!res.ok || !data.success) { throw new Error(data.message || 'Could not save'); }
                return data;
            });
        });
    }

    function paintToggle(toggle) {
        const on = toggle.checked;
        const label = document.getElementById(toggle.dataset.label);
        if (label) {
            label.textContent = on ? 'YES' : 'NO';
            label.style.color = on ? '#2067e1' : '#64748b';
        }
        toggle.style.backgroundColor = on ? '#2067e1' : '';
        toggle.style.borderColor = on ? '#2067e1' : '';
    }

    function notifyFailure(error) {
        if (error.message === 'signed out') { return; }
        if (window.showToast) { window.showToast(error.message, 'error'); } else { alert(error.message); }
    }

    document.querySelectorAll('.subscription-toggle').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            paintToggle(toggle);
            toggle.disabled = true;
            save(toggle.dataset.key, toggle.checked ? 1 : 0)
                .catch(function (error) {
                    toggle.checked = !toggle.checked;
                    paintToggle(toggle);
                    notifyFailure(error);
                })
                .finally(function () { toggle.disabled = false; });
        });
    });

    const radios = Array.prototype.slice.call(document.querySelectorAll('.subscription-radio'));
    let savedFrequency = (radios.find(function (r) { return r.checked; }) || {}).value;

    radios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            save('newsletter_frequency', radio.value)
                .then(function () { savedFrequency = radio.value; })
                .catch(function (error) {
                    radios.forEach(function (r) { r.checked = r.value === savedFrequency; });
                    notifyFailure(error);
                });
        });
    });
});
</script>
@endsection
