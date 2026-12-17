<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function sendOtp(string $phone, string $otp, string $channel = 'sms'): bool
    {
        return $this->sendOtpWithResult($phone, $otp, $channel)['sent'];
    }

    public function sendOtpWithResult(string $phone, string $otp, string $channel = 'sms'): array
    {
        $publicSms = $this->settings->get('sms.public', []);
        $cfg = $this->settings->getSecret('sms.gateway');
        $driver = $cfg['provider'] ?? config('drymunch.otp.driver', 'log');
        $message = "Your Dry Munch verification code is {$otp}. Valid for " . config('drymunch.otp.ttl_minutes', 5) . ' minutes.';

        if (app()->environment('testing')) {
            Log::info('[DryMunch OTP]', [
                'phone' => $phone,
                'channel' => $channel,
                'message' => $message,
            ]);

            return ['sent' => true, 'live_delivered' => false, 'driver' => 'testing'];
        }

        $waToken = trim((string) ($cfg['whatsapp_token'] ?: config('drymunch.sms.whatsapp_cloud_token', '')));
        $waPhoneId = trim((string) ($cfg['whatsapp_phone_number_id'] ?: config('drymunch.sms.whatsapp_phone_number_id', '')));
        $waConfigured = !empty($publicSms['whatsapp_enabled']) && $waToken !== '' && $waPhoneId !== '';

        if ($channel === 'whatsapp' && ($driver === 'whatsapp_cloud' || $waConfigured)) {
            if ($waToken === '' || $waPhoneId === '') {
                return [
                    'sent' => false,
                    'live_delivered' => false,
                    'driver' => 'whatsapp_cloud',
                    'error' => 'WhatsApp Phone Number ID or Cloud Token is missing.',
                ];
            }

            try {
                $res = Http::withToken($waToken)
                    ->timeout(15)
                    ->post("https://graph.facebook.com/v20.0/{$waPhoneId}/messages", [
                        'messaging_product' => 'whatsapp',
                        'to' => ltrim($phone, '+'),
                        'type' => 'text',
                        'text' => ['body' => $message],
                    ]);

                if ($res->successful()) {
                    return [
                        'sent' => true,
                        'live_delivered' => true,
                        'driver' => 'whatsapp_cloud',
                        'message_id' => $res->json('messages.0.id'),
                    ];
                }

                $metaError = $res->json('error.message') ?: ('HTTP ' . $res->status());
                Log::warning('[DryMunch WhatsApp API Error]', [
                    'phone' => $phone,
                    'status' => $res->status(),
                    'error' => $metaError,
                ]);

                return [
                    'sent' => false,
                    'live_delivered' => false,
                    'driver' => 'whatsapp_cloud',
                    'error' => $metaError,
                ];
            } catch (\Throwable $e) {
                Log::warning('[DryMunch WhatsApp Request Exception]', [
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'sent' => false,
                    'live_delivered' => false,
                    'driver' => 'whatsapp_cloud',
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($driver === 'log') {
            Log::info('[DryMunch OTP]', [
                'phone' => $phone,
                'channel' => $channel,
                'message' => $message,
            ]);

            return ['sent' => true, 'live_delivered' => false, 'driver' => 'log'];
        }

        if ($driver === 'ssl_wireless') {
            $apiToken = $cfg['api_token'] ?: config('drymunch.sms.ssl_wireless_api_token', '');
            $sid = $cfg['sender_id'] ?: config('drymunch.sms.ssl_wireless_sid', '');
            if ($apiToken && $sid) {
                $res = Http::timeout(15)->post('https://smsplus.sslwireless.com/api/v3/send-sms', [
                    'api_token' => $apiToken,
                    'sid' => $sid,
                    'msisdn' => ltrim($phone, '+'),
                    'sms' => $message,
                    'csms_id' => uniqid('dm_', true),
                ]);

                return [
                    'sent' => $res->successful(),
                    'live_delivered' => $res->successful(),
                    'driver' => 'ssl_wireless',
                    'error' => $res->successful() ? null : ('HTTP ' . $res->status()),
                ];
            }
        }

        if ($driver === 'custom' && !empty($cfg['api_url'])) {
            $res = Http::withToken((string) ($cfg['api_token'] ?? ''))
                ->timeout(15)
                ->post($cfg['api_url'], [
                    'to' => $phone,
                    'sender_id' => $cfg['sender_id'] ?? 'DRYMUNCH',
                    'message' => $message,
                ]);

            return [
                'sent' => $res->successful(),
                'live_delivered' => $res->successful(),
                'driver' => 'custom',
                'error' => $res->successful() ? null : ('HTTP ' . $res->status()),
            ];
        }

        Log::warning('[DryMunch OTP Fallback Log]', ['phone' => $phone, 'channel' => $channel]);

        return ['sent' => true, 'live_delivered' => false, 'driver' => 'log'];
    }
}
