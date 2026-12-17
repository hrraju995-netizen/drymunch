<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_ref', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_first_name', 80);
            $table->string('customer_last_name', 80);
            $table->string('customer_phone', 25)->index();
            $table->string('customer_email', 160)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->text('shipping_street');
            $table->string('shipping_district', 100);
            $table->string('shipping_thana', 100);
            $table->string('shipping_post_office', 100)->nullable();
            $table->string('shipping_post_code', 20);
            $table->string('delivery_zone', 20)->default('dhaka');
            $table->unsignedInteger('subtotal_bdt');
            $table->unsignedInteger('discount_bdt')->default(0);
            $table->string('voucher_code', 50)->nullable();
            $table->unsignedInteger('shipping_fee_bdt');
            $table->unsignedInteger('total_payable_bdt');
            $table->string('payment_method', 30)->default('cod');
            $table->string('payment_status', 30)->default('unpaid')->index();
            $table->string('order_status', 30)->default('pending')->index();
            $table->string('courier_provider', 60)->nullable();
            $table->string('tracking_code', 100)->nullable();
            $table->text('rider_note')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();

            $table->index(['created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_slug', 120);
            $table->string('title_snapshot', 160);
            $table->string('weight_snapshot', 30);
            $table->string('image_snapshot', 255)->nullable();
            $table->unsignedInteger('unit_price_bdt');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('line_total_bdt');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 30);
            $table->string('gateway_payment_id', 120)->nullable()->index();
            $table->string('trx_id', 120)->nullable()->index();
            $table->unsignedInteger('amount_bdt');
            $table->string('status', 30)->default('initiated');
            $table->json('raw_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
