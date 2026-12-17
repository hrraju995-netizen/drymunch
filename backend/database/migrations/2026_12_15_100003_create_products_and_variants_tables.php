<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 160);
            $table->string('origin_tag', 100);
            $table->string('sub_origin', 100)->nullable();
            $table->string('top_pill', 120)->nullable();
            $table->string('top_badge', 80)->nullable();
            $table->string('location_pill', 140)->nullable();
            $table->string('region_id', 60)->index();
            $table->string('category_type', 60)->default('fruit')->index();
            $table->string('batch_code', 100)->nullable();
            $table->string('gallery_badge', 120)->nullable();
            $table->text('short_description');
            $table->text('full_description');
            $table->json('tags')->nullable();
            $table->json('metrics')->nullable();
            $table->json('focus_ids')->nullable();
            $table->string('stock_status', 40)->default('In Stock');
            $table->boolean('is_sugar_free')->default(true);
            $table->boolean('is_featured')->default(true);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('popularity_index')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(4.90);
            $table->unsignedInteger('review_count')->default(0);
            $table->string('image_url', 255);
            $table->json('gallery_items')->nullable();
            $table->json('retention_bars')->nullable();
            $table->string('nutrition_meta', 160)->nullable();
            $table->json('nutrition_rows')->nullable();
            $table->json('guarantees')->nullable();
            $table->json('delivery_info')->nullable();
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('weight_label', 30);
            $table->string('title', 80);
            $table->string('subtitle', 100)->nullable();
            $table->string('sku', 80)->unique();
            $table->unsignedInteger('price_bdt');
            $table->unsignedInteger('compare_at_price_bdt')->nullable();
            $table->decimal('per_gram', 6, 2);
            $table->unsignedInteger('stock_qty')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'weight_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
    }
};
