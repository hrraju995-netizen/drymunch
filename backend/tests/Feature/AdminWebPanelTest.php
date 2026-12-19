<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWebPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_admin_login_and_customer_cannot_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200)->assertSee('Admin Panel Sign In');

        $this->post('/admin/login', [
            'email' => 'customer@drymunch.com',
            'password' => 'Customer@123456',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_login_view_all_pages_and_perform_management_actions(): void
    {
        $this->post('/admin/login', [
            'email' => 'admin@drymunch.com',
            'password' => 'Admin@123456',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertStatus(200)->assertSee('Dashboard Overview');
        $this->get('/admin/orders')->assertStatus(200)->assertSee('Orders & Courier Dispatch');
        $this->get('/admin/products')->assertStatus(200)->assertSee('Rajshahi Amrapali Mango');
        $this->get('/admin/vouchers')->assertStatus(200)->assertSee('SHUDDHO10');
        $this->get('/admin/reviews')->assertStatus(200)->assertSee('Customer Reviews Moderation');

        // Variant stock/price update
        $variant = Product::where('slug', 'rajshahi-amrapali-mango')->first()->variants()->first();
        $this->patch("/admin/variants/{$variant->id}", [
            'price_bdt' => 495,
            'stock_qty' => 150,
        ])->assertRedirect();
        $this->assertSame(495, $variant->fresh()->price_bdt);
        $this->assertSame(150, $variant->fresh()->stock_qty);

        // Voucher creation
        $this->post('/admin/vouchers', [
            'code' => 'MANGO15',
            'discount_type' => 'percent',
            'discount_value' => 15,
            'min_order_bdt' => 400,
        ])->assertRedirect();
        $this->assertDatabaseHas('vouchers', ['code' => 'MANGO15']);

        // Order creation via API then courier dispatch in Admin Panel
        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Raju', 'last_name' => 'Bhai', 'phone' => '01712345678'],
            'address' => ['street' => 'Banani Rd 7', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Banani', 'post_code' => '1213'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01712345678'),
            'items' => [['product_slug' => 'rajshahi-amrapali-mango', 'weight' => '250g', 'quantity' => 1]],
        ])->assertStatus(201);

        $orderId = $orderRes->json('order.id');
        $this->get("/admin/orders/{$orderId}")->assertStatus(200);
        $this->post("/admin/orders/{$orderId}/dispatch", ['provider' => 'steadfast'])->assertRedirect();
        $this->assertSame('shipped', Order::find($orderId)->order_status);

        // Review moderation
        $review = Review::first();
        $this->patch("/admin/reviews/{$review->id}", [
            'status' => 'approved',
            'is_featured' => '1',
        ])->assertRedirect();
        $this->assertTrue((bool) $review->fresh()->is_featured);

        // Logout
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
