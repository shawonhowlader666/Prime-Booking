<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $siteSettings = [
            // General & Company
            'site_name'                 => SiteSetting::get('site_name', 'PRIME BOOKING'),
            'site_tagline'              => SiteSetting::get('site_tagline', ''),
            'primary_color'             => SiteSetting::get('primary_color', '#1890ff'),
            'site_logo'                 => SiteSetting::get('site_logo', asset('images/logo.png')),
            'site_favicon'              => SiteSetting::get('site_favicon', asset('favicon.ico')),
            'default_currency'          => SiteSetting::get('currency', 'BDT'),
            'default_language'          => SiteSetting::get('default_language', 'en'),
            'timezone'                  => SiteSetting::get('timezone', 'Asia/Dhaka'),
            'support_phone'             => SiteSetting::get('support_phone', ''),
            'support_email'             => SiteSetting::get('support_email', 'primebooking.bd@gmail.com'),
            'support_address'           => SiteSetting::get('support_address', ''),
            'support_hours'             => SiteSetting::get('support_hours', ''),
            'transfer_hours'            => SiteSetting::get('transfer_hours', ''),
            'app_ios_url'               => SiteSetting::get('app_ios_url', ''),
            'app_android_url'           => SiteSetting::get('app_android_url', ''),
            'developer_name'            => SiteSetting::get('developer_name', ''),
            'developer_title'           => SiteSetting::get('developer_title', ''),
            'developer_phone'           => SiteSetting::get('developer_phone', ''),
            'company_legal_name'        => SiteSetting::get('company_legal_name', 'Prime Booking Ltd.'),
            'company_founded_year'      => SiteSetting::get('company_founded_year', '2006'),
            'company_trade_license'     => SiteSetting::get('company_trade_license', '19/515'),
            'company_city'              => SiteSetting::get('company_city', 'Khulna, Bangladesh'),
            'maintenance_mode'          => SiteSetting::get('maintenance_mode', '0'),
            'new_registrations'         => SiteSetting::get('new_registrations', '1'),

            // Booking & Tax
            'platform_commission'       => SiteSetting::get('platform_commission', '12'),
            'tax_rate'                  => SiteSetting::get('tax_rate', '7.5'),
            'min_booking_nights'        => SiteSetting::get('min_booking_nights', '1'),
            'max_booking_nights'        => SiteSetting::get('max_booking_nights', '60'),
            'max_guests_per_booking'    => SiteSetting::get('max_guests_per_booking', '8'),
            'cancellation_free_hours'   => SiteSetting::get('cancellation_free_hours', '24'),
            'allow_pay_at_hotel'        => SiteSetting::get('allow_pay_at_hotel', '1'),
            'pay_at_hotel_deposit_percent' => \App\Services\Booking\HotelPayment::depositPercent(),
            'price_guarantee_enabled'   => SiteSetting::get('price_guarantee_enabled', '0'),
            'search_banner_coupon_code' => SiteSetting::get('search_banner_coupon_code', ''),

            // VIP Tiers
            'vip_silver_threshold'     => SiteSetting::get('vip_silver_threshold', '2'),
            'vip_gold_threshold'       => SiteSetting::get('vip_gold_threshold', '5'),
            'vip_platinum_threshold'   => SiteSetting::get('vip_platinum_threshold', '10'),
            'vip_diamond_threshold'    => SiteSetting::get('vip_diamond_threshold', '15'),
            'vip_silver_discount'      => SiteSetting::get('vip_silver_discount', '5'),
            'vip_gold_discount'        => SiteSetting::get('vip_gold_discount', '8'),
            'vip_platinum_discount'    => SiteSetting::get('vip_platinum_discount', '12'),
            'vip_diamond_discount'     => SiteSetting::get('vip_diamond_discount', '18'),

 // Friday/Saturday price rule (the percentage is stored as a multiplier: 15% = 1.15)
            'dynamic_weekend_pricing_enabled' => SiteSetting::get('dynamic_weekend_pricing_enabled', '1'),
            'weekend_surge_percent'           => (string) round(((float) SiteSetting::get('dynamic_weekend_multiplier', '1.15') - 1) * 100, 2),

            // Payments & Gateway Toggles
            'enable_bkash'              => SiteSetting::get('payment_bkash_enabled', '1'),
            'enable_nagad'              => SiteSetting::get('payment_nagad_enabled', '1'),
            'enable_card'               => SiteSetting::get('payment_card_enabled', '1'),
            'enable_stripe'             => SiteSetting::get('payment_stripe_enabled', '0'),
            'enable_paypal'             => SiteSetting::get('payment_paypal_enabled', '0'),

            // Payment Merchant API Credentials
            'bkash_app_key'             => SiteSetting::get('bkash_app_key', ''),
            'bkash_app_secret'          => SiteSetting::get('bkash_app_secret', ''),
            'bkash_username'            => SiteSetting::get('bkash_username', ''),
            'bkash_password'            => SiteSetting::get('bkash_password', ''),
            'nagad_merchant_id'         => SiteSetting::get('nagad_merchant_id', ''),
            'nagad_public_key'          => SiteSetting::get('nagad_public_key', ''),
            'sslcommerz_store_id'       => SiteSetting::get('sslcommerz_store_id', ''),
            'sslcommerz_store_passwd'   => SiteSetting::get('sslcommerz_store_passwd', ''),
            'stripe_key'                => SiteSetting::get('stripe_key', ''),
            'stripe_secret'             => SiteSetting::get('stripe_secret', ''),
            'paypal_client_id'          => SiteSetting::get('paypal_client_id', ''),
            'paypal_secret'             => SiteSetting::get('paypal_secret', ''),

            // SMTP Mail Server
            'mail_host'                 => SiteSetting::get('mail_host', 'smtp.hostinger.com'),
            'mail_port'                 => SiteSetting::get('mail_port', '465'),
            'mail_username'             => SiteSetting::get('mail_username', ''),
            'mail_password'             => SiteSetting::get('mail_password', ''),
            'mail_encryption'           => SiteSetting::get('mail_encryption', 'tls'),
            'mail_from_name'            => SiteSetting::get('mail_from_name', 'Prime Booking'),
            'mail_from_address'         => SiteSetting::get('mail_from_address', ''),

            // SEO & Analytics
            'seo_meta_title'            => SiteSetting::get('seo_meta_title', ''),
            'seo_meta_description'      => SiteSetting::get('seo_meta_description', ''),
            'home_seo_heading'          => SiteSetting::get('home_seo_heading', ''),
            'home_seo_text_1'           => SiteSetting::get('home_seo_text_1', ''),
            'home_seo_text_2'           => SiteSetting::get('home_seo_text_2', ''),
            'home_seo_queries'          => SiteSetting::get('home_seo_queries', ''),
            'google_analytics_id'       => SiteSetting::get('google_analytics_id', ''),
            'google_search_console'     => SiteSetting::get('google_search_console', ''),
            'facebook_pixel_id'         => SiteSetting::get('facebook_pixel_id', ''),
            'google_tag_manager_id'     => SiteSetting::get('google_tag_manager_id', ''),

            // Social Media Links
            'social_facebook'           => SiteSetting::get('social_facebook', ''),
            'social_instagram'          => SiteSetting::get('social_instagram', ''),
            'social_youtube'            => SiteSetting::get('social_youtube', ''),
            'social_whatsapp'           => SiteSetting::get('social_whatsapp', ''),
            'social_linkedin'           => SiteSetting::get('social_linkedin', ''),
            'social_twitter'            => SiteSetting::get('social_twitter', ''),
            'app_store_url'             => SiteSetting::get('app_store_url', ''),
            'play_store_url'            => SiteSetting::get('play_store_url', ''),

            // SMS Gateway & Dynamic Templates
            'sms_provider'                  => SiteSetting::get('sms_provider', 'bulksmsbd'),
            'sms_api_url'                   => SiteSetting::get('sms_api_url', 'http://bulksmsbd.net/api/smsapi'),
            'sms_sender_id'                 => SiteSetting::get('sms_sender_id', 'PrimeBooking'),
            'sms_api_key'                   => SiteSetting::get('sms_api_key', ''),
            'sms_api_secret'                => SiteSetting::get('sms_api_secret', ''),
            'sms_on_booking'                => SiteSetting::get('sms_on_booking', '1'),
            'sms_on_cancelled'              => SiteSetting::get('sms_on_cancelled', '1'),
            'sms_on_payment'                => SiteSetting::get('sms_on_payment', '1'),
            'sms_template_guest_confirmed'  => SiteSetting::get('sms_template_guest_confirmed', "Dear {guest_name}, your booking at {property_name} is CONFIRMED! Ref: {booking_ref}. Check-in: {check_in}. Total: {total_price}. Thank you for choosing PRIME BOOKING!"),
            'sms_template_vendor_alert'     => SiteSetting::get('sms_template_vendor_alert', "PRIME BOOKING Alert: New Reservation #{booking_ref} received for {room_name}. Guest: {guest_name} ({guest_phone}). Check-in: {check_in}."),
            'sms_template_payment_paid'     => SiteSetting::get('sms_template_payment_paid', "Dear {guest_name}, payment received for Booking #{booking_ref}. Status: PAID. Thank you!"),
        ];

        // Site-wide coupons the search-page banner may advertise (not tied to one hotel or vendor).
        $bannerCoupons = \App\Models\Coupon::where('status', 'active')
            ->whereNull('property_id')->whereNull('vendor_id')
            ->orderBy('code')->get();

        return view('admin.settings', compact('user', 'siteSettings', 'bannerCoupons'));
    }

    public function update(Request $request)
    {
        // 1. Profile & Avatar updates
        $user = auth()->user();
        if ($request->filled('name')) {
            $user->name = $request->name;
        }
        if ($request->filled('email') && $request->email !== $user->email) {
            $request->validate(['email' => 'required|email|unique:users,email,' . $user->id]);
            $user->email = $request->email;
        }
        if ($request->filled('phone')) {
            $user->phone = $request->phone;
        }
        if ($request->filled('new_password')) {
            $request->validate(['new_password' => 'required|string|min:8']);
            $user->password = Hash::make($request->new_password);
        }

        $request->validate([
            'avatar'            => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'site_logo_file'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'site_favicon_file' => 'nullable|file|mimes:ico,png|max:2048',
            'home_seo_heading'  => 'nullable|string|max:160',
            'home_seo_text_1'   => 'nullable|string|max:2000',
            'home_seo_text_2'   => 'nullable|string|max:2000',
            'home_seo_queries'  => 'nullable|string|max:3000',
            'app_ios_url'       => ['nullable', 'url:https', 'max:300'],
            'app_android_url'   => ['nullable', 'url:https', 'max:300'],
            // Default commission of new listings and the booking tax: real percentages only.
            'platform_commission' => 'nullable|numeric|min:0|max:100',
            'tax_rate'            => 'nullable|numeric|min:0|max:100',
            'weekend_surge_percent'  => 'nullable|numeric|min:0|max:200',
            'pay_at_hotel_deposit_percent' => 'nullable|numeric|min:10|max:100',
            'timezone'               => 'nullable|timezone',
            // These go into a <script> on every public page: only the real ID formats are accepted.
            'google_analytics_id'    => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            'google_tag_manager_id'  => ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'facebook_pixel_id'      => ['nullable', 'string', 'regex:/^[0-9]{6,20}$/'],
            'google_search_console'  => ['nullable', 'string', 'regex:/^[A-Za-z0-9_\-]{10,100}$/'],
            'seo_meta_title'         => 'nullable|string|max:160',
            'seo_meta_description'   => 'nullable|string|max:300',
            'min_booking_nights'     => 'nullable|integer|min:1|max:365',
            'max_booking_nights'     => 'nullable|integer|min:1|max:365|gte:min_booking_nights',
            'max_guests_per_booking' => 'nullable|integer|min:1|max:500',
            'cancellation_free_hours' => 'nullable|integer|min:0|max:8760',
            'support_email'          => 'nullable|email|max:150',
            'mail_from_address'      => 'nullable|email|max:150',
            'mail_port'              => 'nullable|integer|min:1|max:65535',
        ], [], [
            'platform_commission' => 'platform commission', 'tax_rate' => 'tax rate', 'weekend_surge_percent' => 'weekend increase', 'pay_at_hotel_deposit_percent' => 'pay-at-hotel deposit',
            'google_analytics_id' => 'Google Analytics ID', 'google_tag_manager_id' => 'Google Tag Manager ID', 'facebook_pixel_id' => 'Facebook Pixel ID',
            'min_booking_nights' => 'minimum nights', 'max_booking_nights' => 'maximum nights', 'max_guests_per_booking' => 'maximum guests',
        ]);

        // Profile Avatar Upload
        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $path = $request->file('avatar')->store('uploads/avatars', 'public');
            $user->avatar = asset('storage/' . $path);
        }
        $user->save();

        // Logo & Favicon File Uploads
        if ($request->hasFile('site_logo_file') && $request->file('site_logo_file')->isValid()) {
            $path = $request->file('site_logo_file')->store('uploads/branding', 'public');
            SiteSetting::set('site_logo', asset('storage/' . $path));
        }
        if ($request->hasFile('site_favicon_file') && $request->file('site_favicon_file')->isValid()) {
            $path = $request->file('site_favicon_file')->store('uploads/branding', 'public');
            SiteSetting::set('site_favicon', asset('storage/' . $path));
        }

        // 2. All SiteSettings text keys
        $keys = [
            // 'timezone' decides what "today" is for bookings (site_today()); the box was shown but never saved.
            'timezone',
            'site_name', 'site_tagline', 'primary_color', 'support_phone', 'support_email', 'support_address',
            'company_legal_name', 'company_founded_year', 'company_trade_license', 'company_city',
            'support_hours', 'transfer_hours', 'developer_name', 'developer_title', 'developer_phone',
            'app_ios_url', 'app_android_url',
            'platform_commission', 'tax_rate', 'min_booking_nights', 'max_booking_nights',
            'max_guests_per_booking', 'cancellation_free_hours', 'search_banner_coupon_code',
            'vip_silver_threshold', 'vip_gold_threshold', 'vip_platinum_threshold', 'vip_diamond_threshold',
            'vip_silver_discount', 'vip_gold_discount', 'vip_platinum_discount', 'vip_diamond_discount',
            'bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password',
            'nagad_merchant_id', 'nagad_public_key',
            'sslcommerz_store_id', 'sslcommerz_store_passwd',
            'stripe_key', 'stripe_secret', 'paypal_client_id', 'paypal_secret',
            'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption',
            'mail_from_name', 'mail_from_address',
            // SEO & Analytics
            'seo_meta_title', 'seo_meta_description',
            'home_seo_heading', 'home_seo_text_1', 'home_seo_text_2', 'home_seo_queries',
            'google_analytics_id', 'google_search_console', 'facebook_pixel_id', 'google_tag_manager_id',
            // Social Media
            'social_facebook', 'social_instagram', 'social_youtube',
            'social_whatsapp', 'social_linkedin', 'social_twitter',
            'app_store_url', 'play_store_url',
            // SMS Gateway & Templates
            'sms_provider', 'sms_api_url', 'sms_sender_id', 'sms_api_key', 'sms_api_secret',
            'sms_template_guest_confirmed', 'sms_template_vendor_alert', 'sms_template_payment_paid',
        ];

        // Passwords and API secrets are never printed into the page: a blank box keeps what is saved.
        $secretKeys = ['bkash_app_secret', 'bkash_password', 'sslcommerz_store_passwd', 'stripe_secret', 'paypal_secret', 'mail_password', 'sms_api_key', 'sms_api_secret'];

        foreach ($keys as $k) {
            if (! $request->has($k)) {
                continue;
            }
            if (in_array($k, $secretKeys, true) && ! $request->filled($k)) {
                continue;
            }
            SiteSetting::set($k, $request->input($k));
        }

        // Friday/Saturday price rule. Only written when the Booking tab was part of the form,
        // so saving from elsewhere can never switch the rule off by accident.
        if ($request->has('weekend_surge_percent')) {
            SiteSetting::set('dynamic_weekend_pricing_enabled', $request->has('dynamic_weekend_pricing_enabled') ? '1' : '0');
            if ($request->filled('weekend_surge_percent')) {
                SiteSetting::set('dynamic_weekend_multiplier', (string) round(1 + ((float) $request->input('weekend_surge_percent')) / 100, 4));
            }
        }

        if ($request->has('default_currency')) {
            SiteSetting::set('currency', $request->default_currency);
        }

        // Boolean Toggles
        SiteSetting::set('maintenance_mode', $request->has('maintenance_mode') ? '1' : '0');
        SiteSetting::set('new_registrations', $request->has('new_registrations') ? '1' : '0');
        SiteSetting::set('allow_pay_at_hotel', $request->has('allow_pay_at_hotel') ? '1' : '0');
        if ($request->filled('pay_at_hotel_deposit_percent')) {
            SiteSetting::set('pay_at_hotel_deposit_percent', (string) (float) $request->input('pay_at_hotel_deposit_percent'));
        }
        SiteSetting::set('price_guarantee_enabled', $request->has('price_guarantee_enabled') ? '1' : '0');
        SiteSetting::set('payment_bkash_enabled', $request->has('enable_bkash') ? '1' : '0');
        SiteSetting::set('payment_nagad_enabled', $request->has('enable_nagad') ? '1' : '0');
        SiteSetting::set('payment_card_enabled', $request->has('enable_card') ? '1' : '0');
        SiteSetting::set('sms_on_booking', $request->has('sms_on_booking') ? '1' : '0');
        SiteSetting::set('sms_on_cancelled', $request->has('sms_on_cancelled') ? '1' : '0');

        Cache::flush();

        return redirect()->back()->with('success', 'Settings & SMS Gateway Configuration updated successfully!');
    }

    /** Send live test SMS from Admin settings */
    public function sendTestSms(Request $request, \App\Services\Sms\SmsGateway $gateway)
    {
        $request->validate([
            'test_phone' => 'required|string|min:11',
            'test_msg'   => 'required|string|max:160',
        ]);

        $result = $gateway->send($request->test_phone, $request->test_msg);

        return response()->json(
            ['success' => $result['ok'], 'message' => ($result['ok'] ? 'The gateway took the message. ' : 'Not sent. ') . $result['answer']],
            $result['ok'] ? 200 : 422
        );
    }

    /** One e-mail through the saved mailbox, with the mail server's own words when it refuses. */
    public function sendTestMail(Request $request)
    {
        $data = $request->validate(['test_email' => 'required|email|max:150']);
        if (! SiteSetting::get('mail_username') || ! SiteSetting::get('mail_password')) {
            return response()->json(['success' => false, 'message' => 'Save the mailbox and its password first, then send the test.'], 422);
        }

        try {
            \Illuminate\Support\Facades\Mail::raw('This is a test from Prime Booking. E-mail works.', fn ($mail) => $mail->to($data['test_email'])->subject('Prime Booking test e-mail'));
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Not sent. ' . \Illuminate\Support\Str::limit($e->getMessage(), 250)], 422);
        }

        return response()->json(['success' => true, 'message' => "The mail server took the message. Look in the inbox and the spam folder of {$data['test_email']}."]);
    }
}
