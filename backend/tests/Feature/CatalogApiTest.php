<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_products_listing_and_filtering(): void
    {
        $this->getJson('/api/v1/products')
            ->assertStatus(200)
            ->assertJsonPath('total', 8);

        $this->getJson('/api/v1/products?category=mango')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.slug', 'rajshahi-amrapali-mango');

        $this->getJson('/api/v1/products?region=srimangal')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('products.0.slug', 'srimangal-pineapple');

        $this->getJson('/api/v1/products?max_price=400&sort=price-low-high')
            ->assertStatus(200)
            ->assertJsonPath('products.0.slug', 'sagar-banana-crunch');
    }

    public function test_product_detail_and_not_found(): void
    {
        $this->getJson('/api/v1/products/rajshahi-amrapali-mango')
            ->assertStatus(200)
            ->assertJsonPath('product.slug', 'rajshahi-amrapali-mango')
            ->assertJsonPath('product.packs.250g.price', 480)
            ->assertJsonStructure([
                'product' => ['id', 'title', 'packs', 'galleryItems', 'retentionBars', 'nutritionRows', 'relatedProducts', 'initialReviews'],
            ]);

        $this->getJson('/api/v1/products/non-existent-fruit')
            ->assertStatus(404);
    }

    public function test_faqs_and_featured_reviews(): void
    {
        $this->getJson('/api/v1/faqs')
            ->assertStatus(200)
            ->assertJsonCount(4, 'items')
            ->assertJsonPath('items.0.id', 'shelf-life-monsoon')
            ->assertJsonPath('items.1.id', 'vacuum-microwave-vs-regular');

        $this->getJson('/api/v1/reviews/featured')
            ->assertStatus(200)
            ->assertJsonCount(3, 'reviews');
    }

    public function test_customer_can_submit_review_and_toggle_wishlist(): void
    {
        $this->postJson('/api/v1/products/srimangal-pineapple/reviews', [
            'author_name' => 'Farhan Sadik',
            'location' => 'Dhanmondi, Dhaka',
            'rating' => 5,
            'headline' => 'Crispy and tangy!',
            'body' => 'Amazing pineapple crunch with zero added sugar.',
        ])->assertStatus(201)
            ->assertJsonPath('review.author', 'Farhan Sadik');

        $customer = User::where('email', 'customer@drymunch.com')->first();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/wishlist/toggle', ['product_slug' => 'rajshahi-amrapali-mango'])
            ->assertStatus(200)
            ->assertJsonPath('saved', true);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/wishlist')
            ->assertStatus(200)
            ->assertJsonCount(1, 'items');
    }
}
