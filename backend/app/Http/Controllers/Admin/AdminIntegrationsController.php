<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\HtmlSanitizer;
use App\Services\PhoneNormalizer;
use App\Services\SiteSettingService;
use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminIntegrationsController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function couriers(): View
    {
        $pathao = $this->settings->getMaskedForAdmin('couriers.pathao', ['client_secret', 'password', 'webhook_secret']);
        $steadfast = $this->settings->getMaskedForAdmin('couriers.steadfast', ['secret_key', 'webhook_secret']);
        $redx = $this->settings->getMaskedForAdmin('couriers.redx', ['access_token', 'webhook_secret']);
        $ecofleet = $this->settings->getMaskedForAdmin('couriers.ecofleet', ['api_secret', 'webhook_secret']);

        return view('admin.integrations-couriers', compact('pathao', 'steadfast', 'redx', 'ecofleet'));
    }

    public function saveCourier(Request $request, string $provider): RedirectResponse
    {
        $provider = strtolower(trim($provider));
        if (!in_array($provider, ['pathao', 'steadfast', 'redx', 'ecofleet'], true)) {
            abort(404);
        }

        $secretFields = match ($provider) {
            'pathao' => ['client_secret', 'password', 'webhook_secret'],
            'steadfast' => ['secret_key', 'webhook_secret'],
            'redx' => ['access_token', 'webhook_secret'],
            'ecofleet' => ['api_secret', 'webhook_secret'],
        };

        $allowedFields = match ($provider) {
            'pathao' => ['base_url', 'client_id', 'client_secret', 'username', 'password', 'store_id', 'webhook_secret'],
            'steadfast' => ['base_url', 'api_key', 'secret_key', 'webhook_secret'],
            'redx' => ['base_url', 'access_token', 'pickup_store_id', 'webhook_secret'],
            'ecofleet' => ['base_url', 'api_key', 'api_secret', 'webhook_secret'],
        };

        $rules = [
            'base_url' => ['nullable', 'url', 'max:300'],
        ];
        foreach ($allowedFields as $f) {
            if ($f !== 'base_url') {
                $rules[$f] = ['nullable', 'string', 'max:1000'];
            }
        }
        $validated = $request->validate($rules);

        if (!empty($validated['base_url']) && !HtmlSanitizer::isSafePublicUrl($validated['base_url'], app()->environment(['local', 'testing']))) {
            return back()->withErrors(['base_url' => 'Courier base URL must be a valid public HTTPS endpoint.']);
        }

        $payload = [];
        foreach ($allowedFields as $f) {
            $payload[$f] = trim((string) ($validated[$f] ?? ''));
        }
        $payload['enabled'] = $request->boolean('enabled');
        $payload['sandbox'] = $request->boolean('sandbox');

        $this->settings->set(
            "couriers.{$provider}",
            $payload,
            'couriers',
            true,
            false,
            $secretFields
        );

        return back()->with('success', ucfirst($provider) . ' courier configuration saved securely.');
    }

    public function payments(): View
    {
        $publicPayments = $this->settings->get('payments.public', []);
        $bkash = $this->settings->getMaskedForAdmin('payments.bkash', ['app_secret', 'password']);
        $nagad = $this->settings->getMaskedForAdmin('payments.nagad', ['private_key']);
        $sslcommerz = $this->settings->getMaskedForAdmin('payments.sslcommerz', ['store_password']);

        $publicSms = $this->settings->getResolvedSmsPublic();
        $smsGateway = $this->settings->getMaskedForAdmin('sms.gateway', ['api_token', 'whatsapp_token']);

        return view('admin.integrations-payments', compact('publicPayments', 'bkash', 'nagad', 'sslcommerz', 'publicSms', 'smsGateway'));
    }

    public function savePaymentToggles(Request $request): RedirectResponse
    {
        $this->settings->set('payments.public', [
            'cod_enabled' => $request->boolean('cod_enabled'),
            'bkash_enabled' => $request->boolean('bkash_enabled'),
            'nagad_enabled' => $request->boolean('nagad_enabled'),
            'sslcommerz_enabled' => $request->boolean('sslcommerz_enabled'),
        ], 'payments', false, true);

        return back()->with('success', 'Payment method availability updated.');
    }

    public function savePaymentGateway(Request $request, string $gateway): RedirectResponse
    {
        $gateway = strtolower(trim($gateway));
        if (!in_array($gateway, ['bkash', 'nagad', 'sslcommerz'], true)) {
            abort(404);
        }

        $secretFields = match ($gateway) {
            'bkash' => ['app_secret', 'password'],
            'nagad' => ['private_key'],
            'sslcommerz' => ['store_password'],
        };

        $allowedFields = match ($gateway) {
            'bkash' => ['base_url', 'app_key', 'app_secret', 'username', 'password', 'webhook_secret'],
            'nagad' => ['base_url', 'merchant_id', 'public_key', 'private_key', 'webhook_secret'],
            'sslcommerz' => ['base_url', 'store_id', 'store_password', 'webhook_secret'],
        };

        $rules = [
            'base_url' => ['nullable', 'url', 'max:300'],
        ];
        foreach ($allowedFields as $f) {
            if ($f !== 'base_url') {
                $rules[$f] = ['nullable', 'string', 'max:4000'];
            }
        }
        $validated = $request->validate($rules);

        if (!empty($validated['base_url']) && !HtmlSanitizer::isSafePublicUrl($validated['base_url'], app()->environment(['local', 'testing']))) {
            return back()->withErrors(['base_url' => 'Gateway base URL must be a valid public HTTPS endpoint.']);
        }

        $payload = [];
        foreach ($allowedFields as $f) {
            $payload[$f] = trim((string) ($validated[$f] ?? ''));
        }
        $payload['sandbox'] = $request->boolean('sandbox');

        $this->settings->set(
            "payments.{$gateway}",
            $payload,
            'payments',
            true,
            false,
            $secretFields
        );

        return back()->with('success', strtoupper($gateway) . ' credentials saved encrypted.');
    }

    public function saveSmsGateway(Request $request): RedirectResponse
    {
        if (!$request->boolean('otp_enabled') && !$request->boolean('whatsapp_enabled')) {
            return back()->withErrors([
                'otp_enabled' => 'At least one OTP channel (SMS or WhatsApp) must remain enabled because OTP verification is required to place orders.',
            ]);
        }

        $this->settings->set('sms.public', [
            'otp_enabled' => $request->boolean('otp_enabled'),
            'whatsapp_enabled' => $request->boolean('whatsapp_enabled'),
        ], 'sms', false, true);

        $validated = $request->validate([
            'provider' => ['required', 'in:log,ssl_wireless,whatsapp_cloud,custom'],
            'api_url' => ['nullable', 'url', 'max:300'],
            'sender_id' => ['nullable', 'string', 'max:60'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:120'],
            'api_token' => ['nullable', 'string', 'max:2000'],
            'whatsapp_token' => ['nullable', 'string', 'max:2000'],
        ]);

        if (!empty($validated['api_url']) && !HtmlSanitizer::isSafePublicUrl($validated['api_url'], app()->environment(['local', 'testing']))) {
            return back()->withErrors(['api_url' => 'Custom SMS API URL must be a valid public HTTPS endpoint.']);
        }

        $existing = $this->settings->getSecret('sms.gateway');
        $hasWaToken = trim((string) ($validated['whatsapp_token'] ?? '')) !== '' || !empty($existing['whatsapp_token']);
        if (
            $validated['provider'] === 'log'
            && $request->boolean('whatsapp_enabled')
            && !empty($validated['whatsapp_phone_number_id'])
            && $hasWaToken
        ) {
            $validated['provider'] = 'whatsapp_cloud';
        }

        $this->settings->set(
            'sms.gateway',
            $validated,
            'sms',
            true,
            false,
            ['api_token', 'whatsapp_token']
        );

        return back()->with('success', 'SMS & WhatsApp OTP settings saved.');
    }

    public function testSmsGateway(Request $request, SmsService $sms): RedirectResponse
    {
        $validated = $request->validate([
            'test_phone' => ['required', 'string', 'max:25'],
            'test_channel' => ['required', 'in:whatsapp,sms'],
        ]);

        $phone = PhoneNormalizer::normalize($validated['test_phone']);
        if (!PhoneNormalizer::isValidBangladeshMobile($phone)) {
            return back()->with('error', 'Please enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).');
        }

        $code = (string) random_int(100000, 999999);
        $res = $sms->sendOtpWithResult($phone, $code, $validated['test_channel']);

        if (!($res['sent'] ?? false)) {
            return back()->with('error', 'Test delivery failed: ' . ($res['error'] ?? 'Unknown gateway error.'));
        }

        $msgId = !empty($res['message_id']) ? " (Meta ID: {$res['message_id']})" : '';
        $modeNote = ($res['live_delivered'] ?? false)
            ? "Live {$validated['test_channel']} OTP ({$code}) sent to {$phone}{$msgId}!"
            : "Sandbox/Log OTP ({$code}) logged for {$phone} (driver: {$res['driver']}).";

        return back()->with('success', $modeNote);
    }

    public function shipping(): View
    {
        $shipping = $this->settings->get('shipping.config', []);

        return view('admin.shipping', compact('shipping'));
    }

    public function saveShipping(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dhaka_fee' => ['required', 'integer', 'min:0'],
            'outside_fee' => ['required', 'integer', 'min:0'],
            'free_delivery_threshold' => ['required', 'integer', 'min:0'],
            'vat_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'vat_label' => ['required', 'string', 'max:40'],
            'estimated_dhaka_days' => ['required', 'string', 'max:80'],
            'estimated_outside_days' => ['required', 'string', 'max:80'],
        ]);

        $validated['allow_cod_outside_dhaka'] = $request->boolean('allow_cod_outside_dhaka');

        $this->settings->set('shipping.config', $validated, 'shipping', false, true);

        return back()->with('success', 'Shipping rates, free delivery threshold, and VAT rules updated.');
    }
}
