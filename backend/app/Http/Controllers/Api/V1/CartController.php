<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Services\CartPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(private readonly CartPricingService $pricing)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function addItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_slug' => ['required', 'string', 'max:120'],
            'weight' => ['nullable', 'string', 'max:30'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $weight = $validated['weight'] ?? '250g';
        $qty = (int) ($validated['quantity'] ?? 1);

        $variant = $this->pricing->findVariant($validated['product_slug'], $weight);
        if (!$variant) {
            return response()->json([
                'message' => 'Selected product variant is unavailable.',
            ], 404);
        }

        $cart = $this->resolveCart($request);
        $existing = $cart->items()->where('product_variant_id', $variant->id)->first();
        $targetQty = ($existing ? $existing->quantity : 0) + $qty;

        if ($variant->stock_qty < $targetQty) {
            return response()->json([
                'message' => "Only {$variant->stock_qty} units left in stock for {$variant->product->title} ({$variant->weight_label}).",
            ], 409);
        }

        if ($existing) {
            $existing->update(['quantity' => $targetQty]);
        } else {
            $cart->items()->create([
                'product_variant_id' => $variant->id,
                'quantity' => $qty,
            ]);
        }

        return response()->json([
            'message' => 'Item added to cart.',
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function updateItem(Request $request, int $itemId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $cart = $this->resolveCart($request);
        $item = $cart->items()->with('variant.product')->findOrFail($itemId);

        if ((int) $validated['quantity'] === 0) {
            $item->delete();
        } else {
            $qty = (int) $validated['quantity'];
            if ($item->variant && $item->variant->stock_qty < $qty) {
                return response()->json([
                    'message' => "Only {$item->variant->stock_qty} units available in stock.",
                ], 409);
            }
            $item->update(['quantity' => $qty]);
        }

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function removeItem(Request $request, int $itemId): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $cart->items()->where('id', $itemId)->delete();

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function clear(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $cart->items()->delete();
        $cart->update(['voucher_code' => null]);

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $cart = $this->resolveCart($request);
        $summary = $this->pricing->summarizeCart($cart);
        $result = $this->pricing->validateVoucher($validated['code'], (int) $summary['subtotal']);

        if (!$result['valid']) {
            return response()->json([
                'message' => $result['message'],
            ], 422);
        }

        $cart->update(['voucher_code' => $result['voucher']->code]);

        return response()->json([
            'message' => $result['message'],
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function removeVoucher(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request);
        $cart->update(['voucher_code' => null]);

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function updateDeliveryZone(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'delivery_zone' => ['required', 'in:dhaka,outside'],
        ]);

        $cart = $this->resolveCart($request);
        $cart->update(['delivery_zone' => $validated['delivery_zone']]);

        return response()->json([
            'cart' => $this->pricing->summarizeCart($cart->fresh()),
        ])->header('X-Cart-Session', $cart->session_token ?? '');
    }

    public function validateVoucherCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
        ]);

        $subtotal = (int) ($validated['subtotal'] ?? 0);
        if ($subtotal === 0) {
            $cart = $this->resolveCart($request);
            $summary = $this->pricing->summarizeCart($cart);
            $subtotal = (int) $summary['subtotal'];
        }

        $result = $this->pricing->validateVoucher($validated['code'], $subtotal);

        if (!$result['valid']) {
            return response()->json(['valid' => false, 'message' => $result['message']], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $result['voucher']->code,
            'discount_amount' => $result['discount'],
            'discount_type' => $result['voucher']->discount_type,
            'discount_value' => $result['voucher']->discount_value,
            'message' => $result['message'],
        ]);
    }

    private function resolveCart(Request $request): Cart
    {
        $user = $request->user('sanctum');
        if ($user) {
            return Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['delivery_zone' => 'dhaka']
            );
        }

        $sessionToken = trim((string) $request->header('X-Cart-Session', ''));
        if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/', $sessionToken)) {
            $sessionToken = (string) Str::uuid();
        }

        return Cart::whereNull('user_id')->firstOrCreate(
            ['session_token' => $sessionToken],
            ['delivery_zone' => 'dhaka', 'user_id' => null]
        );
    }
}
