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

    public function test_storefront_cms_shop_grid_sidebar_and_pages_config(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/appearance/storefront')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/appearance/storefront', [
                '_tab' => 'shop',
                'shop' => [
                    'desktop_columns' => 4,
                    'mobile_columns' => 2,
                    'products_per_page' => 4,
                    'pagination_mode' => 'pagination',
                    'eyebrow' => 'FRESH SEASONAL HARVEST',
                    'sidebar' => [
                        'enabled' => '1',
                        'title' => 'Filter Fruits',
                        'reset_label' => 'Clear Filters',
                        'package_enabled' => '1',
                        'package_title' => 'Pack Weight',
                        'focus_enabled' => '1',
                        'focus_title' => 'Wellness Benefit',
                        'price_enabled' => '1',
                        'price_title' => 'Budget Range',
                        'price_min' => 250,
                        'price_step' => 50,
                        'regions_enabled' => '1',
                        'regions_title' => 'Origin District',
                        'lab_enabled' => '1',
                        'lab_title' => 'Certified Lab Pure',
                        'lab_description' => 'Verified zero moisture.',
                    ],
                ],
                'sb_focus_id' => ['energy', 'gut'],
                'sb_focus_label' => ['Clean Energy', 'Gut Health'],
                'sb_focus_sub' => ['Pre-workout fuel', 'Live enzymes'],
                'cart' => [
                    'title' => 'My Fruit Basket',
                    'checkout_cta_label' => 'Go To Checkout',
                ],
                'checkout' => [
                    'heading' => 'Complete Your Order',
                    'place_order_label' => 'Confirm Harvest Order',
                ],
                'other' => [
                    'track_heading' => 'Where Is My Parcel?',
                    'login_heading' => 'Member Sign In',
                ],
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonPath('data.pages.shop.desktop_columns', 4)
            ->assertJsonPath('data.pages.shop.products_per_page', 4)
            ->assertJsonPath('data.pages.shop.pagination_mode', 'pagination')
            ->assertJsonPath('data.pages.shop.eyebrow', 'FRESH SEASONAL HARVEST')
            ->assertJsonPath('data.pages.shop.sidebar.title', 'Filter Fruits')
            ->assertJsonPath('data.pages.shop.sidebar.health_focus.0.id', 'energy')
            ->assertJsonPath('data.pages.shop.sidebar.health_focus.0.label', 'Clean Energy')
            ->assertJsonPath('data.pages.cart.title', 'My Fruit Basket')
            ->assertJsonPath('data.pages.cart.checkout_cta_label', 'Go To Checkout')
            ->assertJsonPath('data.pages.checkout.heading', 'Complete Your Order')
            ->assertJsonPath('data.pages.checkout.place_order_label', 'Confirm Harvest Order')
            ->assertJsonPath('data.pages.other.track_heading', 'Where Is My Parcel?')
            ->assertJsonPath('data.pages.other.login_heading', 'Member Sign In');
    }

    public function test_faqs_manager_crud_reflects_in_public_api(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/faqs')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/faqs', [
                'question' => 'Do you deliver to Sylhet?',
                'answer' => 'Yes, within 48 hours via insured courier.',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $faq = \App\Models\Faq::where('question', 'Do you deliver to Sylhet?')->firstOrFail();

        $this->getJson('/api/v1/faqs')
            ->assertOk()
            ->assertJsonFragment(['question' => 'Do you deliver to Sylhet?']);

        $this->actingAs($admin)
            ->patch("/admin/faqs/{$faq->id}", [
                'question' => 'Do you deliver to Sylhet & Chattogram?',
                'answer' => 'Yes, nationwide across all 64 districts.',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/faqs')
            ->assertOk()
            ->assertJsonFragment(['question' => 'Do you deliver to Sylhet & Chattogram?']);

        $this->actingAs($admin)
            ->delete("/admin/faqs/{$faq->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_homepage_sections_signature_fruits_columns_and_limit(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/appearance/sections')
            ->assertOk();

        $this->actingAs($admin)
            ->post('/admin/appearance/sections', [
                'sections' => [
                    'signature_fruits' => [
                        'enabled' => '1',
                        'desktop_columns' => 3,
                        'mobile_columns' => 1,
                        'max_items' => 4,
                        'quick_add_label' => 'Add Now',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->assertJsonPath('data.sections.home.signature_fruits.desktop_columns', 3)
            ->assertJsonPath('data.sections.home.signature_fruits.mobile_columns', 1)
            ->assertJsonPath('data.sections.home.signature_fruits.max_items', 4)
            ->assertJsonPath('data.sections.home.signature_fruits.quick_add_label', 'Add Now');
    }

    public function test_categories_and_subcategories_can_be_assigned_independently_to_header_menu(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        // 1. Create top-level category with add_to_menu enabled
        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Freeze Dried Berries',
                'slug' => 'freeze-dried-berries',
                'add_to_menu' => '1',
            ])
            ->assertRedirect();

        $parent = Category::where('slug', 'freeze-dried-berries')->firstOrFail();

        $navItems = $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->json('data.header.navbar.nav_items');

        $this->assertTrue(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?cat=freeze-dried-berries'
                && ($item['label'] ?? '') === 'Freeze Dried Berries'
        ));

        // 2. Create sub-category with add_to_menu enabled and custom label
        $this->actingAs($admin)
            ->post('/admin/categories', [
                'name' => 'Panchagarh Strawberries',
                'slug' => 'panchagarh-strawberries',
                'parent_id' => $parent->id,
                'add_to_menu' => '1',
                'menu_label' => 'Strawberries',
            ])
            ->assertRedirect();

        $sub = Category::where('slug', 'panchagarh-strawberries')->firstOrFail();

        $navItems = $this->getJson('/api/v1/site-config')
            ->assertOk()
            ->json('data.header.navbar.nav_items');

        $this->assertTrue(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?sub=panchagarh-strawberries'
                && ($item['label'] ?? '') === 'Strawberries'
        ));

        // 3. Toggle sub-category off and back on via 1-click route
        $this->actingAs($admin)
            ->post("/admin/categories/{$sub->id}/toggle-menu")
            ->assertRedirect();

        $navItems = $this->getJson('/api/v1/site-config')->json('data.header.navbar.nav_items');
        $this->assertFalse(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?sub=panchagarh-strawberries'
        ));

        $this->actingAs($admin)
            ->post("/admin/categories/{$sub->id}/toggle-menu")
            ->assertRedirect();

        $navItems = $this->getJson('/api/v1/site-config')->json('data.header.navbar.nav_items');
        $this->assertTrue(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?sub=panchagarh-strawberries'
        ));

        // 4. Uncheck add_to_menu on parent edit removes it from header menu
        $this->actingAs($admin)
            ->patch("/admin/categories/{$parent->id}", [
                'name' => 'Freeze Dried Berries',
                'is_active' => '1',
                'add_to_menu' => '0',
            ])
            ->assertRedirect();

        $navItems = $this->getJson('/api/v1/site-config')->json('data.header.navbar.nav_items');
        $this->assertFalse(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?cat=freeze-dried-berries'
        ));

        // 5. Menu Builder page renders both Category and Sub-Category quick-add links
        $this->actingAs($admin)
            ->get('/admin/appearance/header-footer')
            ->assertOk()
            ->assertSee('/category?cat=freeze-dried-berries', false)
            ->assertSee('/category?sub=panchagarh-strawberries', false);

        // Save both explicitly through Menu Builder
        $this->actingAs($admin)
            ->post('/admin/appearance/header-footer', [
                'nav_label' => ['Home', 'Freeze Dried Berries', 'Strawberries'],
                'nav_href' => ['/', '/category?cat=freeze-dried-berries', '/category?sub=panchagarh-strawberries'],
            ])
            ->assertRedirect();

        $navItems = $this->getJson('/api/v1/site-config')->json('data.header.navbar.nav_items');
        $this->assertCount(3, $navItems);
        $this->assertSame('/category?cat=freeze-dried-berries', $navItems[1]['href']);
        $this->assertSame('/category?sub=panchagarh-strawberries', $navItems[2]['href']);

        // 6. Deleting sub-category cleans up its header menu link
        $this->actingAs($admin)
            ->delete("/admin/categories/{$sub->id}")
            ->assertRedirect();

        $navItems = $this->getJson('/api/v1/site-config')->json('data.header.navbar.nav_items');
        $this->assertFalse(collect($navItems)->contains(
            fn ($item) => ($item['href'] ?? '') === '/category?sub=panchagarh-strawberries'
        ));
    }
}
