<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminBulkPreviewNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_order_item_photos_bulk_courier_dispatch_and_bulk_invoices(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $o1 = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Amina', 'last_name' => 'Begum', 'phone' => '01711001122'],
            'address' => ['street' => 'Road 4, Dhanmondi', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Dhanmondi', 'post_code' => '1209'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01711001122'),
            'items' => [['product_slug' => 'rajshahi-amrapali-mango', 'weight' => '250g', 'quantity' => 1]],
        ])->assertStatus(201)->json('order');

        $o2 = $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Kamal', 'last_name' => 'Hasan', 'phone' => '01811002233'],
            'address' => ['street' => 'Sector 7, Uttara', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Uttara', 'post_code' => '1230'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01811002233'),
            'items' => [['product_slug' => 'srimangal-pineapple', 'weight' => '250g', 'quantity' => 2]],
        ])->assertStatus(201)->json('order');

        // Order detail shows product image snapshot
        $this->actingAs($admin)
            ->get("/admin/orders/{$o1['id']}")
            ->assertOk()
            ->assertSee('Rajshahi Amrapali Mango')
            ->assertSee('product-1.png');

        // Bulk courier dispatch
        $this->actingAs($admin)
            ->post('/admin/orders/bulk', [
                'ids' => [$o1['id'], $o2['id']],
                'bulk_action' => 'dispatch_courier',
                'courier_provider' => 'steadfast',
            ])
            ->assertRedirect();

        $order1 = Order::findOrFail($o1['id']);
        $order2 = Order::findOrFail($o2['id']);
        $this->assertSame('steadfast', $order1->courier_provider);
        $this->assertSame('shipped', $order1->order_status);
        $this->assertSame('steadfast', $order2->courier_provider);
        $this->assertNotEmpty($order2->tracking_code);

        // Bulk invoices view & download
        $bulkInv = $this->actingAs($admin)
            ->get("/admin/orders/bulk-invoices?ids[]={$o1['id']}&ids[]={$o2['id']}&download=1");
        $bulkInv->assertOk();
        $bulkInv->assertSee($o1['order_ref']);
        $bulkInv->assertSee($o2['order_ref']);
        $bulkInv->assertSee('Rajshahi Amrapali Mango');
        $bulkInv->assertSee('Srimangal Pineapple');
        $this->assertStringContainsString('DryMunch-Bulk-Invoices-2-Orders.html', (string) $bulkInv->headers->get('Content-Disposition'));
    }

    public function test_standalone_product_view_and_bulk_product_actions(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $products = Product::take(2)->get();
        $ids = $products->pluck('id')->all();

        $this->actingAs($admin)
            ->get("/admin/products/{$ids[0]}")
            ->assertOk()
            ->assertSee($products[0]->title)
            ->assertSee('Live Storefront Preview');

        $this->actingAs($admin)
            ->post('/admin/products/bulk', [
                'ids' => $ids,
                'bulk_action' => 'deactivate',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) Product::findOrFail($ids[0])->is_active);
        $this->assertFalse((bool) Product::findOrFail($ids[1])->is_active);

        $this->actingAs($admin)
            ->post('/admin/products/bulk', [
                'ids' => $ids,
                'bulk_action' => 'delete',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('products', ['id' => $ids[0]]);
        $this->assertDatabaseMissing('products', ['id' => $ids[1]]);
    }

    public function test_universal_bulk_actions_and_in_admin_page_view(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $catIds = Category::take(2)->pluck('id')->all();
        $this->actingAs($admin)->post('/admin/categories/bulk', ['ids' => $catIds, 'bulk_action' => 'deactivate'])->assertRedirect();
        $this->assertFalse((bool) Category::findOrFail($catIds[0])->is_active);

        $brandIds = Brand::take(2)->pluck('id')->all();
        $this->actingAs($admin)->post('/admin/brands/bulk', ['ids' => $brandIds, 'bulk_action' => 'deactivate'])->assertRedirect();
        $this->assertFalse((bool) Brand::findOrFail($brandIds[0])->is_active);

        $page = CmsPage::firstOrFail();
        $this->actingAs($admin)->get("/admin/pages/{$page->id}")->assertOk()->assertSee($page->title);
        $this->actingAs($admin)->post('/admin/pages/bulk', ['ids' => [$page->id], 'bulk_action' => 'draft'])->assertRedirect();
        $this->assertFalse((bool) $page->fresh()->is_active);

        $voucher = Voucher::firstOrFail();
        $this->actingAs($admin)->post('/admin/vouchers/bulk', ['ids' => [$voucher->id], 'bulk_action' => 'disable'])->assertRedirect();
        $this->assertFalse((bool) $voucher->fresh()->is_active);

        $review = Review::firstOrFail();
        $this->actingAs($admin)->post('/admin/reviews/bulk', ['ids' => [$review->id], 'bulk_action' => 'reject'])->assertRedirect();
        $this->assertSame('rejected', $review->fresh()->status);

        $customer = User::where('role', 'customer')->firstOrFail();
        $csvRes = $this->actingAs($admin)->post('/admin/customers/bulk', [
            'identifiers' => ["u-{$customer->id}"],
            'bulk_action' => 'export_csv',
        ]);
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
    }

    public function test_header_order_notifications_and_rbac_enforcement(): void
    {
        $admin = User::where('email', 'admin@drymunch.com')->firstOrFail();

        $this->postJson('/api/v1/orders', [
            'customer' => ['first_name' => 'Nabil', 'last_name' => 'Chowdhury', 'phone' => '01722334455'],
            'address' => ['street' => 'Mirpur 10', 'district' => 'Dhaka (ঢাকা)', 'thana' => 'Mirpur', 'post_code' => '1216'],
            'delivery_zone' => 'dhaka',
            'payment_method' => 'cod',
            'otp_verification_token' => $this->issueVerifiedOtpToken('01722334455'),
            'items' => [['product_slug' => 'rajshahi-amrapali-mango', 'weight' => '250g', 'quantity' => 1]],
        ])->assertStatus(201);

        $notif = $this->actingAs($admin)->getJson('/admin/notifications/orders');
        $notif->assertOk()
            ->assertJsonStructure(['unread_count', 'pending_count', 'latest_orders' => [['order_ref', 'thumb_url', 'show_url']]]);
        $this->assertGreaterThanOrEqual(1, $notif->json('unread_count'));

        $this->actingAs($admin)->postJson('/admin/notifications/mark-read')->assertOk()->assertJsonPath('unread_count', 0);

        $afterRead = $this->actingAs($admin)->getJson('/admin/notifications/orders')->assertOk();
        $this->assertSame(0, $afterRead->json('unread_count'));

        // Restricted staff cannot run product bulk delete
        $orderRole = AdminRole::where('slug', 'order_manager')->firstOrFail();
        $orderStaff = User::create([
            'name' => 'Limited Order Staff',
            'email' => 'limited@drymunch.com',
            'password' => Hash::make('Secret@123'),
            'role' => 'admin',
            'admin_role_id' => $orderRole->id,
            'is_active' => true,
        ]);

        $prodId = Product::firstOrFail()->id;
        $this->actingAs($orderStaff)
            ->post('/admin/products/bulk', ['ids' => [$prodId], 'bulk_action' => 'delete'])
            ->assertStatus(403);
    }
}
