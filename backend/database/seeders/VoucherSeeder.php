<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code' => 'SHUDDHO10',
                'description' => '10% welcome harvest discount on your order',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_bdt' => 0,
                'max_discount_bdt' => 500,
                'usage_limit' => null,
                'is_active' => true,
            ],
            [
                'code' => 'DRYMUNCH10',
                'description' => '10% partner privilege voucher',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order_bdt' => 0,
                'max_discount_bdt' => 500,
                'usage_limit' => null,
                'is_active' => true,
            ],
            [
                'code' => 'WELCOME100',
                'description' => 'Flat ৳100 off on orders of ৳800 or more',
                'discount_type' => 'fixed',
                'discount_value' => 100,
                'min_order_bdt' => 800,
                'max_discount_bdt' => 100,
                'usage_limit' => null,
                'is_active' => true,
            ],
        ];

        foreach ($vouchers as $v) {
            Voucher::updateOrCreate(['code' => $v['code']], $v);
        }
    }
}
