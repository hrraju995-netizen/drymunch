<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class TaxonomySeeder extends Seeder
{
    public function run(): void
    {
        $fruits = Category::firstOrCreate(
            ['slug' => 'freeze-dried-fruits'],
            [
                'name' => 'Freeze-Dried Fruits',
                'description' => '100% single-origin Bangladeshi heirloom fruits preserved at -40°C.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $mangoes = Category::firstOrCreate(
            ['slug' => 'tropical-mango-cuts'],
            [
                'name' => 'Tropical Mango Cuts',
                'description' => 'Sun-ripened Rajshahi Amrapali & Chapai mango slices.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $berries = Category::firstOrCreate(
            ['slug' => 'superfood-berry-pineapple'],
            [
                'name' => 'Superfood Berry & Pineapple',
                'description' => 'Antioxidant-rich Srimangal pineapple and tropical superfood bites.',
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        $chips = Category::firstOrCreate(
            ['slug' => 'crunchy-fruit-crisps'],
            [
                'name' => 'Crunchy Fruit Crisps',
                'description' => 'Airy sub-zero crispy banana, jackfruit, and apple-style fruit crisps.',
                'sort_order' => 4,
                'is_active' => true,
            ]
        );

        $subRajshahi = Category::firstOrCreate(
            ['slug' => 'rajshahi-orchard-harvest'],
            [
                'parent_id' => $mangoes->id,
                'name' => 'Rajshahi Orchard Harvest',
                'description' => 'Zero-fiber, high-Brix mango cubes & golden strips.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $subSrimangal = Category::firstOrCreate(
            ['slug' => 'srimangal-hill-tracts'],
            [
                'parent_id' => $berries->id,
                'name' => 'Srimangal & Hill Tracts',
                'description' => 'Honey Queen pineapple and Tangail/Rangamati exotic cuts.',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $subCitrus = Category::firstOrCreate(
            ['slug' => 'guava-tropical-slices'],
            [
                'parent_id' => $fruits->id,
                'name' => 'Guava & Tropical Slices',
                'description' => 'Vitamin-C rich Barishal guava and Dinajpur fruit slices.',
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        $subFamilyCrisps = Category::firstOrCreate(
            ['slug' => 'family-crunch-packs'],
            [
                'parent_id' => $chips->id,
                'name' => 'Family Crunch Packs',
                'description' => 'Zero-sugar school tiffin & pre-workout crisp pouches.',
                'sort_order' => 4,
                'is_active' => true,
            ]
        );

        $brandSingle = Brand::firstOrCreate(
            ['slug' => 'dry-munch-single-origin'],
            [
                'name' => 'Dry Munch Single-Origin',
                'origin_region' => 'Rajshahi & Barishal',
                'description' => 'Flagship heritage line sourced directly from partner farms.',
                'is_active' => true,
            ]
        );

        $brandOrchard = Brand::firstOrCreate(
            ['slug' => 'bengal-orchard-collective'],
            [
                'name' => 'Bengal Orchard Collective',
                'origin_region' => 'Modhupur & Bogura',
                'description' => 'Zero-sugar whole-fruit orchard harvest.',
                'is_active' => true,
            ]
        );

        $brandHills = Brand::firstOrCreate(
            ['slug' => 'hill-tracts-heirloom'],
            [
                'name' => 'Hill Tracts Heirloom',
                'origin_region' => 'Srimangal & Rangamati',
                'description' => 'Mineral-rich hill harvest freeze-dried lots.',
                'is_active' => true,
            ]
        );

        Product::whereNull('category_id')->chunkById(50, function ($products) use (
            $fruits,
            $mangoes,
            $berries,
            $chips,
            $subRajshahi,
            $subSrimangal,
            $subCitrus,
            $subFamilyCrisps,
            $brandSingle,
            $brandOrchard,
            $brandHills
        ) {
            foreach ($products as $product) {
                $catId = match ($product->category_type) {
                    'mango' => $mangoes->id,
                    'pineapple' => $berries->id,
                    'chips' => $chips->id,
                    default => $fruits->id,
                };

                $subId = match (true) {
                    $product->category_type === 'mango' => $subRajshahi->id,
                    $product->category_type === 'pineapple' || $product->region_id === 'srimangal' => $subSrimangal->id,
                    $product->category_type === 'chips' || str_contains(strtolower($product->title), 'crisp') => $subFamilyCrisps->id,
                    default => $subCitrus->id,
                };

                $brandId = match ($product->region_id) {
                    'srimangal' => $brandHills->id,
                    'modhupur' => $brandOrchard->id,
                    default => $brandSingle->id,
                };

                $product->update([
                    'category_id' => $catId,
                    'subcategory_id' => $subId,
                    'brand_id' => $brandId,
                ]);
            }
        });
    }
}
