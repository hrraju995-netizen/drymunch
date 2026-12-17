<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourierWebhookController extends Controller
{
    public function handle(Request $request, string $provider, SiteSettingService $settings): JsonResponse
    {
        $provider = strtolower(trim($provider));
        if (!in_array($provider, ['pathao', 'steadfast', 'redx', 'ecofleet'], true)) {
            return response()->json(['message' => 'Unknown courier provider.'], 404);
        }

        $cfg = $settings->getSecret("couriers.{$provider}");
        $configuredSecret = trim((string) ($cfg['webhook_secret'] ?? ''));
        $incomingSecret = (string) ($request->header('X-Webhook-Secret') ?? $request->header('X-Pathao-Signature') ?? $request->input('secret', ''));

        if ($configuredSecret === '' || !hash_equals($configuredSecret, $incomingSecret)) {
            return response()->json(['message' => 'Webhook secret not configured or invalid signature.'], 401);
        }

        $trackingCode = trim((string) ($request->input('tracking_code')
            ?? $request->input('consignment_id')
            ?? $request->input('tracking_id')
            ?? ''));
        $orderRef = strtoupper(trim((string) ($request->input('invoice') ?? $request->input('merchant_order_id') ?? $request->input('order_ref') ?? '')));

        if ($trackingCode === '' && $orderRef === '') {
            return response()->json(['message' => 'tracking_code or order_ref is required.'], 422);
        }

        $rawStatus = strtolower(trim((string) ($request->input('status') ?? $request->input('order_status') ?? '')));

        $order = DB::transaction(function () use ($trackingCode, $orderRef, $rawStatus, $provider) {
            $order = Order::query()
                ->when($trackingCode !== '', fn ($q) => $q->where('tracking_code', $trackingCode))
                ->when($trackingCode === '' && $orderRef !== '', fn ($q) => $q->where('order_ref', $orderRef))
                ->lockForUpdate()
                ->first();

            if (!$order) {
                return null;
            }

            $mappedStatus = match (true) {
                str_contains($rawStatus, 'deliver') => 'delivered',
                str_contains($rawStatus, 'cancel'), str_contains($rawStatus, 'return') => 'cancelled',
                str_contains($rawStatus, 'transit'), str_contains($rawStatus, 'pickup'), str_contains($rawStatus, 'ship') => 'shipped',
                default => $order->order_status,
            };

            if ($mappedStatus === 'cancelled' && $order->order_status !== 'cancelled') {
                $order->restoreStock();
            }

            $order->update([
                'courier_provider' => $provider,
                'order_status' => $mappedStatus,
            ]);

            return $order;
        });

        if (!$order) {
            return response()->json(['message' => 'Order not matched.'], 404);
        }

        return response()->json([
            'received' => true,
            'order_ref' => $order->order_ref,
            'order_status' => $order->order_status,
        ]);
    }
}
