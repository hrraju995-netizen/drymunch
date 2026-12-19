<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Order;
use App\Models\OtpVerification;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function sampleCustomer(string $phone = '01712345678'): array
    {
        return [
            'first_name' => 'Tanvir',
            'last_name' => 'Ahmed',
            'phone' => $phone,
            'email' => 'tanvir@example.com',
        ];
    }

    private function sampleAddress(): array
    {
        return [
            'street' => 'House 12, Road 7, Banani',
            'district' => 'Dhaka (ঢাকা)',
            'thana' => 'Banani',
            'post_office' => 'Banani TSO',
            'post_code' => '1213',
        ];
    }

    public function test_failed_multi_item_checkout_rolls_back_earlier_stock_decrements(): void
    {
        $products = Product::with('variants')->where('is_active', true)->take(2)->get();
        $this->assertCount(2, $products);

        $variant1 = $products[0]->variants()->where('is_active', true)->firstOrFail();
        $variant2 = $products[1]->variants()->where('is_active', true)->firstOrFail();

        $variant1->update(['stock_qty' => 10]);
        $variant2->update(['stock_qty' => 2]);

        $response = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer(),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [
                [
                    'product_slug' => $products[0]->slug,
                    'weight' => $variant1->weight_label,
                    'quantity' => 3,
                ],
                [
                    'product_slug' => $products[1]->slug,
                    'weight' => $variant2->weight_label,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(409);
        $this->assertSame(10, $variant1->fresh()->stock_qty);
        $this->assertSame(2, $variant2->fresh()->stock_qty);
    }

    public function test_idempotency_key_cannot_be_used_across_different_customers(): void
    {
        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = $product->variants()->where('is_active', true)->firstOrFail();
        $key = 'idem-security-check-001';

        $first = $this->withHeaders(['Idempotency-Key' => $key])->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer('01711111111'),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01711111111'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $first->assertStatus(201);

        $second = $this->withHeaders(['Idempotency-Key' => $key])->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer('01822222222'),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01822222222'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $second->assertStatus(409);
        $second->assertJsonMissingPath('order.order_ref');
    }

    public function test_courier_webhook_fails_closed_when_secret_empty_or_identifiers_missing(): void
    {
        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = $product->variants()->where('is_active', true)->firstOrFail();

        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer(),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $orderRes->assertStatus(201);
        $order = Order::firstOrFail();

        // Empty webhook_secret must reject with 401
        $unconfigured = $this->postJson('/api/v1/webhooks/courier/pathao', [
            'order_ref' => $order->order_ref,
            'status' => 'delivered',
        ]);
        $unconfigured->assertStatus(401);

        // Configure secret and verify missing identifiers return 422 without corrupting Order #1
        app(SiteSettingService::class)->set('couriers.pathao', [
            'webhook_secret' => 'top-secret-pathao-key',
        ], 'couriers', true, false);

        $missingIds = $this->withHeaders([
            'X-Webhook-Secret' => 'top-secret-pathao-key',
        ])->postJson('/api/v1/webhooks/courier/pathao', [
            'status' => 'delivered',
        ]);
        $missingIds->assertStatus(422);
        $this->assertSame('confirmed', $order->fresh()->order_status);
    }

    public function test_payment_callback_rejects_wrong_gateway_and_cancelled_orders(): void
    {
        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = $product->variants()->where('is_active', true)->firstOrFail();

        $codOrderRes = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer(),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $codOrderRes->assertStatus(201);
        $codRef = $codOrderRes->json('order.order_ref');
        $codTotal = (int) $codOrderRes->json('order.total_payable_bdt');

        $forged = $this->postJson('/api/v1/payments/callback/bkash', [
            'order_ref' => $codRef,
            'gateway_payment_id' => 'BK-FORGED-001',
            'amount_bdt' => $codTotal,
            'status' => 'success',
        ]);
        $forged->assertStatus(422);
        $this->assertSame('unpaid', Order::where('order_ref', $codRef)->firstOrFail()->payment_status);

        // Cancelled bKash order must also reject callback
        $bkashOrderRes = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer('01755555555'),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'bkash',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01755555555'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $bkashOrderRes->assertStatus(201);
        $bkashOrder = Order::where('order_ref', $bkashOrderRes->json('order.order_ref'))->firstOrFail();
        $bkashOrder->update(['order_status' => 'cancelled']);
        $payment = Payment::where('order_id', $bkashOrder->id)->firstOrFail();

        $cancelledCallback = $this->postJson('/api/v1/payments/callback/bkash', [
            'order_ref' => $bkashOrder->order_ref,
            'gateway_payment_id' => $payment->gateway_payment_id,
            'amount_bdt' => $bkashOrder->total_payable_bdt,
            'status' => 'success',
        ]);
        $cancelledCallback->assertStatus(422);
        $this->assertNotSame('paid', $bkashOrder->fresh()->payment_status);
    }

    public function test_admin_order_cancellation_restores_stock_once_and_blocks_dispatch(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = $product->variants()->where('is_active', true)->firstOrFail();
        $initialStock = 12;
        $variant->update(['stock_qty' => $initialStock]);

        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer(),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 4,
                ],
            ],
        ]);
        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('order.id');
        $this->assertSame(8, $variant->fresh()->stock_qty);

        // First cancellation restores 4 units
        $cancel1 = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderId}/status", [
                'order_status' => 'cancelled',
            ]);
        $cancel1->assertStatus(200);
        $this->assertSame($initialStock, $variant->fresh()->stock_qty);

        // Repeated cancel must NOT double-restore stock
        $cancel2 = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderId}/status", [
                'order_status' => 'cancelled',
            ]);
        $cancel2->assertStatus(200);
        $this->assertSame($initialStock, $variant->fresh()->stock_qty);

        // Dispatching a cancelled order returns 422
        $dispatch = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/orders/{$orderId}/dispatch", [
                'courier_provider' => 'ecofleet',
            ]);
        $dispatch->assertStatus(422);
    }

    public function test_admin_rbac_and_fail_closed_super_admin_and_active_flag(): void
    {
        $unassignedAdmin = User::create([
            'name' => 'No Role Admin',
            'email' => 'norole@drymunch.com',
            'phone' => '+8801700000011',
            'password' => Hash::make('Secret@123'),
            'role' => 'admin',
            'is_active' => true,
            'admin_role_id' => null,
        ]);
        $this->assertFalse($unassignedAdmin->isSuperAdmin());
        $this->actingAs($unassignedAdmin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);

        $orderManagerRole = AdminRole::where('slug', 'order_manager')->firstOrFail();

        $inactiveManager = User::create([
            'name' => 'Inactive Manager',
            'email' => 'inactive@drymunch.com',
            'phone' => '+8801700000012',
            'password' => Hash::make('Secret@123'),
            'role' => 'admin',
            'is_active' => false,
            'admin_role_id' => $orderManagerRole->id,
        ]);
        $this->actingAs($inactiveManager, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);

        $activeOrderManager = User::create([
            'name' => 'Order Manager',
            'email' => 'ordermgr@drymunch.com',
            'phone' => '+8801700000013',
            'password' => Hash::make('Secret@123'),
            'role' => 'admin',
            'is_active' => true,
            'admin_role_id' => $orderManagerRole->id,
        ]);
        $this->assertFalse($activeOrderManager->isSuperAdmin());

        $this->actingAs($activeOrderManager, 'sanctum')
            ->getJson('/api/v1/admin/orders')
            ->assertStatus(200);

        $this->actingAs($activeOrderManager, 'sanctum')
            ->postJson('/api/v1/admin/products', ['title' => 'Forbidden'])
            ->assertStatus(403);
    }

    public function test_vat_tax_is_persisted_on_order_and_included_in_total(): void
    {
        $settings = app(SiteSettingService::class);
        $shipping = $settings->get('shipping.config', []);
        $shipping['vat_percent'] = 5;
        $shipping['dhaka_fee'] = 80;
        $shipping['free_delivery_threshold_bdt'] = 999999;
        $settings->set('shipping.config', $shipping, 'shipping', false, true);

        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = ProductVariant::where('product_id', $product->id)->where('is_active', true)->firstOrFail();

        $res = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer(),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $res->assertStatus(201);

        $expectedTax = (int) round($variant->price_bdt * 0.05);
        $expectedTotal = $variant->price_bdt + $expectedTax + 80;

        $order = Order::where('order_ref', $res->json('order.order_ref'))->firstOrFail();
        $this->assertSame($expectedTax, (int) $order->tax_bdt);
        $this->assertEquals(5.0, (float) $order->vat_percent);
        $this->assertSame($expectedTotal, (int) $order->total_payable_bdt);
    }

    public function test_otp_verification_token_is_single_use_per_checkout(): void
    {
        $product = Product::with('variants')->where('is_active', true)->firstOrFail();
        $variant = $product->variants()->where('is_active', true)->firstOrFail();
        $phone = '01733334444';

        $send = $this->postJson('/api/v1/otp/send', [
            'phone' => $phone,
            'channel' => 'sms',
        ]);
        $send->assertStatus(200);
        $devOtp = (string) $send->json('dev_otp');
        $this->assertNotEmpty($devOtp);

        $verify = $this->postJson('/api/v1/otp/verify', [
            'phone' => $phone,
            'code' => $devOtp,
        ]);
        $verify->assertStatus(200);
        $token = $verify->json('verification_token');
        $this->assertNotEmpty($token);

        // First checkout consumes the token
        $order1Res = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer($phone),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $token,
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $order1Res->assertStatus(201);

        $otpRow = OtpVerification::where('verification_token', $token)->firstOrFail();
        $this->assertNotNull($otpRow->consumed_at);

        $order1 = Order::where('order_ref', $order1Res->json('order.order_ref'))->firstOrFail();
        $this->assertNotNull($order1->phone_verified_at);

        // Reusing the same consumed token on Order 2 must be rejected with 422
        $order2Res = $this->postJson('/api/v1/orders', [
            'customer' => $this->sampleCustomer($phone),
            'address' => $this->sampleAddress(),
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $token,
            'items' => [
                [
                    'product_slug' => $product->slug,
                    'weight' => $variant->weight_label,
                    'quantity' => 1,
                ],
            ],
        ]);
        $order2Res->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);

        $this->assertSame(1, Order::count());
    }

    public function test_html_sanitizer_strips_xss_and_neutralizes_csv_formulas(): void
    {
        $dirty = '<p>Safe <strong>Text</strong></p><script>alert(1)</script><img src="https://example.com/a.jpg" onerror="alert(2)"><a href="javascript:alert(3)">click</a>';
        $clean = HtmlSanitizer::sanitize($dirty);

        $this->assertStringContainsString('<p>Safe <strong>Text</strong></p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);

        $this->assertSame("'=CMD(\"calc\")", HtmlSanitizer::neutralizeCsvCell('=CMD("calc")'));
        $this->assertSame("'+1+1", HtmlSanitizer::neutralizeCsvCell('+1+1'));
        $this->assertSame("'@SUM(A1)", HtmlSanitizer::neutralizeCsvCell('@SUM(A1)'));
        $this->assertSame('Safe Text', HtmlSanitizer::neutralizeCsvCell('Safe Text'));
    }
}
