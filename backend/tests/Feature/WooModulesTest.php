<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Services\CartPricingService;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WooModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_site_config_never_leaks_secret_keys(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/integrations/couriers/pathao', [
                'enabled' => '1',
                'sandbox' => '1',
                'base_url' => 'https://courier-api-sandbox.pathao.com',
                'client_id' => 'CLIENT-PUB-1',
                'client_secret' => 'SUPER-SECRET-PATHAO-KEY',
                'username' => 'merchant@drymunch.com',
                'password' => 'SUPER-SECRET-PASSWORD',
                'store_id' => '991',
                'webhook_secret' => 'WEBHOOK-SECRET-XYZ',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/marketing/pixels', [
                'enabled' => '1',
                'meta_pixel_id' => '1122334455',
                'capi_enabled' => '1',
                'capi_access_token' => 'EAAG-SECRET-CAPI-TOKEN',
                'capi_test_event_code' => 'TEST99',
            ])
            ->assertRedirect();

        $res = $this->getJson('/api/v1/site-config');
        $res->assertOk();

        $raw = json_encode($res->json());
        $this->assertStringContainsString('1122334455', $raw);
        $this->assertStringNotContainsString('SUPER-SECRET-PATHAO-KEY', $raw);
        $this->assertStringNotContainsString('SUPER-SECRET-PASSWORD', $raw);
        $this->assertStringNotContainsString('WEBHOOK-SECRET-XYZ', $raw);
        $this->assertStringNotContainsString('EAAG-SECRET-CAPI-TOKEN', $raw);

        // Saving courier again with blank password preserves previously stored encrypted secret
        $this->actingAs($admin)
            ->post('/admin/integrations/couriers/pathao', [
                'enabled' => '1',
                'sandbox' => '1',
                'client_id' => 'CLIENT-PUB-1',
                'client_secret' => '',
                'webhook_secret' => '',
            ])
            ->assertRedirect();

        $stored = app(SiteSettingService::class)->getSecret('couriers.pathao');
        $this->assertSame('SUPER-SECRET-PATHAO-KEY', $stored['client_secret']);
        $this->assertSame('WEBHOOK-SECRET-XYZ', $stored['webhook_secret']);
    }

    public function test_categories_subcategories_brands_and_product_filtering(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Test Export Mangoes',
                'sort_order' => 10,
            ])
            ->assertRedirect();

        $parent = Category::where('slug', 'test-export-mangoes')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Gopalbhog Lots',
                'parent_id' => $parent->id,
                'sort_order' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/brands', [
                'name' => 'Nawabganj Heritage',
                'origin_region' => 'Chapainawabganj',
            ])
            ->assertRedirect();

        $this->assertTrue(Brand::where('slug', 'nawabganj-heritage')->exists());

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'freeze-dried-fruits'])
            ->assertJsonFragment(['slug' => 'rajshahi-orchard-harvest']);

        $this->getJson('/api/v1/brands')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'dry-munch-single-origin']);

        $filtered = $this->getJson('/api/v1/products?category_slug=tropical-mango-cuts')
            ->assertOk();
        $this->assertGreaterThanOrEqual(1, $filtered->json('total'));
    }

    public function test_dynamic_shipping_and_vat_apply_in_cart_pricing_service(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/shipping', [
                'dhaka_fee' => 95,
                'outside_fee' => 145,
                'free_delivery_threshold' => 2000,
                'vat_percent' => 5,
                'vat_label' => 'VAT',
                'estimated_dhaka_days' => '24 hours',
                'estimated_outside_days' => '3 days',
                'allow_cod_outside_dhaka' => '1',
            ])
            ->assertRedirect();

        $pricing = app(CartPricingService::class)->computeTotals(1000, 1, 'dhaka', null);
        $this->assertSame(95, $pricing['shipping_fee']);
        $this->assertSame(50, $pricing['tax_amount']);
        $this->assertSame(1145, $pricing['grand_total']);
    }

    public function test_pathao_dispatch_and_courier_webhook_status_sync(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/integrations/couriers/pathao', [
                'enabled' => '1',
                'sandbox' => '1',
                'webhook_secret' => 'MY-WH-TOKEN',
            ])
            ->assertRedirect();

        $order = Order::create([
            'order_ref' => 'DM-998877',
            'customer_first_name' => 'Rahim',
            'customer_last_name' => 'Ahmed',
            'customer_phone' => '+8801711112222',
            'shipping_street' => 'House 12, Banani',
            'shipping_district' => 'Dhaka',
            'shipping_thana' => 'Banani',
            'shipping_post_code' => '1213',
            'delivery_zone' => 'dhaka',
            'subtotal_bdt' => 900,
            'discount_bdt' => 0,
            'shipping_fee_bdt' => 80,
            'total_payable_bdt' => 980,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
        ]);

        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/dispatch", ['provider' => 'pathao'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('pathao', $order->courier_provider);
        $this->assertStringStartsWith('DM-PTH-', (string) $order->tracking_code);

        // Wrong secret rejected
        $this->postJson('/api/v1/webhooks/courier/pathao', [
            'consignment_id' => $order->tracking_code,
            'status' => 'Delivered',
        ], ['X-Webhook-Secret' => 'WRONG'])->assertStatus(401);

        // Valid secret updates order status to delivered
        $this->postJson('/api/v1/webhooks/courier/pathao', [
            'consignment_id' => $order->tracking_code,
            'status' => 'Delivered',
        ], ['X-Webhook-Secret' => 'MY-WH-TOKEN'])
            ->assertOk()
            ->assertJsonPath('order_status', 'delivered');

        $this->assertSame('delivered', $order->fresh()->order_status);
    }

    public function test_theme_customizer_cms_pages_sitemap_and_reports_csv(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/appearance/theme', [
                'colors' => ['page_bg' => '#F0F4EF', 'primary_dark' => '#102010'],
                'typography' => ['heading_font' => 'Lora', 'body_font' => 'Inter', 'font_scale' => 1.05],
                'section_colors' => ['topbar_bg' => '#143018'],
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonPath('data.theme.colors.page_bg', '#F0F4EF')
            ->assertJsonPath('data.theme.typography.heading_font', 'Lora');

        $this->actingAs($admin)
            ->post('/admin/appearance/theme/reset')
            ->assertRedirect();

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonPath('data.theme.colors.page_bg', '#FAF9F5')
            ->assertJsonPath('data.theme.typography.heading_font', 'Playfair Display');

        $this->getJson('/api/v1/pages/our-story')
            ->assertOk()
            ->assertJsonPath('data.slug', 'our-story');

        $this->getJson('/api/v1/seo/sitemap-data')
            ->assertOk()
            ->assertJsonStructure(['products', 'categories', 'pages']);

        $this->actingAs($admin)
            ->get('/admin/customers')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/reports')
            ->assertOk();

        $csvRes = $this->actingAs($admin)->get('/admin/reports/export-orders');
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
    }
}
