<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PaymentGateway;
use Illuminate\Support\Facades\Cache;

class PaymentGatewayController extends Controller
{
    public function index()
    {
        $gateways = PaymentGateway::all();

        if ($gateways->isEmpty()) {
            // Created without credentials and switched off. An administrator enters the real
            // keys from the payment provider and then activates the gateway.
            $defaults = [
                ['gateway_code' => 'sslcommerz', 'name' => 'SSLCommerz (Visa, Mastercard, Amex, bKash, Nagad, Rocket)', 'is_active' => false, 'is_sandbox' => true],
                ['gateway_code' => 'bkash', 'name' => 'bKash Tokenized Checkout', 'is_active' => false, 'is_sandbox' => true],
                ['gateway_code' => 'pay_at_hotel', 'name' => 'Pay at Property / Cash on Check-in', 'is_active' => true, 'is_sandbox' => false],
            ];
            foreach ($defaults as $item) {
                PaymentGateway::create($item);
            }
            $gateways = PaymentGateway::all();
        }

        return view('admin.gateways.index', compact('gateways'));
    }

    public function update(Request $request, $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'merchant_id' => 'nullable|string|max:255',
            'api_key'     => 'nullable|string|max:500',
            'api_secret'  => 'nullable|string|max:500',
            'is_sandbox'  => 'nullable|boolean',
            'is_active'   => 'nullable|boolean',
            // bKash signs in with a merchant username and password besides the app key and secret.
            'bkash_username' => 'nullable|string|max:255',
            'bkash_password' => 'nullable|string|max:255',
        ]);

        $changes = [
            'name'        => $validated['name'],
            'merchant_id' => $validated['merchant_id'] ?? null,
            'is_sandbox'  => $request->boolean('is_sandbox'),
            'is_active'   => $request->boolean('is_active'),
        ];

        // Key and secret are never printed into the form. A blank box means "keep what is saved";
        // the stored value is left untouched (and is not read, so an unreadable one cannot break the save).
        foreach (['api_key', 'api_secret'] as $field) {
            if (filled($validated[$field] ?? null)) {
                $changes[$field] = trim($validated[$field]);
            }
        }

        if ($gateway->gateway_code === 'bkash') {
            $settings = is_array($gateway->settings) ? $gateway->settings : [];
            if ($request->has('bkash_username')) {
                $settings['username'] = trim((string) ($validated['bkash_username'] ?? ''));
            }
            if (filled($validated['bkash_password'] ?? null)) {
                $settings['password'] = 'enc:' . \Illuminate\Support\Facades\Crypt::encryptString($validated['bkash_password']);
            }
            $changes['settings'] = $settings;
        }

        $gateway->update($changes);

        Cache::forget('active_payment_gateways');

        return back()->with('success', "Payment gateway '{$gateway->name}' updated successfully!");
    }

    public function toggleStatus($id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->is_active = !$gateway->is_active;
        $gateway->save();

        Cache::forget('active_payment_gateways');

        $statusStr = $gateway->is_active ? 'Enabled' : 'Disabled';
        return back()->with('success', "Payment gateway '{$gateway->name}' is now {$statusStr}.");
    }
}
