<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuSubmenuAndProductGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_nested_menu_builder_dropdown_saving_and_sanitization(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/appearance/header-footer', [
                'topbar' => [
                    'enabled' => '1',
                    'promo_text' => 'Fresh Harvest',
                    'hotline_label' => 'Hotline:',
                    'hotline_phone' => '+8801711234567',
                ],
                'navbar' => [
                    'brand_name' => 'Dry Munch',
                    'brand_subtitle' => 'PURE HARVEST',
                ],
                'nav_items' => [
                    [
                        'label' => 'Home',
                        'href' => '/',
                    ],
                    [
                        'label' => 'Products',
                        'href' => '#',
                        'children' => [
                            ['label' => 'Mangoes', 'href' => '/category?cat=mango'],
                            ['label' => 'Bad Link', 'href' => 'javascript:alert(1)'],
                            ['label' => 'Pineapples', 'href' => '/category?cat=pineapple'],
                        ],
                    ],
                    [
                        'label' => 'Auto Parent',
                        'href' => '',
                        'children' => [
                            ['label' => 'Our Story', 'href' => '/our-story'],
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $res = $this->getJson('/api/v1/site-config')->assertOk();
        $navItems = $res->json('data.header.navbar.nav_items');

        $this->assertCount(3, $navItems);
        $this->assertSame('Home', $navItems[0]['label']);
        $this->assertArrayNotHasKey('children', $navItems[0]);

        $this->assertSame('Products', $navItems[1]['label']);
        $this->assertSame('#', $navItems[1]['href']);
        $this->assertCount(2, $navItems[1]['children']);
        $this->assertSame('Mangoes', $navItems[1]['children'][0]['label']);
        $this->assertSame('Pineapples', $navItems[1]['children'][1]['label']);

        $this->assertSame('Auto Parent', $navItems[2]['label']);
        $this->assertSame('#', $navItems[2]['href']);
        $this->assertSame('/our-story', $navItems[2]['children'][0]['href']);

        // Header-footer admin page renders submenu items properly
        $this->actingAs($admin)
            ->get('/admin/appearance/header-footer')
            ->assertOk()
            ->assertSee('Mangoes')
            ->assertSee('Pineapples');
    }

    public function test_legacy_flat_nav_input_and_category_delete_cleans_submenu_children(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        // Legacy flat nav_label[] / nav_href[] backward compatibility
        $this->actingAs($admin)
            ->post('/admin/appearance/header-footer', [
                'topbar' => ['enabled' => '1', 'promo_text' => 'Hi'],
                'navbar' => ['brand_name' => 'Dry Munch'],
                'nav_label' => ['Home', 'Shop'],
                'nav_href' => ['/', '/category'],
            ])
            ->assertRedirect();

        $items = app(SiteSettingService::class)->getMerged('header.navbar')['nav_items'];
        $this->assertCount(2, $items);
        $this->assertSame('Shop', $items[1]['label']);

        // Create category and put it inside a submenu
        $this->actingAs($admin)
            ->post('/admin/categories', ['name' => 'Seasonal Picks'])
            ->assertRedirect();

        $cat = Category::where('slug', 'seasonal-picks')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/appearance/header-footer', [
                'topbar' => ['enabled' => '1', 'promo_text' => 'Hi'],
                'navbar' => ['brand_name' => 'Dry Munch'],
                'nav_items' => [
                    [
                        'label' => 'Explore',
                        'href' => '#',
                        'children' => [
                            ['label' => 'Seasonal Picks', 'href' => '/category?cat=seasonal-picks'],
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        // Category index should detect it as In Menu
        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertOk()
            ->assertSee('In Menu');

        // Deleting category cleans up the submenu child and removes empty children key
        $this->actingAs($admin)
            ->delete("/admin/categories/{$cat->id}")
            ->assertRedirect();

        $afterItems = app(SiteSettingService::class)->getMerged('header.navbar')['nav_items'];
        $this->assertCount(1, $afterItems);
        $this->assertSame('Explore', $afterItems[0]['label']);
        $this->assertArrayNotHasKey('children', $afterItems[0]);
    }

    public function test_product_gallery_create_upload_update_and_api_response(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $this->actingAs($admin)->get('/admin/products/create')->assertOk()->assertSee('Product Gallery Images');

        $cover = UploadedFile::fake()->image('cover.png', 400, 400);
        $gal1 = UploadedFile::fake()->image('texture.png', 400, 400);
        $galBulk = UploadedFile::fake()->image('serving.png', 400, 400);

        $response = $this->actingAs($admin)->post('/admin/products', [
            'title' => 'Gallery Mango Test',
            'short_description' => 'Crispy mango with multi-image gallery.',
            'image_file' => $cover,
            'gallery_submitted' => '1',
            'gallery_items' => [
                [
                    'tabLabel' => 'Texture',
                    'caption' => 'Close-up crunch',
                    'file' => $gal1,
                ],
                [
                    'tabLabel' => 'Lab Tech',
                    'caption' => 'Vacuum dried',
                    'image' => '/images/products/product-2.png',
                ],
                [
                    'tabLabel' => 'Bad',
                    'image' => 'javascript:alert(1)',
                ],
            ],
            'gallery_files' => [$galBulk],
            'variants' => [
                ['weight_label' => '250g', 'price_bdt' => 500, 'stock_qty' => 25],
            ],
        ]);

        $product = Product::where('slug', 'gallery-mango-test')->firstOrFail();
        $response->assertRedirect("/admin/products/{$product->id}");

        $this->assertCount(3, $product->gallery_items);
        $this->assertSame('Texture', $product->gallery_items[0]['tabLabel']);
        $this->assertSame('Lab Tech', $product->gallery_items[1]['tabLabel']);
        $this->assertSame('/images/products/product-2.png', $product->gallery_items[1]['image']);
        $this->assertSame('View 3', $product->gallery_items[2]['tabLabel']);

        Storage::disk('public')->assertExists(str_replace(asset('storage/') . '/', '', $product->image_url));
        Storage::disk('public')->assertExists(str_replace(asset('storage/') . '/', '', $product->gallery_items[0]['image']));
        Storage::disk('public')->assertExists(str_replace(asset('storage/') . '/', '', $product->gallery_items[2]['image']));

        // Admin product detail view displays gallery strip
        $this->actingAs($admin)
            ->get("/admin/products/{$product->id}")
            ->assertOk()
            ->assertSee('Product Gallery (4)')
            ->assertSee('Texture');

        // Public API auto-prepends main image without duplicating it
        $apiRes = $this->getJson("/api/v1/products/{$product->slug}")->assertOk();
        $apiGallery = $apiRes->json('product.galleryItems');
        $this->assertCount(4, $apiGallery);
        $this->assertSame($product->image_url, $apiGallery[0]['image']);
        $this->assertSame('Main View', $apiGallery[0]['tabLabel']);
        $this->assertSame('Texture', $apiGallery[1]['tabLabel']);

        // Partial PATCH without gallery_submitted preserves existing gallery items
        $this->actingAs($admin)->patch("/admin/products/{$product->id}/full", [
            'title' => 'Gallery Mango Test Renamed',
            'is_active' => '1',
        ])->assertRedirect('/admin/products');

        $product->refresh();
        $this->assertSame('Gallery Mango Test Renamed', $product->title);
        $this->assertCount(3, $product->gallery_items);

        // Full PATCH with gallery_submitted=1 and empty gallery clears saved gallery items
        $this->actingAs($admin)->patch("/admin/products/{$product->id}/full", [
            'title' => 'Gallery Mango Cleared',
            'gallery_submitted' => '1',
        ])->assertRedirect('/admin/products');

        $product->refresh();
        $this->assertSame([], $product->gallery_items);
    }
}
