<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndVoucherApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cart_voucher_and_free_delivery_threshold(): void
    {
        $session = 'guest-session-12345';

        // Add 2x Mango 250g (480 * 2 = 960) -> Dhaka shipping 80 -> Grand total 1040
        $res1 = $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/cart/items', [
                'product_slug' => 'rajshahi-amrapali-mango',
                'weight' => '250g',
                'quantity' => 2,
            ]);

        $res1->assertStatus(200)
            ->assertJsonPath('cart.subtotal', 960)
            ->assertJsonPath('cart.shipping_fee', 80)
            ->assertJsonPath('cart.grand_total', 1040);

        // Invalid voucher rejected
        $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/cart/voucher', ['code' => 'BADCODE'])
            ->assertStatus(422);

        // Apply SHUDDHO10 (10% of 960 = 96) -> net 864 + 80 = 944
        $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/cart/voucher', ['code' => 'SHUDDHO10'])
            ->assertStatus(200)
            ->assertJsonPath('cart.discount_amount', 96)
            ->assertJsonPath('cart.net_subtotal', 864)
            ->assertJsonPath('cart.grand_total', 944);

        // Add Strawberry 500g (1240) -> subtotal 2200, discount 220, net 1980 >= 1500 -> free shipping (0)
        $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/cart/items', [
                'product_slug' => 'panchagarh-strawberry',
                'weight' => '500g',
                'quantity' => 1,
            ])->assertStatus(200)
            ->assertJsonPath('cart.subtotal', 2200)
            ->assertJsonPath('cart.discount_amount', 220)
            ->assertJsonPath('cart.shipping_fee', 0)
            ->assertJsonPath('cart.grand_total', 1980);
    }

    public function test_guest_cart_merges_into_user_cart_on_login(): void
    {
        $session = 'merge-session-999';

        $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/cart/items', [
                'product_slug' => 'srimangal-pineapple',
                'weight' => '250g',
                'quantity' => 1,
            ])->assertStatus(200);

        $loginRes = $this->withHeaders(['X-Cart-Session' => $session])
            ->postJson('/api/v1/auth/login', [
                'email' => 'customer@drymunch.com',
                'password' => 'Customer@123456',
            ])->assertStatus(200);

        $token = $loginRes->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/cart')
            ->assertStatus(200)
            ->assertJsonPath('cart.total_count', 1)
            ->assertJsonPath('cart.subtotal', 450);
    }
}
