<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'slug' => 'shelf-life-monsoon',
                'question' => 'What is the shelf life, and how do I store it in Dhaka’s humid monsoon climate?',
                'answer' => 'Unopened vacuum-sealed foil pouches stay crispy at room temperature for up to 12 months with zero refrigeration. Once opened, seal the pouch tightly or transfer any remaining fruit into an airtight container away from direct sunlight and high humidity so the crunch stays intact during Dhaka’s monsoon.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'vacuum-microwave-vs-regular',
                'question' => 'How does Vacuum Microwave Drying differ from market-bought regular dried fruits?',
                'answer' => 'Conventional sun or hot-air drying exposes fruit to prolonged heat and oxygen, which darkens color, denatures enzymes, and often relies on added sugar or sulfur dioxide. Our low-temperature vacuum-microwave process removes moisture gently while preserving natural color, crisp texture, active bio-nutrients, and 0% added sugar.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'halal-and-bsti',
                'question' => 'Are Shuddho Harvest products 100% Halal and BSTI certified?',
                'answer' => 'Yes. Our freeze-dried and dehydrated fruit batches are processed from 100% real fruit with no alcohol, animal derivatives, or artificial additives, adhering to Halal standards along with BSTI food safety and quality compliance.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'delivery-charges-timelines',
                'question' => 'What are the delivery charges and dispatch timelines across Bangladesh?',
                'answer' => 'Inside Dhaka, next-day delivery is available with a flat ৳80 charge. Across all 64 districts nationwide, courier delivery typically takes 48–72 hours (2–3 business days) with a flat ৳120 charge, and Cash on Delivery (COD) is available nationwide.',
                'sort_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(['slug' => $faq['slug']], $faq);
        }
    }
}
