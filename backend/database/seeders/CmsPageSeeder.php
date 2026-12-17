<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

class CmsPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'our-story',
                'title' => 'Our Story — From Bengal Orchards to Your Pantry',
                'eyebrow' => 'SINGLE-ORIGIN HERITAGE',
                'hero_subtitle' => 'How Dry Munch partnered with 42+ partner orchards across Rajshahi, Bogura, Barishal, and Rangamati to craft Bangladesh’s purest sub-zero freeze-dried superfoods.',
                'meta_title' => 'Our Story | Dry Munch Bangladesh',
                'meta_description' => 'Discover how Dry Munch sources heirloom Bangladeshi fruits from Rajshahi, Barishal, and Srimangal and preserves 98%+ nutrients using -40°C freeze-drying.',
                'content_html' => '<p>Dry Munch began with a simple question in Dhaka: why were families forced to choose between sugary fried snacks or imported preserved fruit slices when Bangladesh grows some of the richest heirloom fruits on earth?</p><h3>Direct Orchard Partnerships</h3><p>Every harvest lot is picked at peak Brix sweetness from certified partner farms in Rajshahi, Chapainawabganj, Barishal, Srimangal, and Rangamati—ensuring fair farm-gate pricing and complete batch traceability.</p><h3>Zero Compromises, Zero Preservatives</h3><p>Inside our ISO-22000 & BSTI-certified sub-zero facility, moisture drops below 2% via gentle vacuum sublimation, locking in vivid color, natural crunch, and 98%+ bio-available vitamins without a drop of oil, sugar, or sulfur dioxide.</p>',
            ],
            [
                'slug' => 'nutrition-science',
                'title' => 'Nutrition Science — Why 98%+ Vitamins Survive',
                'eyebrow' => 'BCSIR & SGS LAB VALIDATED',
                'hero_subtitle' => 'Sub-zero sublimation preserves delicate Vitamin C, polyphenols, antioxidants, and live fruit enzymes that hot-air and sun drying destroy.',
                'meta_title' => 'Nutrition Science | Dry Munch Bangladesh',
                'meta_description' => 'Learn the nutritional science behind Dry Munch freeze-dried fruits: 98%+ nutrient retention, <2% residual moisture, and zero added sugar.',
                'content_html' => '<h3>Heat vs. Sub-Zero Sublimation</h3><p>Conventional hot-air dehydrators bake fruits at 65°C–85°C for hours, oxidizing Vitamin C and caramelizing natural fruit sugars. Our -40°C vacuum chambers turn ice crystals directly into vapor without passing through a damaging liquid phase.</p><h3>Whole-Food Bio-Availability</h3><p>Because cellular walls remain intact as an airy honeycomb matrix, your palate experiences intense real fruit aroma while your body absorbs natural potassium, dietary fiber, pectin, and antioxidants immediately.</p>',
            ],
            [
                'slug' => 'freeze-dry-tech',
                'title' => 'Sub-Zero Freeze-Dry Technology (-40°C)',
                'eyebrow' => 'PHARMACEUTICAL-GRADE FOOD ENGINEERING',
                'hero_subtitle' => 'Inside our 3-stage flash-freeze, primary sublimation, and nitrogen-flushed foil sealing process.',
                'meta_title' => 'Freeze-Dry Tech (-40°C) | Dry Munch Bangladesh',
                'meta_description' => 'Explore Dry Munch 3-stage -40°C freeze-drying process that achieves 18-month natural shelf stability with zero chemicals.',
                'content_html' => '<h3>Stage 1: Rapid Flash Freezing (-40°C)</h3><p>Freshly washed heirloom slices are flash-frozen rapidly so microscopic ice crystals never rupture delicate fruit cell structures.</p><h3>Stage 2: Vacuum Sublimation</h3><p>Under deep vacuum pressure, frozen water sublimates directly from solid ice to vapor, preserving vibrant natural pigments, aroma, and crunchy texture.</p><h3>Stage 3: Nitrogen-Flushed Foil Packaging</h3><p>Finished batches under 2% moisture are sealed in moisture-barrier matte foil pouches flushed with food-grade nitrogen for crisp freshness.</p>',
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact Dry Munch Concierge',
                'eyebrow' => 'DHAKA HQ & 64-DISTRICT SUPPORT',
                'hero_subtitle' => 'Have questions about corporate gift boxes, wholesale orders, toddler nutrition, or delivery status? Our Dhaka concierge team responds within 2 hours.',
                'meta_title' => 'Contact Us | Dry Munch Bangladesh',
                'meta_description' => 'Reach Dry Munch Ltd. in Gulshan-2, Dhaka via hotline +880 1711-234567 or concierge@drymunch.com.',
                'content_html' => '<h3>Head Office & Tasting Lounge</h3><p>Dry Munch Ltd., House 42, Road 11, Gulshan-2, Dhaka-1212, Bangladesh.</p><h3>Direct Concierge Channels</h3><ul><li><strong>Order Hotline / WhatsApp:</strong> +880 1711-234567 (9:00 AM – 10:00 PM daily)</li><li><strong>Email:</strong> concierge@drymunch.com</li><li><strong>Corporate & Pediatric Nutrition Inquiries:</strong> concierge@drymunch.com</li></ul>',
            ],
            [
                'slug' => 'harvest-standards',
                'title' => 'Single-Origin Harvest & Quality Standards',
                'eyebrow' => 'FARM-TO-FOIL TRACEABILITY',
                'hero_subtitle' => 'Every Dry Munch pouch carries a Heritage Batch code tracing the orchard district, harvest week, and lab moisture test.',
                'meta_title' => 'Harvest Standards | Dry Munch Bangladesh',
                'meta_description' => 'Explore Dry Munch orchard selection, pesticide-residue screening, BSTI & Halal verification standards.',
                'content_html' => '<h3>100% Ripe Tree-Harvested Lots</h3><p>We never purchase bruised market surplus or carbide-ripened fruit. Partner farms harvest only at verified peak maturity.</p><h3>Triple Lab Verification</h3><p>Each batch undergoes multi-stage screening for residual moisture (&lt;2%), heavy metals, pesticide-free compliance, BSTI certification, and 100% Halal verification.</p>',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'eyebrow' => 'DATA PROTECTION & TRUST',
                'hero_subtitle' => 'How Dry Munch Ltd. collects, encrypts, and safeguards your contact and delivery information.',
                'meta_title' => 'Privacy Policy | Dry Munch Bangladesh',
                'meta_description' => 'Read Dry Munch Bangladesh privacy policy regarding customer orders, phone numbers, and secure payments.',
                'content_html' => '<h3>Information We Collect</h3><p>We collect only the name, phone number, delivery address, and order details required to confirm OTP verification, dispatch parcels across Bangladesh via Pathao/Steadfast/RedX, and process authorized digital payments.</p><h3>Zero Third-Party Data Selling</h3><p>Dry Munch never sells or rents customer phone numbers or addresses to outside marketers. Payment tokens are handled exclusively through encrypted SSLCommerz, bKash, and Nagad gateways.</p>',
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms & Conditions',
                'eyebrow' => 'ORDERS, SHIPPING & RETURNS',
                'hero_subtitle' => 'Transparent delivery, cash-on-delivery inspection, and freshness replacement terms across all 64 districts.',
                'meta_title' => 'Terms & Conditions | Dry Munch Bangladesh',
                'meta_description' => 'Read Dry Munch terms for delivery charges, free shipping threshold, cash on delivery, and tamper-seal replacement guarantee.',
                'content_html' => '<h3>Shipping & Delivery</h3><p>Standard Dhaka Metro delivery is ৳80 and outside Dhaka (all 64 districts) is ৳120. Orders meeting or exceeding the active free-delivery threshold ship free automatically.</p><h3>Freshness & Replacement Guarantee</h3><p>If any foil pouch arrives punctured or unsealed during courier transit, capture a quick photo upon delivery and contact +880 1711-234567 within 48 hours for an immediate complimentary replacement.</p>',
            ],
        ];

        foreach ($pages as $page) {
            CmsPage::firstOrCreate(
                ['slug' => $page['slug']],
                array_merge($page, ['is_active' => true])
            );
        }
    }
}
