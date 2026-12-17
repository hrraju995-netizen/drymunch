<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaCapiService
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function sendPurchaseEvent(Order $order, ?string $clientIp = null, ?string $userAgent = null): bool
    {
        try {
            $capi = $this->settings->getSecret('pixels.meta_capi');
            if (empty($capi['enabled'])) {
                return false;
            }

            $publicPixels = $this->settings->get('pixels.public', []);
            $pixelId = trim((string) ($capi['pixel_id'] ?: ($publicPixels['meta_pixel_id'] ?? '')));
            $accessToken = trim((string) ($capi['access_token'] ?? ''));

            if ($pixelId === '' || $accessToken === '') {
                return false;
            }

            $userData = [
                'client_ip_address' => $clientIp ?: '127.0.0.1',
                'client_user_agent' => $userAgent ?: 'DryMunchServer/1.0',
                'ph' => [hash('sha256', preg_replace('/\D+/', '', (string) $order->customer_phone))],
            ];

            if (!empty($order->customer_email)) {
                $userData['em'] = [hash('sha256', strtolower(trim((string) $order->customer_email)))];
            }

            $payload = [
                'data' => [
                    [
                        'event_name' => 'Purchase',
                        'event_time' => now()->timestamp,
                        'event_id' => 'dm_order_' . $order->order_ref,
                        'action_source' => 'website',
                        'user_data' => $userData,
                        'custom_data' => [
                            'currency' => 'BDT',
                            'value' => (float) $order->total_payable_bdt,
                            'order_id' => $order->order_ref,
                        ],
                    ],
                ],
            ];

            if (!empty($capi['test_event_code'])) {
                $payload['test_event_code'] = trim((string) $capi['test_event_code']);
            }

            if (app()->environment('testing')) {
                Log::info('[Meta CAPI Purchase Skipped in Test]', ['order_ref' => $order->order_ref, 'pixel_id' => $pixelId]);
                return true;
            }

            $response = Http::timeout(5)
                ->withQueryParameters(['access_token' => $accessToken])
                ->post("https://graph.facebook.com/v20.0/{$pixelId}/events", $payload);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('[Meta CAPI Error]', ['message' => $e->getMessage(), 'order_ref' => $order->order_ref]);
            return false;
        }
    }
}
