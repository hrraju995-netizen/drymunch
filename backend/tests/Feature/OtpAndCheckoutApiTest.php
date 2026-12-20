<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OtpVerification;
use App\Models\Product;
use App\Models\User;
use App\Services\SiteSettingService;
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

        $otpToken = $this->issueVerifiedOtpToken('01711112222');

        // Ordering more than available stock returns 409 Conflict (and does NOT consume the OTP token)
        $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'A', 'last_name' => 'B', 'phone' => '01711112222'],
            'address' => ['street' => 'Road 1', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Gulshan', 'post_code' => '1212'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'bkash',
            'otp_verification_token' => $otpToken,
            'items' => [['product_slug' => 'panchagarh-strawberry', 'weight' => '500g', 'quantity' => 5]],
        ])->assertStatus(409);

        // Valid bKash order (2 * 1240 = 2480 >= 1500 -> shipping 0)
        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'A', 'last_name' => 'B', 'phone' => '01711112222'],
            'address' => ['street' => 'Road 1', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Gulshan', 'post_code' => '1212'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'bkash',
            'otp_verification_token' => $otpToken,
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

    public function test_order_cannot_be_placed_without_valid_sms_or_whatsapp_otp(): void
    {
        $basePayload = fn (string $phone, ?string $token = null) => array_filter([
            'customer' => [
                'first_name' => 'Tanvir',
                'last_name' => 'Ahmed',
                'phone' => $phone,
            ],
            'address' => [
                'street' => 'Road 7, Banani',
                'district' => 'Dhaka (ঢাকা)',
                'thana' => 'Banani',
                'post_code' => '1213',
            ],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $token,
            'items' => [
                [
                    'product_slug' => 'rajshahi-amrapali-mango',
                    'weight' => '250g',
                    'quantity' => 1,
                ],
            ],
        ], fn ($v) => $v !== null);

        // Missing token rejected
        $this->postJson('/api/v1/orders', $basePayload('01711112222'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);
        $this->assertSame(0, Order::count());

        // Forged token rejected
        $this->postJson('/api/v1/orders', $basePayload('01711112222', 'forged-token-123456'))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);
        $this->assertSame(0, Order::count());

        // Token belonging to another phone rejected
        $otherPhoneToken = $this->issueVerifiedOtpToken('01711112222', 'sms');
        $this->postJson('/api/v1/orders', $basePayload('01833334444', $otherPhoneToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);
        $this->assertSame(0, Order::count());

        // Expired verification rejected (> 30 minutes old)
        $expiredToken = $this->issueVerifiedOtpToken('01744445555', 'sms');
        OtpVerification::where('verification_token', $expiredToken)
            ->update(['verified_at' => now()->subMinutes(31)]);
        $this->postJson('/api/v1/orders', $basePayload('01744445555', $expiredToken))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);
        $this->assertSame(0, Order::count());

        // End-to-end WhatsApp OTP verification succeeds
        $waSend = $this->postJson('/api/v1/otp/send', [
            'phone' => '01766667777',
            'channel' => 'whatsapp',
        ])->assertStatus(200)
            ->assertJsonPath('channel', 'whatsapp');

        $waVerify = $this->postJson('/api/v1/otp/verify', [
            'phone' => '01766667777',
            'code' => $waSend->json('dev_otp'),
        ])->assertStatus(200)
            ->assertJsonPath('verified', true);

        $this->postJson('/api/v1/orders', $basePayload('01766667777', $waVerify->json('verification_token')))
            ->assertStatus(201)
            ->assertJsonPath('order.phone_verified', true)
            ->assertJsonPath('order.order_status', 'confirmed');
    }

    public function test_sms_and_whatsapp_channel_toggles_work_independently_and_disabling_both_disables_otp_system(): void
    {
        $settings = app(SiteSettingService::class);

        // SMS disabled, WhatsApp enabled
        $settings->set('sms.public', [
            'otp_enabled' => false,
            'whatsapp_enabled' => true,
        ], 'sms', false, true);

        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345601',
            'channel' => 'sms',
        ])->assertStatus(422);

        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345601',
            'channel' => 'whatsapp',
        ])->assertStatus(200)
            ->assertJsonPath('channel', 'whatsapp');

        // SMS enabled, WhatsApp disabled
        $settings->set('sms.public', [
            'otp_enabled' => true,
            'whatsapp_enabled' => false,
        ], 'sms', false, true);

        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345602',
            'channel' => 'whatsapp',
        ])->assertStatus(422);

        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345602',
            'channel' => 'sms',
        ])->assertStatus(200)
            ->assertJsonPath('channel', 'sms');

        // Admin disables BOTH channels — entire OTP system turns off
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->post('/admin/integrations/sms', [
                'otp_enabled' => '0',
                'whatsapp_enabled' => '0',
                'provider' => 'log',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $resolved = $settings->getResolvedSmsPublic();
        $this->assertFalse($resolved['otp_enabled']);
        $this->assertFalse($resolved['whatsapp_enabled']);
        $this->assertFalse($settings->isOtpVerificationEnabled());

        $this->getJson('/api/v1/site-config')
            ->assertStatus(200)
            ->assertJsonPath('data.sms.otp_enabled', false)
            ->assertJsonPath('data.sms.whatsapp_enabled', false);

        // OTP endpoints return 422 when both channels are disabled
        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345603',
            'channel' => 'sms',
        ])->assertStatus(422);

        $this->postJson('/api/v1/otp/send', [
            'phone' => '01712345603',
            'channel' => 'whatsapp',
        ])->assertStatus(422);

        $this->postJson('/api/v1/otp/verify', [
            'phone' => '01712345603',
            'code' => '123456',
        ])->assertStatus(422);

        // Placing an order without an OTP token succeeds
        $orderPayload = [
            'customer' => [
                'first_name' => 'Tanvir',
                'last_name' => 'Ahmed',
                'phone' => '01712345603',
            ],
            'address' => [
                'street' => 'Road 7, Banani',
                'district' => 'Dhaka (ঢাকা)',
                'thana' => 'Banani',
                'post_code' => '1213',
            ],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'items' => [
                [
                    'product_slug' => 'rajshahi-amrapali-mango',
                    'weight' => '250g',
                    'quantity' => 1,
                ],
            ],
        ];

        $this->postJson('/api/v1/orders', $orderPayload)
            ->assertStatus(201)
            ->assertJsonPath('order.phone_verified', false)
            ->assertJsonPath('order.order_status', 'pending');

        // Re-enabling either channel via admin re-enforces OTP on order placement
        $this->actingAs($admin)
            ->post('/admin/integrations/sms', [
                'otp_enabled' => '1',
                'whatsapp_enabled' => '0',
                'provider' => 'log',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->postJson('/api/v1/orders', $orderPayload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp_verification_token']);
    }
}
