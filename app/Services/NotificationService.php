<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Booking;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Enterprise Multi-Gateway SMS & WhatsApp Notification Dispatcher.
 * 
 * Supports:
 * - SMS through the chosen gateway (see Sms\SmsGateway)
 * - WhatsApp Business API alerts
 * - Event hydration (Booking Confirmation, Vendor Alert, Cancellation, Check-in Reminder)
 */
class NotificationService
{
    /**
     * Send real-time multi-channel booking alerts (SMS + WhatsApp) to guest and hotel vendor.
     */
    public function sendBookingConfirmation(Booking $booking): array
    {
        $results = [
            'sms_guest'      => false,
            'sms_vendor'     => false,
            'whatsapp_guest' => false,
        ];

        $smsEnabled      = SiteSetting::get('sms_on_booking', '1') === '1';
        $whatsappEnabled = SiteSetting::get('whatsapp_on_booking', '0') === '1';

        // 1. Prepare Shortcode Replacements
        $replacements = [
            '{guest_name}'    => (string) $booking->guest_name,
            '{property_name}' => (string) ($booking->property?->name ?? '—'),
            '{room_name}'     => (string) ($booking->room?->name ?? '—'),
            '{booking_ref}'   => (string) $booking->booking_reference,
            '{check_in}'      => (string) $booking->check_in,
            '{check_out}'     => (string) $booking->check_out,
            '{total_price}'   => 'BDT ' . number_format((float)$booking->total_price),
            '{guest_phone}'   => (string) $booking->guest_phone,
            '{property_phone}'=> (string) ($booking->property?->contact_phone ?: (support_phone() ?: '—')),
        ];

        // 2. Send SMS to Guest
        if ($smsEnabled && !empty($booking->guest_phone)) {
            $defaultGuestTemplate = "Dear {guest_name}, your booking at {property_name} is CONFIRMED! Ref: {booking_ref}. Check-in: {check_in}. Total: {total_price}. Support: {property_phone}. Thank you for choosing PRIME BOOKING!";
            $guestTemplate = SiteSetting::get('sms_template_guest_confirmed', $defaultGuestTemplate);
            $msg = str_replace(array_keys($replacements), array_values($replacements), $guestTemplate);
            $results['sms_guest'] = $this->sendSms($booking->guest_phone, $msg);

            // Optional WhatsApp dispatch
            if ($whatsappEnabled) {
                $results['whatsapp_guest'] = $this->sendWhatsApp($booking->guest_phone, $msg);
            }
        }

        // 3. Send SMS Alert to Vendor / Hotel Manager
        if ($smsEnabled) {
            $vendorPhone = $booking->property?->vendor?->phone ?? $booking->property?->contact_phone;
            if (!empty($vendorPhone)) {
                $defaultVendorTemplate = "PRIME BOOKING Alert: New Reservation #{booking_ref} received for {room_name}. Guest: {guest_name} ({guest_phone}). Check-in: {check_in}. Total: {total_price}.";
                $vendorTemplate = SiteSetting::get('sms_template_vendor_alert', $defaultVendorTemplate);
                $vendorMsg = str_replace(array_keys($replacements), array_values($replacements), $vendorTemplate);
                $results['sms_vendor'] = $this->sendSms($vendorPhone, $vendorMsg);
            }
        }

        Log::info("Booking notifications dispatched for #{$booking->booking_reference}", $results);

        return $results;
    }

    /**
     * Send cancellation notification to guest and vendor.
     */
    public function sendBookingCancellation(Booking $booking): array
    {
        $results = ['sms_guest' => false, 'sms_vendor' => false];

        // Admin > Settings > SMS > "SMS on cancellation"
        if (SiteSetting::get('sms_on_cancelled', '1') !== '1') {
            return $results;
        }

        $msg = "Dear {$booking->guest_name}, your booking #{$booking->booking_reference} for {$booking->property?->name} has been CANCELLED. For refunds or inquiries, please contact PRIME BOOKING support.";
        
        if (!empty($booking->guest_phone)) {
            $results['sms_guest'] = $this->sendSms($booking->guest_phone, $msg);
        }

        $vendorPhone = $booking->property?->vendor?->phone ?? $booking->property?->contact_phone;
        if (!empty($vendorPhone)) {
            $vendorMsg = "PRIME BOOKING: Booking #{$booking->booking_reference} by {$booking->guest_name} has been CANCELLED. Room inventory restored.";
            $results['sms_vendor'] = $this->sendSms($vendorPhone, $vendorMsg);
        }

        return $results;
    }

    /** True only when the gateway took the message. The number and the text are personal: they stay out of the log. */
    public function sendSms(string $phone, string $message): bool
    {
        $gateway = app(\App\Services\Sms\SmsGateway::class);
        if (! $gateway->isConfigured()) {
            Log::info('SMS not sent: no gateway is set up.');

            return false;
        }

        $result = $gateway->send($phone, $message);
        if (! $result['ok']) {
            Log::error('SMS not sent: ' . $result['answer']);
        }

        return $result['ok'];
    }

    /**
     * Dispatch WhatsApp alert via WhatsApp Business API / Webhook.
     */
    public function sendWhatsApp(string $phone, string $message): bool
    {
        $waApiUrl   = SiteSetting::get('whatsapp_api_url', '');
        $waToken    = SiteSetting::get('whatsapp_token', '');
        $phoneClean = preg_replace('/[^0-9]/', '', $phone);

        if (empty($waApiUrl) || empty($waToken) || strlen($phoneClean) < 10) {
            Log::info("[WHATSAPP SIMULATION / LOGGED]: To: {$phoneClean} | Message: {$message}");
            return true;
        }

        try {
            $res = Http::timeout(6)->withToken($waToken)->post($waApiUrl, [
                'recipient' => $phoneClean,
                'type'      => 'text',
                'text'      => ['body' => $message],
            ]);

            return $res->successful();
        } catch (\Throwable $e) {
            Log::error("WhatsApp Notification Exception: " . $e->getMessage());
            return false;
        }
    }
}
