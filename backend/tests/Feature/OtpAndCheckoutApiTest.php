<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpAndCheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_otp_send_cooldown_attempts_and_verification(): void
    {
        $sendRes = $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345678',
            'channel' => 'sms',
        ]);

        $sendRes->assertStatus(200)
            ->assertJsonPath('phone', '+8801712345678')
            ->assertJsonStructure(['dev_otp']);

        $otp = $sendRes->json('dev_otp');

        // Cooldown prevents immediate resend
        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345678',
            'channel' => 'sms',
        ])->assertStatus(429);

        // Wrong OTP fails
        $this->postJson('/api/v1/otp/verify', [
            'phone' => '01712345678',
            'code' => '000000',
        ])->assertStatus(422)
            ->assertJsonPath('attempts_remaining', 4);

        // Correct OTP succeeds
        $this->postJson('/api/v1/otp/verify', [
            'phone' => '01712345678',
            'code' => $otp,
        ])->assertStatus(200)
            ->assertJsonPath('verified', true)
            ->assertJsonStructure(['verification_token']);
    }

    public function test_checkout_enforces_db_prices_atomic_stock_and_idempotency(): void
    {
        $otpSend = $this->postJson('/api/v1/otp/send', ['phone' => '01799887766'])->assertStatus(200);
        $otpVerify = $this->postJson('/api/v1/otp/verify', [
            'phone' => '01799887766',
            'code' => $otpSend->json('dev_otp'),
        ])->assertStatus(200);

        $verificationToken = $otpVerify->json('verification_token');

        $mango = Product::where('slug', 'rajshahi-amrapali-mango')->first();
        $variant250 = $mango->variants()->where('weight_label', '250g')->first();
        $initialStock = $variant250->stock_qty;

        // Tampered client price (unitPrice: 1) MUST be ignored by backend; real price is 480.
        $payload = [
            'customer' => [
                'first_name' => 'Tanvir',
                'last_name' => 'Ahmed',
                'phone' => '01799887766',
                'email' => 'tanvir@example.com',
            ],
            'address' => [
                'street' => 'House 13, Road 7, Banani',
                'district' => 'Dhaka (ঢাকা)',
                'thana' => 'Banani PS',
                'post_office' => 'Banani TSO',
                'post_code' => '1213',
            ],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'voucher_code' => 'SHUDDHO10',
            'otp_verification_token' => $verificationToken,
            'items' => [
                [
                    'product_slug' => 'rajshahi-amrapali-mango',
                    'weight' => '250g',
                    'quantity' => 2,
                    'unitPrice' => 1, // Attempted price tampering
                ],
            ],
        ];

        $res = $this->withHeaders(['Idempotency-Key' => 'idem-order-001'])
            ->postJson('/api/v1/orders', $payload);

        // 2 * 480 = 960; 10% off = 96; net = 864; Dhaka shipping = 80; total = 944
        $res->assertStatus(201)
            ->assertJsonPath('order.subtotal_bdt', 960)
            ->assertJsonPath('order.discount_bdt', 96)
            ->assertJsonPath('order.shipping_fee_bdt', 80)
            ->assertJsonPath('order.total_payable_bdt', 944)
            ->assertJsonPath('order.phone_verified', true)
            ->assertJsonPath('order.order_status', 'confirmed');

        $orderRef = $res->json('order.order_ref');

        // Stock decremented atomically
        $this->assertSame($initialStock - 2, $variant250->fresh()->stock_qty);

        // Idempotency key returns existing order instead of duplicating
        $this->withHeaders(['Idempotency-Key' => 'idem-order-001'])
            ->postJson('/api/v1/orders', $payload)
            ->assertStatus(200)
            ->assertJsonPath('order.order_ref', $orderRef);

        // Public order tracking works with order_ref + phone
        $this->getJson("/api/v1/orders/track?order_ref={$orderRef}&phone=01799887766")
            ->assertStatus(200)
            ->assertJsonPath('tracking.order_ref', $orderRef)
            ->assertJsonPath('tracking.total_payable_bdt', 944);
    }

    public function test_out_of_stock_returns_409_and_bkash_callback_verifies_amount(): void
    {
        $strawberry = Product::where('slug', 'panchagarh-strawberry')->first();
        $variant500 = $strawberry->variants()->where('weight_label', '500g')->first();
        $variant500->update(['stock_qty' => 2]);

        // Ordering more than available stock returns 409 Conflict
        $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'A', 'last_name' => 'B', 'phone' => '01711112222'],
            'address' => ['street' => 'Road 1', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Gulshan', 'post_code' => '1212'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'bkash',
            'items' => [['product_slug' => 'panchagarh-strawberry', 'weight' => '500g', 'quantity' => 5]],
        ])->assertStatus(409);

        // Valid bKash order (2 * 1240 = 2480 >= 1500 -> shipping 0)
        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'A', 'last_name' => 'B', 'phone' => '01711112222'],
            'address' => ['street' => 'Road 1', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Gulshan', 'post_code' => '1212'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'bkash',
            'items' => [['product_slug' => 'panchagarh-strawberry', 'weight' => '500g', 'quantity' => 2]],
        ])->assertStatus(201)
            ->assertJsonPath('order.total_payable_bdt', 2480)
            ->assertJsonPath('payment.requires_action', true);

        $orderRef = $orderRes->json('order.order_ref');

        // Tampered callback amount rejected
        $this->postJson('/api/v1/payments/callback/bkash', [
            'order_ref' => $orderRef,
            'amount_bdt' => 100,
            'status' => 'success',
        ])->assertStatus(422);

        // Exact amount marks paid & confirmed
        $this->postJson('/api/v1/payments/callback/bkash', [
            'order_ref' => $orderRef,
            'amount_bdt' => 2480,
            'status' => 'success',
            'trx_id' => 'BKASH-TRX-9988',
        ])->assertStatus(200)
            ->assertJsonPath('payment_status', 'paid')
            ->assertJsonPath('order_status', 'confirmed');
    }
}
