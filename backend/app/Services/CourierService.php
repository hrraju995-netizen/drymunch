<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class CourierService
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function dispatch(Order $order, string $provider = 'steadfast'): array
    {
        $provider = strtolower(trim($provider));
        $cfg = $this->settings->getSecret("couriers.{$provider}");
        $isSandbox = (bool) ($cfg['sandbox'] ?? true);

        if (!$isSandbox && $provider === 'steadfast') {
            $apiKey = $cfg['api_key'] ?: config('drymunch.courier.steadfast.api_key');
            $secret = $cfg['secret_key'] ?: config('drymunch.courier.steadfast.secret_key');
            $baseUrl = rtrim((string) ($cfg['base_url'] ?: config('drymunch.courier.steadfast.base_url')), '/');

            if ($apiKey && $secret && $baseUrl) {
                $res = Http::timeout(12)->withHeaders([
                    'Api-Key' => $apiKey,
                    'Secret-Key' => $secret,
                ])->post("{$baseUrl}/create_order", [
                    'invoice' => $order->order_ref,
                    'recipient_name' => trim("{$order->customer_first_name} {$order->customer_last_name}"),
                    'recipient_phone' => $order->customer_phone,
                    'recipient_address' => "{$order->shipping_street}, {$order->shipping_thana}, {$order->shipping_district}",
                    'cod_amount' => $order->payment_status === 'paid' ? 0 : $order->total_payable_bdt,
                    'note' => $order->rider_note,
                ]);

                if ($res->successful() && $res->json('consignment.tracking_code')) {
                    return [
                        'provider' => 'steadfast',
                        'tracking_code' => (string) $res->json('consignment.tracking_code'),
                    ];
                }

                Log::warning('[DryMunch Steadfast Dispatch Failed]', ['order' => $order->order_ref, 'status' => $res->status(), 'body' => $res->body()]);
                throw new RuntimeException('Live Steadfast courier booking failed (HTTP ' . $res->status() . ').');
            }

            throw new RuntimeException('Steadfast live API credentials are incomplete.');
        }

        if (!$isSandbox && $provider === 'pathao') {
            $baseUrl = rtrim((string) ($cfg['base_url'] ?: 'https://api-hermes.pathao.com'), '/');
            $clientId = $cfg['client_id'] ?? '';
            $clientSecret = $cfg['client_secret'] ?? '';
            $username = $cfg['username'] ?? '';
            $password = $cfg['password'] ?? '';
            $storeId = $cfg['store_id'] ?? '';

            if ($clientId && $clientSecret && $username && $password && $storeId) {
                $tokenRes = Http::timeout(12)->post("{$baseUrl}/aladdin/api/v1/issue-token", [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'username' => $username,
                    'password' => $password,
                    'grant_type' => 'password',
                ]);

                $accessToken = $tokenRes->json('access_token');
                if ($tokenRes->successful() && $accessToken) {
                    $orderRes = Http::timeout(12)->withToken($accessToken)->post("{$baseUrl}/aladdin/api/v1/orders", [
                        'store_id' => (int) $storeId,
                        'merchant_order_id' => $order->order_ref,
                        'recipient_name' => trim("{$order->customer_first_name} {$order->customer_last_name}"),
                        'recipient_phone' => $order->customer_phone,
                        'recipient_address' => "{$order->shipping_street}, {$order->shipping_thana}, {$order->shipping_district}",
                        'delivery_type' => 48,
                        'item_type' => 2,
                        'item_quantity' => max(1, $order->items()->sum('quantity')),
                        'item_weight' => 0.5,
                        'amount_to_collect' => $order->payment_status === 'paid' ? 0 : (int) $order->total_payable_bdt,
                        'special_instruction' => $order->rider_note ?: 'Handle Dry Munch packs carefully',
                    ]);

                    if ($orderRes->successful() && $orderRes->json('data.consignment_id')) {
                        return [
                            'provider' => 'pathao',
                            'tracking_code' => (string) $orderRes->json('data.consignment_id'),
                        ];
                    }

                    Log::warning('[DryMunch Pathao Order Failed]', ['order' => $order->order_ref, 'status' => $orderRes->status(), 'body' => $orderRes->body()]);
                    throw new RuntimeException('Live Pathao order creation failed (HTTP ' . $orderRes->status() . ').');
                }

                Log::warning('[DryMunch Pathao Auth Failed]', ['order' => $order->order_ref, 'status' => $tokenRes->status()]);
                throw new RuntimeException('Live Pathao authentication failed (HTTP ' . $tokenRes->status() . ').');
            }

            throw new RuntimeException('Pathao live API credentials are incomplete.');
        }

        if (!$isSandbox && $provider === 'redx') {
            $baseUrl = rtrim((string) ($cfg['base_url'] ?: 'https://openapi.redx.com.bd/v1.0.0-beta'), '/');
            $token = $cfg['access_token'] ?? '';
            if ($token) {
                $res = Http::timeout(12)->withToken($token)->post("{$baseUrl}/parcel", [
                    'customer_name' => trim("{$order->customer_first_name} {$order->customer_last_name}"),
                    'customer_phone' => $order->customer_phone,
                    'delivery_area' => $order->shipping_thana ?: $order->shipping_district,
                    'delivery_area_id' => 1,
                    'customer_address' => $order->shipping_street,
                    'merchant_invoice_id' => $order->order_ref,
                    'cash_collection_amount' => $order->payment_status === 'paid' ? 0 : (int) $order->total_payable_bdt,
                    'parcel_weight' => 500,
                    'pickup_store_id' => $cfg['pickup_store_id'] ?: null,
                ]);

                if ($res->successful() && $res->json('tracking_id')) {
                    return [
                        'provider' => 'redx',
                        'tracking_code' => (string) $res->json('tracking_id'),
                    ];
                }

                Log::warning('[DryMunch RedX Dispatch Failed]', ['order' => $order->order_ref, 'status' => $res->status(), 'body' => $res->body()]);
                throw new RuntimeException('Live RedX parcel booking failed (HTTP ' . $res->status() . ').');
            }

            throw new RuntimeException('RedX live API token is missing.');
        }

        if (!$isSandbox) {
            throw new RuntimeException("Live courier API integration is not available for {$provider}. Enable sandbox mode or choose Steadfast/Pathao/RedX.");
        }

        $prefix = match ($provider) {
            'pathao' => 'DM-PTH-',
            'redx' => 'DM-RX-',
            'ecofleet' => 'DM-EF-',
            default => 'DM-SF-',
        };

        return [
            'provider' => $provider,
            'tracking_code' => $prefix . Str::upper(Str::random(8)),
        ];
    }
}
