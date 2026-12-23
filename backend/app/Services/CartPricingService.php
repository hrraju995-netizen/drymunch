<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use App\Models\Voucher;

class CartPricingService
{
    public const SLUG_ALIASES = [
        'srimangal-honey-queen-pineapple-250g' => 'srimangal-pineapple',
    ];

    public static function resolveSlug(string $slug): string
    {
        return self::SLUG_ALIASES[$slug] ?? $slug;
    }

    public function validateVoucher(?string $rawCode, int $subtotal, ?Voucher $preloadedVoucher = null): array
    {
        $code = strtoupper(trim((string) $rawCode));
        if ($code === '') {
            return ['valid' => false, 'voucher' => null, 'discount' => 0, 'message' => 'Please enter a voucher code.'];
        }

        $voucher = $preloadedVoucher && strtoupper((string) $preloadedVoucher->code) === $code
            ? $preloadedVoucher
            : Voucher::where('code', $code)->first();
        if (!$voucher || !$voucher->is_active) {
            return ['valid' => false, 'voucher' => null, 'discount' => 0, 'message' => 'Invalid voucher code. Try DRYMUNCH10'];
        }

        if ($voucher->starts_at && $voucher->starts_at->isFuture()) {
            return ['valid' => false, 'voucher' => null, 'discount' => 0, 'message' => 'This voucher is not active yet.'];
        }

        if ($voucher->expires_at && $voucher->expires_at->isPast()) {
            return ['valid' => false, 'voucher' => null, 'discount' => 0, 'message' => 'This voucher has expired.'];
        }

        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            return ['valid' => false, 'voucher' => null, 'discount' => 0, 'message' => "Voucher {$voucher->code} usage limit ({$voucher->usage_limit} uses) has been reached and is no longer available."];
        }

        if ($voucher->min_order_bdt > 0 && $subtotal < $voucher->min_order_bdt) {
            return [
                'valid' => false,
                'voucher' => null,
                'discount' => 0,
                'message' => "Minimum order of ৳{$voucher->min_order_bdt} required for {$voucher->code}.",
            ];
        }

        $discount = 0;
        if ($subtotal > 0) {
            if ($voucher->discount_type === 'percent') {
                $discount = (int) round(($subtotal * $voucher->discount_value) / 100);
                if ($voucher->max_discount_bdt !== null) {
                    $discount = min($discount, (int) $voucher->max_discount_bdt);
                }
            } else {
                $discount = (int) $voucher->discount_value;
            }
            $discount = min($discount, $subtotal);
        }

        return [
            'valid' => true,
            'voucher' => $voucher,
            'discount' => max(0, $discount),
            'message' => $voucher->discount_type === 'percent'
                ? "Voucher {$voucher->code} applied ({$voucher->discount_value}% off)!"
                : "Voucher {$voucher->code} applied (৳{$discount} off)!",
        ];
    }

    public function summarizeCart(Cart $cart): array
    {
        $cart->loadMissing(['items.variant.product']);

        $lines = [];
        $subtotal = 0;
        $totalCount = 0;

        foreach ($cart->items as $cartItem) {
            $variant = $cartItem->variant;
            $product = $variant?->product;
            if (!$variant || !$product || !$product->is_active || !$variant->is_active) {
                continue;
            }

            $qty = max(1, (int) $cartItem->quantity);
            $unitPrice = (int) $variant->price_bdt;
            $lineSubtotal = $unitPrice * $qty;
            $subtotal += $lineSubtotal;
            $totalCount += $qty;

            $lines[] = [
                'cart_item_id' => $cartItem->id,
                'lineKey' => "{$product->slug}__{$variant->weight_label}",
                'id' => $product->slug,
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'title' => $product->title,
                'weight' => $variant->weight_label,
                'sizeLabel' => $variant->title,
                'unitPrice' => $unitPrice,
                'perGramText' => '৳' . number_format((float) $variant->per_gram, 2) . '/g',
                'quantity' => $qty,
                'lineSubtotal' => $lineSubtotal,
                'image' => $product->image_url,
                'locationPill' => $product->location_pill,
                'highlightPill' => $product->top_pill,
                'stock_qty' => (int) $variant->stock_qty,
            ];
        }

        $zone = $cart->delivery_zone === 'outside' ? 'outside' : 'dhaka';
        $totals = $this->computeTotals($subtotal, count($lines), $zone, $cart->voucher_code);

        return array_merge([
            'session_token' => $cart->session_token,
            'delivery_zone' => $zone,
            'items' => $lines,
            'total_count' => $totalCount,
        ], $totals);
    }

    public function computeTotals(int $subtotal, int $lineCount, string $deliveryZone = 'dhaka', ?string $voucherCode = null, ?Voucher $preloadedVoucher = null): array
    {
        $discountAmount = 0;
        $appliedCode = null;
        $voucherObj = null;

        if ($voucherCode && $lineCount > 0) {
            $res = $this->validateVoucher($voucherCode, $subtotal, $preloadedVoucher);
            if ($res['valid']) {
                $discountAmount = $res['discount'];
                $appliedCode = $res['voucher']->code;
                $voucherObj = $res['voucher'];
            }
        }

        $netSubtotal = max(0, $subtotal - $discountAmount);
        $shippingConfig = app(SiteSettingService::class)->get('shipping.config', []);
        $threshold = (int) ($shippingConfig['free_delivery_threshold'] ?? config('drymunch.free_delivery_threshold', 1500));
        $baseFee = $deliveryZone === 'outside'
            ? (int) ($shippingConfig['outside_fee'] ?? config('drymunch.shipping_fees.outside', 120))
            : (int) ($shippingConfig['dhaka_fee'] ?? config('drymunch.shipping_fees.dhaka', 80));

        $shippingFee = ($lineCount === 0 || $netSubtotal >= $threshold) ? 0 : $baseFee;
        $vatPercent = max(0, (float) ($shippingConfig['vat_percent'] ?? 0));
        $taxAmount = ($lineCount > 0 && $vatPercent > 0) ? (int) round(($netSubtotal * $vatPercent) / 100) : 0;
        $grandTotal = $netSubtotal + $shippingFee + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'voucher_code' => $appliedCode,
            'voucher' => $voucherObj,
            'discount_amount' => $discountAmount,
            'net_subtotal' => $netSubtotal,
            'vat_percent' => $vatPercent,
            'tax_amount' => $taxAmount,
            'free_delivery_threshold' => $threshold,
            'shipping_fee' => $shippingFee,
            'grand_total' => $grandTotal,
        ];
    }

    public function findVariant(string $productSlug, string $weight): ?ProductVariant
    {
        $slug = self::resolveSlug($productSlug);

        return ProductVariant::whereHas('product', function ($q) use ($slug) {
            $q->where('slug', $slug)->where('is_active', true);
        })
            ->where('weight_label', $weight)
            ->where('is_active', true)
            ->first();
    }
}
