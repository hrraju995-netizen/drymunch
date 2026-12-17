<?php

namespace Database\Seeders;

use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full unrestricted access to every store, API, appearance, and staff control.',
                'permissions' => ['*'],
                'is_system' => true,
            ],
            [
                'slug' => 'store_manager',
                'name' => 'Store Manager',
                'description' => 'Manages catalog, orders, customers, promotions, and analytics reports.',
                'permissions' => [
                    'dashboard.view',
                    'products.manage',
                    'taxonomy.manage',
                    'orders.manage',
                    'customers.manage',
                    'promotions.manage',
                    'marketing.manage',
                ],
                'is_system' => true,
            ],
            [
                'slug' => 'order_manager',
                'name' => 'Order & Logistics Manager',
                'description' => 'Processes orders, prints invoices, dispatches couriers, and views customer profiles.',
                'permissions' => [
                    'dashboard.view',
                    'orders.manage',
                    'customers.manage',
                ],
                'is_system' => true,
            ],
            [
                'slug' => 'content_editor',
                'name' => 'Catalog & Content Editor',
                'description' => 'Builds products, categories, brands, menus, logos, theme, and CMS pages.',
                'permissions' => [
                    'dashboard.view',
                    'products.manage',
                    'taxonomy.manage',
                    'appearance.manage',
                    'pages.manage',
                    'promotions.manage',
                ],
                'is_system' => true,
            ],
            [
                'slug' => 'marketing_manager',
                'name' => 'Marketing & SEO Manager',
                'description' => 'Configures Meta/GTM pixels, SEO metadata, vouchers, reviews, and sales reports.',
                'permissions' => [
                    'dashboard.view',
                    'promotions.manage',
                    'marketing.manage',
                ],
                'is_system' => true,
            ],
        ];

        $superAdminRole = null;
        foreach ($roles as $role) {
            $saved = AdminRole::updateOrCreate(
                ['slug' => $role['slug']],
                [
                    'name' => $role['name'],
                    'description' => $role['description'],
                    'permissions' => $role['permissions'],
                    'is_system' => $role['is_system'],
                ]
            );
            if ($role['slug'] === 'super_admin') {
                $superAdminRole = $saved;
            }
        }

        if ($superAdminRole) {
            User::where('email', 'admin@drymunch.com')
                ->where('role', 'admin')
                ->whereNull('admin_role_id')
                ->update(['admin_role_id' => $superAdminRole->id]);
        }
    }
}
