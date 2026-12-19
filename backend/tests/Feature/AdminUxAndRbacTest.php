<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\CmsPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUxAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_rbac_roles_and_staff_permissions_enforced(): void
    {
        $superAdmin = User::where('email', 'admin@drymunch.com')->firstOrFail();
        $orderRole = AdminRole::where('slug', 'order_manager')->firstOrFail();

        // Super admin can access roles & staff and create a custom role + staff user
        $this->actingAs($superAdmin)->get('/admin/roles')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/staff')->assertOk();

        $this->actingAs($superAdmin)
            ->post('/admin/roles', [
                'name' => 'Warehouse Dispatcher',
                'description' => 'Handles packing and dispatch',
                'permissions' => ['dashboard.view', 'orders.manage'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_roles', ['name' => 'Warehouse Dispatcher']);

        $this->actingAs($superAdmin)
            ->post('/admin/staff', [
                'name' => 'Order Staff',
                'email' => 'orders@drymunch.com',
                'phone' => '01799887766',
                'admin_role_id' => $orderRole->id,
                'password' => 'Secret@123',
            ])
            ->assertRedirect();

        $staffUser = User::where('email', 'orders@drymunch.com')->firstOrFail();

        // Order Manager can view orders & customers, but receives 403 on roles, staff, and payments
        $this->actingAs($staffUser)->get('/admin')->assertOk();
        $this->actingAs($staffUser)->get('/admin/orders')->assertOk();
        $this->actingAs($staffUser)->get('/admin/customers')->assertOk();
        $this->actingAs($staffUser)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($staffUser)->get('/admin/staff')->assertStatus(403);
        $this->actingAs($staffUser)->get('/admin/integrations/payments')->assertStatus(403);
    }

    public function test_easy_product_studio_and_dynamic_variants(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $this->actingAs($admin)->get('/admin/products/create')->assertOk();

        $response = $this->actingAs($admin)
            ->post('/admin/products', [
                'title' => 'Chapai Honey Mango',
                'short_description' => 'Sweet freeze-dried mango.',
                'variants' => [
                    ['weight_label' => '100g', 'price_bdt' => 250, 'stock_qty' => 40],
                    ['weight_label' => '250g', 'price_bdt' => 490, 'compare_at_price_bdt' => 550, 'stock_qty' => 80],
                    ['weight_label' => '500g', 'price_bdt' => 920, 'stock_qty' => 20],
                ],
            ]);

        $product = Product::with('variants')->where('slug', 'chapai-honey-mango')->firstOrFail();
        $response->assertRedirect("/admin/products/{$product->id}");
        $this->actingAs($admin)->get("/admin/products/{$product->id}")->assertOk()->assertSee('Chapai Honey Mango');
        $this->assertCount(3, $product->variants);
        $this->assertSame('PURE BENGAL HARVEST', $product->origin_tag);

        $firstVariant = $product->variants->first();
        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/full", [
                'title' => 'Chapai Honey Mango Reserve',
                'is_active' => '1',
                'is_featured' => '1',
                'is_sugar_free' => '1',
                'variants' => [
                    ['id' => $firstVariant->id, 'weight_label' => '100g', 'price_bdt' => 260, 'stock_qty' => 35],
                    ['weight_label' => '1kg', 'price_bdt' => 1750, 'stock_qty' => 10],
                ],
            ])
            ->assertRedirect('/admin/products');

        $product->refresh();
        $this->assertSame('Chapai Honey Mango Reserve', $product->title);
        $this->assertCount(2, $product->variants);
        $this->assertTrue($product->variants->contains('weight_label', '1kg'));
    }

    public function test_unified_customer_directory_profiles_and_csv(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();
        $registeredCustomer = User::where('email', 'customer@drymunch.com')->firstOrFail();

        // Guest order
        $order = Order::create([
            'order_ref' => 'DM-445566',
            'customer_first_name' => 'Farhana',
            'customer_last_name' => 'Karim',
            'customer_phone' => '+8801811223344',
            'customer_email' => 'farhana@example.com',
            'shipping_street' => 'Road 11, Banani',
            'shipping_district' => 'Dhaka (ঢাকা)',
            'shipping_thana' => 'Banani',
            'shipping_post_code' => '1213',
            'delivery_zone' => 'dhaka',
            'subtotal_bdt' => 500,
            'discount_bdt' => 0,
            'shipping_fee_bdt' => 80,
            'total_payable_bdt' => 580,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
        ]);

        // Both registered customer (even with 0 orders) and guest buyer appear
        $this->actingAs($admin)
            ->get('/admin/customers')
            ->assertOk()
            ->assertSee('Tanvir Ahmed')
            ->assertSee('+8801712345678')
            ->assertSee('Farhana Karim')
            ->assertSee('+8801811223344');

        // Registered profile detail
        $this->actingAs($admin)
            ->get("/admin/customers/u-{$registeredCustomer->id}")
            ->assertOk()
            ->assertSee('Tanvir Ahmed')
            ->assertSee('Banani');

        // Guest profile detail
        $this->actingAs($admin)
            ->get('/admin/customers/p-1811223344')
            ->assertOk()
            ->assertSee('Farhana Karim')
            ->assertSee($order->order_ref);

        // CSV Export
        $csv = $this->actingAs($admin)->get('/admin/customers/export');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
    }

    public function test_branded_order_invoice_admin_and_customer_endpoints(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $orderRes = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Sadia', 'last_name' => 'Rahman', 'phone' => '01755667788'],
            'address' => ['street' => 'Gulshan Ave', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Gulshan', 'post_code' => '1212'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01755667788'),
            'items' => [['product_slug' => 'rajshahi-amrapali-mango', 'weight' => '250g', 'quantity' => 1]],
        ])->assertStatus(201);

        $orderId = $orderRes->json('order.id');
        $orderRef = $orderRes->json('order.order_ref');

        $this->actingAs($admin)
            ->get("/admin/orders/{$orderId}/invoice")
            ->assertOk()
            ->assertSee("INVOICE")
            ->assertSee($orderRef)
            ->assertSee('+8801755667788');

        $download = $this->actingAs($admin)->get("/admin/orders/{$orderId}/invoice?download=1");
        $download->assertOk();
        $this->assertStringContainsString("DryMunch-Invoice-{$orderRef}.html", (string) $download->headers->get('Content-Disposition'));

        // Customer API invoice requires matching phone
        $this->get("/api/v1/orders/{$orderRef}/invoice?phone=01900000000")->assertStatus(403);
        $this->get("/api/v1/orders/{$orderRef}/invoice?phone=01755667788")
            ->assertOk()
            ->assertSee($orderRef);
    }

    public function test_logo_favicon_menu_builder_and_page_add_to_menu(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/appearance/header-footer', [
                'topbar' => ['enabled' => '1', 'promo_text' => 'Fresh Harvest', 'hotline_label' => 'Hotline:', 'hotline_phone' => '+8801711234567'],
                'navbar' => [
                    'brand_name' => 'Dry Munch',
                    'brand_subtitle' => 'PURE HARVEST',
                    'logo_url' => 'http://127.0.0.1:8000/storage/branding/logo.png',
                    'favicon_url' => 'http://127.0.0.1:8000/storage/branding/fav.png',
                    'guarantee_badge' => '100% Pure',
                    'search_placeholder' => 'Search...',
                    'help_orders_label' => 'Help & Orders',
                ],
                'nav_label' => ['Home', 'Shop'],
                'nav_href' => ['/', '/category'],
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonPath('data.header.navbar.logo_url', 'http://127.0.0.1:8000/storage/branding/logo.png')
            ->assertJsonPath('data.header.navbar.favicon_url', 'http://127.0.0.1:8000/storage/branding/fav.png');

        $this->actingAs($admin)
            ->post('/admin/pages', [
                'title' => 'Wholesale & Corporate Gifting',
                'slug' => 'wholesale-gifting',
                'content_html' => '<h2>Corporate Packs</h2><p>Bulk orders available.</p>',
                'is_active' => '1',
                'add_to_menu' => '1',
                'menu_label' => 'Wholesale',
            ])
            ->assertRedirect('/admin/pages');

        $this->assertTrue(CmsPage::where('slug', 'wholesale-gifting')->exists());

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonFragment(['label' => 'Wholesale', 'href' => '/wholesale-gifting']);
    }
}
