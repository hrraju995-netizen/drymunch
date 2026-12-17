<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $mango = Product::where('slug', 'rajshahi-amrapali-mango')->first();
        $strawberry = Product::where('slug', 'panchagarh-strawberry')->first();
        $jackfruit = Product::where('slug', 'modhupur-jackfruit-crisps')->first();

        $featuredReviews = [
            [
                'product_id' => $strawberry?->id ?? $mango?->id,
                'author_name' => 'Tanzila Nawar',
                'location' => 'Gulshan-1, Dhaka',
                'rating' => 5,
                'headline' => 'Kids favorite healthy snack without white sugar',
                'body' => 'Finally a snack I don\'t feel guilty handing to my 3-year-old daughter. The Panchagarh strawberry crisps melt delightfully in her mouth without any choking hazard or added white sugar. She calls them \'candy cookies\'!',
                'avatar_bg' => '#1F3A24',
                'is_verified_buyer' => true,
                'is_featured' => true,
                'status' => 'approved',
            ],
            [
                'product_id' => $mango?->id,
                'author_name' => 'Dr. Ashfaqul Chowdhury',
                'location' => 'Khulshi, Chattogram',
                'rating' => 5,
                'headline' => '100% natural mango flavor with zero sugar spikes',
                'body' => 'My diabetic father missed Rajshahi mangoes all year round. Regular dried mangoes in supermarkets are soaked in sugar syrup. Dry Munch\'s freeze-dried Amrapali gives him 100% natural mango flavor with zero spikes in fasting glucose!',
                'avatar_bg' => '#F7DC9A',
                'is_verified_buyer' => true,
                'is_featured' => true,
                'status' => 'approved',
            ],
            [
                'product_id' => $jackfruit?->id ?? $mango?->id,
                'author_name' => 'Syed Rafid Hasan',
                'location' => 'Upashahar, Sylhet',
                'rating' => 5,
                'headline' => 'Unbelievable crunch with zero seed oils',
                'body' => 'Ordered the Modhupur Jackfruit and Sagar Banana crunch to Sylhet. Delivered in 48 hours via courier. The crunch is unbelievable—sounds like potato chips but it\'s completely un-fried fruit with zero seed oils!',
                'avatar_bg' => '#E6E8E5',
                'is_verified_buyer' => true,
                'is_featured' => true,
                'status' => 'approved',
            ],
        ];

        $productDefaultReviews = [
            [
                'author_name' => 'Dr. Farhana Yasmin',
                'location' => 'Gulshan-2, Dhaka',
                'rating' => 5,
                'headline' => 'Finally, real orchard aroma without syrupy sugar',
                'body' => 'Every dried fruit in Dhaka supermarket shelves is often dipped in glucose or feels chewy. This has authentic fruit aroma and a crisp, airy crunch that stays fresh in the pouch.',
                'avatar_bg' => '#1E3A23',
                'is_verified_buyer' => true,
                'is_featured' => false,
                'status' => 'approved',
            ],
            [
                'author_name' => 'Tanvir Chowdhury',
                'location' => 'Nasirabad, Chattogram',
                'rating' => 5,
                'headline' => 'Shipped to Chattogram in 48 hours in perfect vacuum seal',
                'body' => 'Ordered the 500g family pack via bKash. Even with coastal humidity during courier transit, the multi-layer foil pouch kept every slice crisp and flavorful.',
                'avatar_bg' => '#F5A623',
                'is_verified_buyer' => true,
                'is_featured' => false,
                'status' => 'approved',
            ],
            [
                'author_name' => 'Samira Khan',
                'location' => 'Sector 4, Uttara',
                'rating' => 5,
                'headline' => 'Best snack for my morning workout & yogurt bowl',
                'body' => 'I crumble pieces into Greek yogurt or overnight oats. Unlike hard sun-dried pieces, these soften gently with pure natural fruit sweetness and zero artificial glaze.',
                'avatar_bg' => '#122911',
                'is_verified_buyer' => true,
                'is_featured' => false,
                'status' => 'approved',
            ],
        ];

        foreach ($featuredReviews as $rev) {
            if (!$rev['product_id']) {
                continue;
            }
            Review::firstOrCreate(
                ['product_id' => $rev['product_id'], 'author_name' => $rev['author_name'], 'headline' => $rev['headline']],
                $rev
            );
        }

        if ($mango) {
            foreach ($productDefaultReviews as $rev) {
                Review::firstOrCreate(
                    ['product_id' => $mango->id, 'author_name' => $rev['author_name'], 'headline' => $rev['headline']],
                    array_merge($rev, ['product_id' => $mango->id])
                );
            }
        }

        Product::query()->each(function (Product $product) {
            $approved = $product->reviews()->where('status', 'approved');
            $count = $approved->count();
            if ($count > 0) {
                $avg = round((float) $approved->avg('rating'), 2);
                $product->update([
                    'rating_avg' => $avg,
                    'review_count' => $count,
                ]);
            }
        });
    }
}
