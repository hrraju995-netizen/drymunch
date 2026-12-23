<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OtpVerification;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\CartPricingService;
use App\Services\MetaCapiService;
use App\Services\PaymentGatewayService;
use App\Services\PhoneNormalizer;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(
        private readonly CartPricingService $pricing,
        private readonly PaymentGatewayService $payments,
    ) {
    }

    public function store(Request $request, SiteSettingService $settings): JsonResponse
    {
        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if (strlen($idempotencyKey) > 100) {
            return response()->json(['message' => 'Invalid Idempotency-Key header.'], 422);
        }

        $smsPublic = $settings->getResolvedSmsPublic();
        $enabledChannels = array_values(array_filter([
            !empty($smsPublic['otp_enabled']) ? 'sms' : null,
            !empty($smsPublic['whatsapp_enabled']) ? 'whatsapp' : null,
        ]));
        $otpRequired = !empty($enabledChannels);
        $channelLabel = count($enabledChannels) === 2
            ? 'SMS or WhatsApp'
            : (count($enabledChannels) === 1
                ? ($enabledChannels[0] === 'sms' ? 'SMS' : 'WhatsApp')
                : 'SMS or WhatsApp');

        $validated = $request->validate([
            'customer.first_name' => ['required', 'string', 'min:1', 'max:80'],
            'customer.last_name' => ['nullable', 'string', 'max:80'],
            'customer.phone' => ['required', 'string', 'max:25'],
            'customer.email' => ['nullable', 'email', 'max:160'],
            'address.street' => ['required', 'string', 'min:3', 'max:500'],
            'address.district' => ['required', 'string', 'max:100'],
            'address.thana' => ['required', 'string', 'max:100'],
            'address.post_office' => ['nullable', 'string', 'max:100'],
            'address.post_code' => ['required', 'string', 'max:20'],
            'delivery_zone' => ['required', 'in:dhaka,outside'],
            'payment_method' => ['required', 'in:cod,bkash,nagad,card'],
            'rider_note' => ['nullable', 'string', 'max:500'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'otp_verification_token' => $otpRequired
                ? ['required', 'string', 'max:100']
                : ['nullable', 'string', 'max:100'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.product_slug' => ['required_with:items', 'string', 'max:120'],
            'items.*.weight' => ['required_with:items', 'string', 'max:30'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:50'],
        ], [
            'otp_verification_token.required' => "Please verify your mobile number via {$channelLabel} OTP before placing your order.",
        ]);

        $normalizedPhone = PhoneNormalizer::normalize($validated['customer']['phone']);
        if (!PhoneNormalizer::isValidBangladeshMobile($normalizedPhone)) {
            throw ValidationException::withMessages([
                'customer.phone' => ['Please enter a valid Bangladeshi mobile number (e.g. 01712345678).'],
            ]);
        }

        $user = $request->user('sanctum');

        if ($idempotencyKey !== '') {
            $existingOrder = Order::with(['items', 'payments'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingOrder) {
                $ownsByUser = $user && $existingOrder->user_id && (int) $existingOrder->user_id === (int) $user->id;
                $ownsByPhone = $existingOrder->customer_phone === $normalizedPhone;
                if (!$ownsByUser && !$ownsByPhone) {
                    return response()->json([
                        'message' => 'Idempotency key has already been used.',
                    ], 409);
                }

                $latestPayment = $existingOrder->payments->last();
                return response()->json([
                    'message' => 'Order already placed.',
                    'order' => $this->formatOrder($existingOrder),
                    'payment' => $latestPayment ? [
                        'gateway' => $latestPayment->gateway,
                        'gateway_payment_id' => $latestPayment->gateway_payment_id,
                        'status' => $latestPayment->status,
                        'requires_action' => $latestPayment->gateway !== 'cod' && $latestPayment->status !== 'paid',
                    ] : null,
                ], 200);
            }
        }

        if (!$this->payments->isMethodEnabled($validated['payment_method'])) {
            throw ValidationException::withMessages([
                'payment_method' => ['Selected payment method is currently disabled.'],
            ]);
        }

        $shippingCfg = $settings->get('shipping.config', []);
        if ($validated['delivery_zone'] === 'outside' && $validated['payment_method'] === 'cod' && !($shippingCfg['allow_cod_outside_dhaka'] ?? true)) {
            throw ValidationException::withMessages([
                'payment_method' => ['Cash on Delivery is currently disabled for outside Dhaka deliveries. Please choose bKash, Nagad, or Card.'],
            ]);
        }

        $otpToken = !empty($validated['otp_verification_token']) ? (string) $validated['otp_verification_token'] : null;
        $sessionToken = trim((string) $request->header('X-Cart-Session', ''));

        $result = DB::transaction(function () use (
            $validated,
            $normalizedPhone,
            $otpToken,
            $otpRequired,
            $enabledChannels,
            $channelLabel,
            $user,
            $sessionToken,
            $idempotencyKey
        ) {
            $otpRecord = null;
            $phoneVerifiedAt = null;

            if ($otpRequired) {
                $otpRecord = OtpVerification::where('verification_token', $otpToken)
                    ->where('phone', $normalizedPhone)
                    ->whereIn('channel', $enabledChannels)
                    ->whereNotNull('verified_at')
                    ->whereNull('consumed_at')
                    ->where('verified_at', '>=', now()->subMinutes(30))
                    ->lockForUpdate()
                    ->first();

                if (!$otpRecord) {
                    return [
                        'error' => "Invalid or expired OTP verification. Please verify your mobile number via {$channelLabel} OTP again.",
                        'field' => 'otp_verification_token',
                        'status' => 422,
                    ];
                }

                $phoneVerifiedAt = $otpRecord->verified_at;
            }

            $serverCart = null;
            if ($user) {
                $serverCart = Cart::with('items.variant.product')->where('user_id', $user->id)->first();
            } elseif ($sessionToken !== '' && preg_match('/^[A-Za-z0-9_-]{8,80}$/', $sessionToken)) {
                $serverCart = Cart::with('items.variant.product')->whereNull('user_id')->where('session_token', $sessionToken)->first();
            }

            $requestedLines = [];
            if (!empty($validated['items'])) {
                foreach ($validated['items'] as $entry) {
                    $slug = CartPricingService::resolveSlug($entry['product_slug']);
                    $key = "{$slug}__{$entry['weight']}";
                    if (!isset($requestedLines[$key])) {
                        $requestedLines[$key] = [
                            'product_slug' => $slug,
                            'weight' => $entry['weight'],
                            'quantity' => (int) $entry['quantity'],
                        ];
                    } else {
                        $requestedLines[$key]['quantity'] += (int) $entry['quantity'];
                    }
                }
            } elseif ($serverCart && $serverCart->items->isNotEmpty()) {
                foreach ($serverCart->items as $ci) {
                    if ($ci->variant && $ci->variant->product) {
                        $slug = $ci->variant->product->slug;
                        $weight = $ci->variant->weight_label;
                        $key = "{$slug}__{$weight}";
                        $requestedLines[$key] = [
                            'product_slug' => $slug,
                            'weight' => $weight,
                            'quantity' => (int) $ci->quantity,
                        ];
                    }
                }
            }

            if (empty($requestedLines)) {
                return ['error' => 'Your cart is empty.', 'status' => 422];
            }

            ksort($requestedLines);

            // Pass 1: Lock and validate ALL variants before performing any stock decrement
            $lockedVariants = [];
            $resolvedOrderItems = [];
            $subtotal = 0;

            foreach ($requestedLines as $line) {
                $variant = ProductVariant::with('product')
                    ->whereHas('product', fn ($q) => $q->where('slug', $line['product_slug'])->where('is_active', true))
                    ->where('weight_label', $line['weight'])
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$variant || !$variant->product) {
                    return [
                        'error' => "Product {$line['product_slug']} ({$line['weight']}) is no longer available.",
                        'status' => 422,
                    ];
                }

                if ($line['quantity'] > 50 || $variant->stock_qty < $line['quantity']) {
                    return [
                        'error' => "Insufficient stock for {$variant->product->title} ({$variant->weight_label}). Available: {$variant->stock_qty}.",
                        'status' => 409,
                    ];
                }

                $unitPrice = (int) $variant->price_bdt;
                $lineTotal = $unitPrice * $line['quantity'];
                $subtotal += $lineTotal;

                $lockedVariants[] = ['variant' => $variant, 'quantity' => $line['quantity']];
                $resolvedOrderItems[] = [
                    'product_id' => $variant->product->id,
                    'product_variant_id' => $variant->id,
                    'product_slug' => $variant->product->slug,
                    'title_snapshot' => $variant->product->title,
                    'weight_snapshot' => $variant->weight_label,
                    'image_snapshot' => $variant->product->image_url,
                    'unit_price_bdt' => $unitPrice,
                    'quantity' => $line['quantity'],
                    'line_total_bdt' => $lineTotal,
                ];
            }

            $explicitVoucher = !empty($validated['voucher_code']) ? strtoupper(trim((string) $validated['voucher_code'])) : null;
            $voucherCode = $explicitVoucher ?: $serverCart?->voucher_code;
            $lockedVoucher = null;

            if ($voucherCode) {
                $lockedVoucher = Voucher::where('code', strtoupper(trim($voucherCode)))->lockForUpdate()->first();
                $voucherCheck = $this->pricing->validateVoucher($voucherCode, $subtotal, $lockedVoucher);
                if (!$voucherCheck['valid']) {
                    if ($explicitVoucher) {
                        return [
                            'error' => $voucherCheck['message'],
                            'field' => 'voucher_code',
                            'status' => 422,
                        ];
                    }
                    $voucherCode = null;
                    $lockedVoucher = null;
                }
            }

            $totals = $this->pricing->computeTotals(
                $subtotal,
                count($resolvedOrderItems),
                $validated['delivery_zone'],
                $voucherCode,
                $lockedVoucher
            );

            // Check voucher usage limit atomically before mutating stock
            if ($totals['voucher_code'] && $totals['discount_amount'] > 0 && $lockedVoucher) {
                if ($lockedVoucher->usage_limit !== null && $lockedVoucher->used_count >= $lockedVoucher->usage_limit) {
                    return [
                        'error' => "Voucher {$lockedVoucher->code} usage limit ({$lockedVoucher->usage_limit} uses) has been reached and is no longer available.",
                        'field' => 'voucher_code',
                        'status' => 422,
                    ];
                }
            }

            // Pass 2: Safe to mutate stock & voucher usage now that all validations succeeded
            foreach ($lockedVariants as $entry) {
                $variant = $entry['variant'];
                $variant->decrement('stock_qty', $entry['quantity']);
                $remainingTotal = $variant->product->variants()->where('is_active', true)->sum('stock_qty');
                if ($remainingTotal <= 0) {
                    $variant->product->update(['stock_status' => 'Out of Stock']);
                } elseif ($remainingTotal <= 25 && $variant->product->stock_status === 'In Stock') {
                    $variant->product->update(['stock_status' => 'Limited Harvest']);
                }
            }

            if ($totals['voucher_code'] && $totals['discount_amount'] > 0 && $lockedVoucher) {
                $lockedVoucher->increment('used_count');
            }

            if ($otpRecord) {
                $otpRecord->update(['consumed_at' => now()]);
            }

            $orderRef = $this->generateUniqueOrderRef();
            $paymentMethod = $validated['payment_method'];

            $order = Order::create([
                'order_ref' => $orderRef,
                'user_id' => $user?->id,
                'customer_first_name' => strip_tags(trim($validated['customer']['first_name'])),
                'customer_last_name' => strip_tags(trim($validated['customer']['last_name'] ?? '')),
                'customer_phone' => $normalizedPhone,
                'customer_email' => !empty($validated['customer']['email']) ? strtolower(trim($validated['customer']['email'])) : null,
                'phone_verified_at' => $phoneVerifiedAt,
                'shipping_street' => strip_tags(trim($validated['address']['street'])),
                'shipping_district' => strip_tags(trim($validated['address']['district'])),
                'shipping_thana' => strip_tags(trim($validated['address']['thana'])),
                'shipping_post_office' => !empty($validated['address']['post_office']) ? strip_tags(trim($validated['address']['post_office'])) : null,
                'shipping_post_code' => strip_tags(trim($validated['address']['post_code'])),
                'delivery_zone' => $validated['delivery_zone'],
                'subtotal_bdt' => $totals['subtotal'],
                'discount_bdt' => $totals['discount_amount'],
                'voucher_code' => $totals['voucher_code'],
                'shipping_fee_bdt' => $totals['shipping_fee'],
                'tax_bdt' => $totals['tax_amount'],
                'vat_percent' => $totals['vat_percent'],
                'total_payable_bdt' => $totals['grand_total'],
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === 'cod' ? 'unpaid' : 'pending',
                'order_status' => $paymentMethod === 'cod' && $phoneVerifiedAt ? 'confirmed' : 'pending',
                'rider_note' => !empty($validated['rider_note']) ? strip_tags(trim($validated['rider_note'])) : null,
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            ]);

            foreach ($resolvedOrderItems as $itemData) {
                $order->items()->create($itemData);
            }

            $gateway = $this->payments->gatewayForMethod($paymentMethod);
            $payment = Payment::create([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'amount_bdt' => $order->total_payable_bdt,
                'status' => 'initiated',
            ]);

            if ($serverCart) {
                $serverCart->items()->delete();
                $serverCart->update(['voucher_code' => null]);
            }

            return [
                'order' => $order->load('items'),
                'payment' => $payment,
            ];
        });

        if (isset($result['error'])) {
            $payload = ['message' => $result['error']];
            if (!empty($result['field'])) {
                $payload['errors'] = [$result['field'] => [$result['error']]];
            }
            return response()->json($payload, $result['status']);
        }

        /** @var Order $order */
        $order = $result['order'];
        /** @var Payment $payment */
        $payment = $result['payment'];

        $paymentInit = $this->payments->initiate($order, $payment);

        app(MetaCapiService::class)->sendPurchaseEvent(
            $order,
            $request->ip(),
            $request->userAgent()
        );

        return response()->json([
            'message' => "Order {$order->order_ref} placed successfully!",
            'order' => $this->formatOrder($order),
            'payment' => $paymentInit,
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['items', 'payments'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'orders' => collect($orders->items())->map(fn (Order $o) => $this->formatOrder($o)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, string $orderRef): JsonResponse
    {
        $order = Order::with(['items', 'payments'])
            ->where('order_ref', strtoupper($orderRef))
            ->firstOrFail();

        $user = $request->user();
        if ($order->user_id !== $user->id && !$user->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'order' => $this->formatOrder($order),
        ]);
    }

    public function track(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_ref' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:25'],
        ]);

        $normalizedPhone = PhoneNormalizer::normalize($validated['phone']);
        $order = Order::with('items')
            ->where('order_ref', strtoupper(trim($validated['order_ref'])))
            ->where('customer_phone', $normalizedPhone)
            ->first();

        if (!$order) {
            return response()->json([
                'message' => 'No order found matching that Order ID and mobile number.',
            ], 404);
        }

        return response()->json([
            'tracking' => [
                'order_ref' => $order->order_ref,
                'order_status' => $order->order_status,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'courier_provider' => $order->courier_provider,
                'tracking_code' => $order->tracking_code,
                'delivery_zone' => $order->delivery_zone,
                'total_payable_bdt' => $order->total_payable_bdt,
                'placed_at' => $order->created_at?->toIso8601String(),
                'items' => $order->items->map(fn (OrderItem $i) => [
                    'title' => $i->title_snapshot,
                    'weight' => $i->weight_snapshot,
                    'quantity' => $i->quantity,
                    'line_total_bdt' => $i->line_total_bdt,
                ]),
            ],
        ]);
    }

    public function invoice(Request $request, string $orderRef): Response|JsonResponse
    {
        $phone = trim((string) $request->query('phone', ''));
        if ($phone === '') {
            return response()->json(['message' => 'Phone number is required to access this invoice.'], 403);
        }

        $order = Order::with(['items', 'payments'])
            ->where('order_ref', strtoupper(trim($orderRef)))
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Invoice not found or phone number does not match.'], 403);
        }

        $normalizedInput = PhoneNormalizer::normalize($phone);
        $inputLast10 = substr(preg_replace('/\D+/', '', $normalizedInput), -10);
        $orderLast10 = substr(preg_replace('/\D+/', '', (string) $order->customer_phone), -10);

        if (strlen($inputLast10) !== 10 || $inputLast10 !== $orderLast10) {
            return response()->json(['message' => 'Invoice not found or phone number does not match.'], 403);
        }

        return app(\App\Http\Controllers\Admin\AdminInvoiceController::class)
            ->renderInvoiceResponse($order, $request, false);
    }

    private function generateUniqueOrderRef(): string
    {
        do {
            $ref = 'DM-' . random_int(100000, 999999);
        } while (Order::where('order_ref', $ref)->exists());

        return $ref;
    }

    private function formatOrder(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_ref' => $order->order_ref,
            'order_status' => $order->order_status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'delivery_zone' => $order->delivery_zone,
            'subtotal_bdt' => $order->subtotal_bdt,
            'discount_bdt' => $order->discount_bdt,
            'voucher_code' => $order->voucher_code,
            'shipping_fee_bdt' => $order->shipping_fee_bdt,
            'tax_bdt' => (int) ($order->tax_bdt ?? 0),
            'vat_percent' => (float) ($order->vat_percent ?? 0),
            'total_payable_bdt' => $order->total_payable_bdt,
            'courier_provider' => $order->courier_provider,
            'tracking_code' => $order->tracking_code,
            'phone_verified' => (bool) $order->phone_verified_at,
            'customer' => [
                'first_name' => $order->customer_first_name,
                'last_name' => $order->customer_last_name,
                'phone' => $order->customer_phone,
                'email' => $order->customer_email,
            ],
            'address' => [
                'street' => $order->shipping_street,
                'district' => $order->shipping_district,
                'thana' => $order->shipping_thana,
                'post_office' => $order->shipping_post_office,
                'post_code' => $order->shipping_post_code,
            ],
            'items' => $order->items->map(fn (OrderItem $item) => [
                'product_slug' => $item->product_slug,
                'title' => $item->title_snapshot,
                'weight' => $item->weight_snapshot,
                'image' => $item->image_snapshot,
                'unit_price_bdt' => $item->unit_price_bdt,
                'quantity' => $item->quantity,
                'line_total_bdt' => $item->line_total_bdt,
            ]),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
