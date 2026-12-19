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
        $cfg = $this->settings->getSecret('sms.gateway');
        $driver = $cfg['provider'] ?? config('drymunch.otp.driver', 'log');
        $channel = strtolower(trim($channel));
        $message = "Your Dry Munch verification code is {$otp}. Valid for " . config('drymunch.otp.ttl_minutes', 5) . ' minutes.';

        if (app()->environment('testing')) {
            Log::info('[DryMunch OTP]', [
                'phone' => $phone,
                'channel' => $channel,
                'message' => $message,
            ]);

            return ['sent' => true, 'live_delivered' => false, 'driver' => 'testing'];
        }

        if ($channel === 'whatsapp') {
            $waToken = trim((string) (($cfg['whatsapp_token'] ?? '') ?: config('drymunch.sms.whatsapp_cloud_token', '')));
            $waPhoneId = trim((string) (($cfg['whatsapp_phone_number_id'] ?? '') ?: config('drymunch.sms.whatsapp_phone_number_id', '')));

            if ($waToken !== '' && $waPhoneId !== '') {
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

            if ($driver === 'log' && !app()->isProduction()) {
                Log::info('[DryMunch OTP]', [
                    'phone' => $phone,
                    'channel' => $channel,
                    'message' => $message,
                ]);

                return ['sent' => true, 'live_delivered' => false, 'driver' => 'log'];
            }

            return [
                'sent' => false,
                'live_delivered' => false,
                'driver' => 'whatsapp_cloud',
                'error' => 'WhatsApp Phone Number ID or Cloud Token is missing.',
            ];
        }

        // SMS channel
        $customUrl = trim((string) ($cfg['api_url'] ?? ''));
        $apiToken = trim((string) (($cfg['api_token'] ?? '') ?: config('drymunch.sms.ssl_wireless_api_token', '')));
        $sid = trim((string) (($cfg['sender_id'] ?? '') ?: config('drymunch.sms.ssl_wireless_sid', '')));

        if (($driver === 'custom' || ($driver === 'whatsapp_cloud' && $customUrl !== '')) && $customUrl !== '') {
            try {
                $res = Http::withToken($apiToken)
                    ->timeout(15)
                    ->post($customUrl, [
                        'to' => $phone,
                        'sender_id' => $sid !== '' ? $sid : 'DRYMUNCH',
                        'message' => $message,
                    ]);

                return [
                    'sent' => $res->successful(),
                    'live_delivered' => $res->successful(),
                    'driver' => 'custom',
                    'error' => $res->successful() ? null : ('HTTP ' . $res->status()),
                ];
            } catch (\Throwable $e) {
                Log::warning('[DryMunch Custom SMS Exception]', [
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'sent' => false,
                    'live_delivered' => false,
                    'driver' => 'custom',
                    'error' => $e->getMessage(),
                ];
            }
        }

        if (($driver === 'ssl_wireless' || ($driver === 'whatsapp_cloud' && $apiToken !== '')) && $apiToken !== '' && $sid !== '') {
            try {
                $res = Http::timeout(15)->post('https://smsplus.sslwireless.com/api/v3/send-sms', [
                    'api_token' => $apiToken,
                    'sid' => $sid,
                    'msisdn' => ltrim($phone, '+'),
                    'sms' => $message,
                    'csms_id' => uniqid('dm_', true),
                ]);

                $ok = $res->successful() && strtoupper((string) ($res->json('status') ?? '')) !== 'FAILED';

                return [
                    'sent' => $ok,
                    'live_delivered' => $ok,
                    'driver' => 'ssl_wireless',
                    'error' => $ok ? null : ($res->json('error_message') ?: ('HTTP ' . $res->status())),
                ];
            } catch (\Throwable $e) {
                Log::warning('[DryMunch SSL Wireless Exception]', [
                    'phone' => $phone,
                    'error' => $e->getMessage(),
                ]);

                return [
                    'sent' => false,
                    'live_delivered' => false,
                    'driver' => 'ssl_wireless',
                    'error' => $e->getMessage(),
                ];
            }
        }

        if ($driver === 'log' && !app()->isProduction()) {
            Log::info('[DryMunch OTP]', [
                'phone' => $phone,
                'channel' => $channel,
                'message' => $message,
            ]);

            return ['sent' => true, 'live_delivered' => false, 'driver' => 'log'];
        }

        Log::warning('[DryMunch SMS Gateway Not Configured]', [
            'phone' => $phone,
            'driver' => $driver,
        ]);

        return [
            'sent' => false,
            'live_delivered' => false,
            'driver' => $driver,
            'error' => 'SMS OTP gateway is not configured on the live server.',
        ];
    }
}
