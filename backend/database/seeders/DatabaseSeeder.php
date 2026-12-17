<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminRoleSeeder::class,
            UserSeeder::class,
            ProductSeeder::class,
            TaxonomySeeder::class,
            VoucherSeeder::class,
            ReviewSeeder::class,
            FaqSeeder::class,
            SiteSettingSeeder::class,
            CmsPageSeeder::class,
        ]);
    }
}
