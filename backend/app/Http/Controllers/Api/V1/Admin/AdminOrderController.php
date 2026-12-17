<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CourierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminOrderController extends Controller
{
    public function __construct(private readonly CourierService $courier)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Order::with('items')->latest('id');

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->input('order_status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('order_ref', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('customer_first_name', 'like', "%{$q}%");
            });
        }

        return response()->json($query->paginate(20));
    }

    public function show(int $id): JsonResponse
    {
        $order = Order::with(['items', 'payments'])->findOrFail($id);

        return response()->json(['order' => $order]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'in:pending,confirmed,packed,shipped,delivered,cancelled'],
            'payment_status' => ['sometimes', 'in:unpaid,pending,paid,failed,refunded'],
        ]);

        $order = DB::transaction(function () use ($id, $validated) {
            $order = Order::lockForUpdate()->findOrFail($id);

            if ($validated['order_status'] === 'cancelled' && $order->order_status !== 'cancelled') {
                $order->restoreStock();
            }

            $order->update($validated);

            return $order->fresh();
        });

        return response()->json([
            'message' => 'Order status updated.',
            'order' => $order,
        ]);
    }

    public function dispatchCourier(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            return response()->json([
                'message' => "Cannot dispatch a {$order->order_status} order.",
            ], 422);
        }

        $validated = $request->validate([
            'provider' => ['nullable', 'in:pathao,steadfast,redx,ecofleet'],
        ]);

        try {
            $dispatch = $this->courier->dispatch($order, $validated['provider'] ?? 'steadfast');
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }

        $order->update([
            'courier_provider' => $dispatch['provider'],
            'tracking_code' => $dispatch['tracking_code'],
            'order_status' => 'shipped',
        ]);

        return response()->json([
            'message' => 'Order dispatched to courier.',
            'order' => $order->fresh(),
        ]);
    }
}
