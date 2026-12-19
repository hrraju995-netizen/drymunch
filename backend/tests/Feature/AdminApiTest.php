<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_non_admin_user_gets_403_on_admin_endpoints(): void
    {
        $customer = User::where('email', 'customer@drymunch.com')->first();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_admin_can_manage_products_orders_vouchers_and_reviews(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->first();

        // Dashboard
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['stats', 'low_stock_variants', 'recent_orders']);

        // Update variant stock
        $product = Product::where('slug', 'rajshahi-amrapali-mango')->first();
        $variant = $product->variants()->first();

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/variants/{$variant->id}/stock", [
                'stock_qty' => 250,
            ])->assertStatus(200)
            ->assertJsonPath('variant.stock_qty', 250);

        // Voucher CRUD
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/admin/vouchers', [
                'code' => 'EID20',
                'discount_type' => 'percent',
                'discount_value' => 20,
                'min_order_bdt' => 500,
            ])->assertStatus(201)
            ->assertJsonPath('voucher.code', 'EID20');

        // Create order then dispatch via admin
        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Admin', 'last_name' => 'Test', 'phone' => '01755667788'],
            'address' => ['street' => 'Mirpur 10', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Mirpur', 'post_code' => '1216'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01755667788'),
            'items' => [['product_slug' => 'rajshahi-amrapali-mango', 'weight' => '250g', 'quantity' => 1]],
        ])->assertStatus(201);

        $orderId = $orderRes->json('order.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/orders/{$orderId}/dispatch", ['provider' => 'steadfast'])
            ->assertStatus(200)
            ->assertJsonPath('order.order_status', 'shipped')
            ->assertJsonPath('order.courier_provider', 'steadfast');

        // Review moderation
        $review = Review::first();
        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/reviews/{$review->id}", ['status' => 'approved', 'is_featured' => true])
            ->assertStatus(200)
            ->assertJsonPath('review.is_featured', true);
    }
}
