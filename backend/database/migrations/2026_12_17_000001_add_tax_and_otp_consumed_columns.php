<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'tax_bdt')) {
                $table->unsignedInteger('tax_bdt')->default(0)->after('shipping_fee_bdt');
            }
            if (!Schema::hasColumn('orders', 'vat_percent')) {
                $table->decimal('vat_percent', 5, 2)->default(0)->after('tax_bdt');
            }
        });

        Schema::table('otp_verifications', function (Blueprint $table) {
            if (!Schema::hasColumn('otp_verifications', 'consumed_at')) {
                $table->timestamp('consumed_at')->nullable()->after('verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['tax_bdt', 'vat_percent'],
                fn (string $c) => Schema::hasColumn('orders', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('otp_verifications', function (Blueprint $table) {
            if (Schema::hasColumn('otp_verifications', 'consumed_at')) {
                $table->dropColumn('consumed_at');
            }
        });
    }
};
