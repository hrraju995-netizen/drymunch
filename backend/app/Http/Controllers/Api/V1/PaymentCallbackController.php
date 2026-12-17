<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentCallbackController extends Controller
{
    public function __construct(private readonly PaymentGatewayService $payments)
    {
    }

    public function callback(Request $request, string $gateway): JsonResponse
    {
        $validated = $request->validate([
            'order_ref' => ['required', 'string', 'max:30'],
            'gateway_payment_id' => ['nullable', 'string', 'max:120'],
            'trx_id' => ['nullable', 'string', 'max:120'],
            'amount_bdt' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string', 'max:40'],
            'callback_token' => ['nullable', 'string', 'max:128'],
        ]);

        $gateway = strtolower(trim($gateway));
        $orderRef = strtoupper(trim($validated['order_ref']));
        $signatureHeader = $request->header('X-Payment-Signature');

        $result = DB::transaction(function () use ($orderRef, $gateway, $validated, $signatureHeader) {
            $order = Order::where('order_ref', $orderRef)->lockForUpdate()->firstOrFail();

            if ($order->payment_status === 'paid') {
                return [
                    'status_code' => 200,
                    'body' => [
                        'message' => 'Payment already verified.',
                        'order_ref' => $order->order_ref,
                        'payment_status' => $order->payment_status,
                        'order_status' => $order->order_status,
                    ],
                ];
            }

            $verification = $this->payments->verifyCallback(
                $gateway,
                $validated,
                $order,
                $signatureHeader ? (string) $signatureHeader : null
            );

            if (!$verification['verified']) {
                if (!($verification['authentic'] ?? false)) {
                    return [
                        'status_code' => 422,
                        'body' => [
                            'message' => $verification['message'],
                        ],
                    ];
                }

                $order->update(['payment_status' => 'failed']);
                Payment::where('order_id', $order->id)
                    ->where('gateway', $gateway)
                    ->latest('id')
                    ->first()?->update([
                        'status' => 'failed',
                        'raw_payload' => $validated,
                    ]);

                return [
                    'status_code' => 422,
                    'body' => [
                        'message' => $verification['message'],
                        'order_ref' => $order->order_ref,
                        'payment_status' => 'failed',
                    ],
                ];
            }

            $payment = Payment::where('order_id', $order->id)
                ->where('gateway', $gateway)
                ->latest('id')
                ->first();

            if ($payment) {
                $payment->update([
                    'gateway_payment_id' => $validated['gateway_payment_id'] ?? $payment->gateway_payment_id,
                    'trx_id' => $verification['trx_id'],
                    'status' => 'paid',
                    'raw_payload' => $validated,
                    'verified_at' => now(),
                ]);
            }

            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'confirmed' : $order->order_status,
            ]);

            return [
                'status_code' => 200,
                'body' => [
                    'message' => 'Payment verified and order confirmed.',
                    'order_ref' => $order->order_ref,
                    'payment_status' => 'paid',
                    'order_status' => $order->fresh()->order_status,
                    'trx_id' => $verification['trx_id'],
                ],
            ];
        });

        return response()->json($result['body'], $result['status_code']);
    }
}
