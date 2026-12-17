<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRoleId = AdminRole::where('slug', 'super_admin')->value('id');

        User::updateOrCreate(
            ['email' => 'admin@drymunch.com'],
            [
                'name' => 'Dry Munch Admin',
                'phone' => '+8801711000001',
                'password' => Hash::make('Admin@123456'),
                'role' => 'admin',
                'admin_role_id' => $superAdminRoleId,
                'is_active' => true,
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@drymunch.com'],
            [
                'name' => 'Tanvir Ahmed',
                'phone' => '+8801712345678',
                'password' => Hash::make('Customer@123456'),
                'role' => 'customer',
                'is_active' => true,
            ]
        );

        Address::updateOrCreate(
            ['user_id' => $customer->id, 'is_default' => true],
            [
                'label' => 'Home',
                'street' => 'Apt 4B, House 13, Road 7, Block C, Banani, Dhaka',
                'district' => 'Dhaka (ঢাকা)',
                'thana' => 'Banani PS',
                'post_office' => 'Banani TSO',
                'post_code' => '1213',
            ]
        );
    }
}
