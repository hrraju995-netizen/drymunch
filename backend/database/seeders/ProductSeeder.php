<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $defaultBars = [
            [
                'label' => 'Shuddho Harvest Vacuum Microwave Drying (38°C)',
                'percent' => 98,
                'valueText' => '98% Retention',
                'color' => '#0E3414',
                'highlighted' => true,
            ],
            [
                'label' => 'Traditional Freeze Drying (-40°C Lyophilization)',
                'percent' => 92,
                'valueText' => '92% Retention',
                'color' => '#6E736C',
                'highlighted' => false,
            ],
            [
                'label' => 'Standard Commercial Hot-Air Tunnel (70°C+)',
                'percent' => 42,
                'valueText' => '42% Retention (Enzymes Destroyed)',
                'color' => '#D97A7A',
                'highlighted' => false,
            ],
        ];

        $defaultNutritionRows = [
            ['label' => 'Energy / Calories', 'value' => '310 kcal', 'highlight' => 'green'],
            ['label' => 'Dietary Fiber (Supports Digestion)', 'value' => '8.8 g (31% Daily Value)'],
            ['label' => 'Natural Vitamin A (as Beta-Carotene)', 'value' => '690 mcg RAE (77% DV)'],
            ['label' => 'Natural Vitamin C (Bioactive Ascorbic Acid)', 'value' => '54 mg (60% DV)'],
            ['label' => 'Potassium (Electrolyte Balance)', 'value' => '420 mg (9% DV)'],
            ['label' => 'Natural Fruit Fructose & Glucose', 'value' => '54 g'],
            ['label' => 'Added Refined Sugar / Syrups', 'value' => '0.00 g (Strictly Zero)', 'highlight' => 'amber'],
            ['label' => 'Artificial Sulfites & Colorants', 'value' => '0.00 mg (None)', 'highlight' => 'amber'],
        ];

        $defaultGuarantees = [
            ['id' => 'sugar', 'title' => '0% Added Sugar', 'subtitle' => 'Pure fruit sweetness'],
            ['id' => 'preservatives', 'title' => 'Zero Preservatives', 'subtitle' => 'No sulfur dioxide or additives'],
            ['id' => 'shelf', 'title' => '12-Mo Freshness', 'subtitle' => 'Multi-barrier foil pouch'],
        ];

        $defaultDelivery = [
            'dhakaTitle' => 'Inside Dhaka Express:',
            'dhakaFee' => '৳80 (1–2 Days)',
            'dhakaSub' => 'Dispatched directly from Tejgaon Food Labs via eco-van courier.',
            'nationwideTitle' => 'All Bangladesh Districts:',
            'nationwideFee' => '৳120 (3–4 Days)',
            'nationwideSub' => 'Steadfast / SA Paribahan express courier with safe fragile packaging.',
            'codNote' => 'Cash on Delivery (COD) available nationwide with 0% prepayment.',
        ];

        $products = [
            [
                'slug' => 'rajshahi-amrapali-mango',
                'title' => 'Rajshahi Amrapali Mango',
                'origin_tag' => 'RAJSHAHI ORCHARD',
                'sub_origin' => 'Amrapali & Fazli',
                'top_pill' => 'VITAMIN A & CAROTENOIDS',
                'top_badge' => 'Best Seller',
                'location_pill' => 'Amrapali, Rajshahi',
                'region_id' => 'rajshahi',
                'category_type' => 'mango',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-08',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'Rich in Vitamin A, carotenoids, and gut-soothing digestive pectin.',
                'full_description' => 'Luscious golden Amrapali mangoes harvested at peak ripeness in Rajshahi. Bursting with beta-carotene, natural sweetness, and crispy melt-in-mouth crunch.',
                'tags' => ['Carotenoids', '0% Sugar Added'],
                'metrics' => ['Vitamin A 1,780mcg', 'Beta-Carotene 8.4mg', '0% Added Sugar'],
                'focus_ids' => ['immunity'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-1.png',
                'nutrition_meta' => 'Serving Size: 100g (Approx. 4 fresh mangoes)',
                'nutrition_rows' => [
                    ['label' => 'Energy / Calories', 'value' => '320 kcal', 'highlight' => 'green'],
                    ['label' => 'Dietary Fiber (Supports Digestion)', 'value' => '9.4 g (34% Daily Value)'],
                    ['label' => 'Natural Vitamin A (as Beta-Carotene)', 'value' => '780 mcg RAE (87% DV)'],
                    ['label' => 'Natural Vitamin C (Bioactive Ascorbic Acid)', 'value' => '48 mg (53% DV)'],
                    ['label' => 'Potassium (Electrolyte Balance)', 'value' => '450 mg (10% DV)'],
                    ['label' => 'Natural Fruit Fructose & Glucose', 'value' => '58 g'],
                    ['label' => 'Added Refined Sugar / Syrups', 'value' => '0.00 g (Strictly Zero)', 'highlight' => 'amber'],
                    ['label' => 'Artificial Sulfites & Colorants', 'value' => '0.00 mg (None)', 'highlight' => 'amber'],
                ],
                'variants' => [
                    '250g' => ['price' => 480, 'per_gram' => 1.92, 'stock' => 120, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 920, 'per_gram' => 1.84, 'stock' => 80, 'subtitle' => 'Save ৳40'],
                ],
            ],
            [
                'slug' => 'srimangal-pineapple',
                'title' => 'Srimangal Pineapple',
                'origin_tag' => 'SRIMANGAL HILLS',
                'sub_origin' => 'Honey Queen',
                'top_pill' => 'ACTIVE BROMELAIN ENZYME',
                'top_badge' => null,
                'location_pill' => 'Honey Queen, Srimangal',
                'region_id' => 'srimangal',
                'category_type' => 'pineapple',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-11',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'High Bromelain enzyme retention supports protein breakdown and anti-inflammation.',
                'full_description' => 'Deliciously sweet Srimangal Honey Queen pineapple rings dried with high bromelain enzyme retention. Zesty, crisp, and naturally refreshing.',
                'tags' => ['Active Bromelain', 'Tangy Crisp'],
                'metrics' => ['Active Bromelain', 'Vitamin C 98mg', 'Tangy Crisp'],
                'focus_ids' => ['digestion'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-2.png',
                'variants' => [
                    '250g' => ['price' => 450, 'per_gram' => 1.80, 'stock' => 100, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 860, 'per_gram' => 1.72, 'stock' => 65, 'subtitle' => 'Save ৳40'],
                ],
            ],
            [
                'slug' => 'modhupur-jackfruit-crisps',
                'title' => 'Modhupur Jackfruit Crisps',
                'origin_tag' => 'MODHUPUR FOREST',
                'sub_origin' => 'Gala & Khaja',
                'top_pill' => 'HIGH PREBIOTIC FIBER',
                'top_badge' => null,
                'location_pill' => 'Modhupur Hill Tract, Tangail',
                'region_id' => 'modhupur',
                'category_type' => 'chips',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-14',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'Supercharged with insoluble dietary fiber and slow-release low glycemic carbohydrates.',
                'full_description' => 'Bite-sized pieces of wild Modhupur jackfruit with rich aromatic flavor and unique airy crunch. High dietary fiber with zero deep-frying oil.',
                'tags' => ['Dietary Fiber', 'Energy Snack'],
                'metrics' => ['Dietary Fiber 6.4g', 'Potassium 910mg', 'Zero Deep-Fry Oil'],
                'focus_ids' => ['digestion', 'energy'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-3.png',
                'variants' => [
                    '250g' => ['price' => 380, 'per_gram' => 1.52, 'stock' => 95, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 720, 'per_gram' => 1.44, 'stock' => 60, 'subtitle' => 'Save ৳40'],
                ],
            ],
            [
                'slug' => 'panchagarh-strawberry',
                'title' => 'Panchagarh Strawberry',
                'origin_tag' => 'HIMALAYAN BORDER',
                'sub_origin' => 'Panchagarh Organic',
                'top_pill' => 'ANTHOCYANINS',
                'top_badge' => 'Limited Batch',
                'location_pill' => 'Panchagarh, Rangpur',
                'region_id' => 'panchagarh',
                'category_type' => 'fruit',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-04',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'High anthocyanins and polyphenols protect cardiovascular health and combat cellular stress.',
                'full_description' => 'Whole organic strawberries from cool northern Panchagarh farms. Tart-sweet berry flavor with vibrant crimson color and light crisp texture.',
                'tags' => ['Polyphenols', 'Kids Favorite'],
                'metrics' => ['Vitamin C 142mg', 'Antioxidant Rich', 'Kids Favorite'],
                'focus_ids' => ['immunity'],
                'stock_status' => 'Limited Harvest',
                'image_url' => '/images/products/product-4.png',
                'variants' => [
                    '250g' => ['price' => 650, 'per_gram' => 2.60, 'stock' => 25, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 1240, 'per_gram' => 2.48, 'stock' => 15, 'subtitle' => 'Save ৳60'],
                ],
            ],
            [
                'slug' => 'golden-kiwi-chips',
                'title' => 'Golden Kiwi Chips',
                'origin_tag' => 'DINAJPUR GROVES',
                'sub_origin' => 'Sub-Tropical Kiwi',
                'top_pill' => 'VITAMIN E & ACTINIDIN',
                'top_badge' => null,
                'location_pill' => 'Dinajpur Orchard',
                'region_id' => 'dinajpur',
                'category_type' => 'chips',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-09',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'Dense in Vitamin E, natural folate, and actinidin for optimal microbiota balance.',
                'full_description' => 'Crisp golden kiwi slices packed with natural Vitamin E, folate, and digestive actinidin. Balanced tangy-sweet crunch for daily wellness.',
                'tags' => ['Vitamin E & C', 'Gut Health'],
                'metrics' => ['Vitamin C 118mg', 'Gut Friendly', 'Zero Sugar Added'],
                'focus_ids' => ['immunity', 'digestion'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-5.png',
                'variants' => [
                    '250g' => ['price' => 580, 'per_gram' => 2.32, 'stock' => 70, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 1110, 'per_gram' => 2.22, 'stock' => 45, 'subtitle' => 'Save ৳50'],
                ],
            ],
            [
                'slug' => 'sagar-banana-crunch',
                'title' => 'Sagar Banana Crunch',
                'origin_tag' => 'TANGAIL VALLEY',
                'sub_origin' => 'Sagar Kola',
                'top_pill' => 'POTASSIUM & B6 FUEL',
                'top_badge' => null,
                'location_pill' => 'Madhupur Hill, Tangail',
                'region_id' => 'modhupur',
                'category_type' => 'chips',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-15',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'High natural potassium, Vitamin B6, and prebiotic resistant starch for active workout fuel.',
                'full_description' => 'Thinly sliced Sagar banana coins with smooth natural sweetness and clean crunch. Great pre-workout or afternoon energy snack without oil.',
                'tags' => ['Zero Oil', 'Potassium Rich'],
                'metrics' => ['Potassium 820mg', 'Magnesium 68mg', '0% Added Sugar'],
                'focus_ids' => ['energy'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-6.png',
                'variants' => [
                    '250g' => ['price' => 320, 'per_gram' => 1.28, 'stock' => 140, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 610, 'per_gram' => 1.22, 'stock' => 90, 'subtitle' => 'Save ৳30'],
                ],
            ],
            [
                'slug' => 'crisp-kashmiri-apple',
                'title' => 'Crisp Kashmiri Apple',
                'origin_tag' => 'KHAGRACHARI HILLS',
                'sub_origin' => 'Hill Apple',
                'top_pill' => 'SOLUBLE PECTIN & FIBER',
                'top_badge' => null,
                'location_pill' => 'Khagrachari Hills',
                'region_id' => 'dinajpur',
                'category_type' => 'chips',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-12',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'Soluble pectin and quercetin flavonoids support arterial and cardiorespiratory health.',
                'full_description' => 'Crisp orchard apple wedges preserving natural pectin and polyphenols. Light, delicate crunch with authentic sweet-tart apple aroma.',
                'tags' => ['Soluble Pectin', 'Heart Health'],
                'metrics' => ['Soluble Pectin 4.2g', 'Quercetin Rich', '100% Pure Fruit'],
                'focus_ids' => ['digestion', 'energy'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-7.png',
                'variants' => [
                    '250g' => ['price' => 420, 'per_gram' => 1.68, 'stock' => 85, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 800, 'per_gram' => 1.60, 'stock' => 50, 'subtitle' => 'Save ৳40'],
                ],
            ],
            [
                'slug' => 'rangamati-red-papaya',
                'title' => 'Rangamati Red Papaya',
                'origin_tag' => 'CHITTAGONG HILL TRACTS',
                'sub_origin' => 'Red Lady',
                'top_pill' => 'ACTIVE PAPAIN ENZYME',
                'top_badge' => null,
                'location_pill' => 'Kaptai & Hill Tracts, Rangamati',
                'region_id' => 'dinajpur',
                'category_type' => 'chips',
                'batch_code' => 'ORCHARD BATCH #2025-VMD-16',
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => 'Live papain proteolytic enzyme combined with lycopene promotes collagen synthesis and gut ease.',
                'full_description' => 'Sweet sun-ripened Red Lady papaya strips from Rangamati hills. Rich in papain enzyme and beta-carotene with soft-crunch finish.',
                'tags' => ['Active Papain', 'Skin Radiance'],
                'metrics' => ['Papain Enzyme', 'Vitamin A 1,450mcg', 'Skin Radiance'],
                'focus_ids' => ['digestion', 'immunity'],
                'stock_status' => 'In Stock',
                'image_url' => '/images/products/product-8.png',
                'variants' => [
                    '250g' => ['price' => 360, 'per_gram' => 1.44, 'stock' => 95, 'subtitle' => 'Personal Snacking'],
                    '500g' => ['price' => 690, 'per_gram' => 1.38, 'stock' => 60, 'subtitle' => 'Save ৳30'],
                ],
            ],
        ];

        foreach ($products as $index => $item) {
            $gallery = [
                ['id' => 'pouch', 'tabLabel' => 'Pouch', 'caption' => 'Nitrogen-flushed stand-up foil pouch', 'image' => $item['image_url']],
                ['id' => 'texture', 'tabLabel' => 'Texture', 'caption' => 'Porous, crisp honeycomb cellular structure', 'image' => $item['image_url']],
                ['id' => 'serving', 'tabLabel' => 'Serving', 'caption' => 'Ready for snacking, bowls & tiffin', 'image' => $item['image_url']],
                ['id' => 'lab-tech', 'tabLabel' => 'Lab Tech', 'caption' => 'Low-temp vacuum chamber preservation', 'image' => $item['image_url']],
            ];

            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'origin_tag' => $item['origin_tag'],
                    'sub_origin' => $item['sub_origin'],
                    'top_pill' => $item['top_pill'],
                    'top_badge' => $item['top_badge'],
                    'location_pill' => $item['location_pill'],
                    'region_id' => $item['region_id'],
                    'category_type' => $item['category_type'],
                    'batch_code' => $item['batch_code'],
                    'gallery_badge' => $item['gallery_badge'],
                    'short_description' => $item['short_description'],
                    'full_description' => $item['full_description'],
                    'tags' => $item['tags'],
                    'metrics' => $item['metrics'],
                    'focus_ids' => $item['focus_ids'],
                    'stock_status' => $item['stock_status'],
                    'is_sugar_free' => true,
                    'is_featured' => true,
                    'is_active' => true,
                    'popularity_index' => $index,
                    'rating_avg' => 4.90,
                    'review_count' => 3,
                    'image_url' => $item['image_url'],
                    'gallery_items' => $gallery,
                    'retention_bars' => $defaultBars,
                    'nutrition_meta' => $item['nutrition_meta'] ?? 'Serving Size: 100g Pure Dried Fruit',
                    'nutrition_rows' => $item['nutrition_rows'] ?? $defaultNutritionRows,
                    'guarantees' => $defaultGuarantees,
                    'delivery_info' => $defaultDelivery,
                ]
            );

            foreach ($item['variants'] as $weight => $v) {
                $sku = strtoupper(str_replace('-', '', substr($item['slug'], 0, 12))) . '-' . strtoupper($weight);
                ProductVariant::updateOrCreate(
                    ['product_id' => $product->id, 'weight_label' => $weight],
                    [
                        'title' => $weight === '250g' ? '250g Pouch' : '500g Pantry',
                        'subtitle' => $v['subtitle'],
                        'sku' => $sku,
                        'price_bdt' => $v['price'],
                        'per_gram' => $v['per_gram'],
                        'stock_qty' => $v['stock'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
