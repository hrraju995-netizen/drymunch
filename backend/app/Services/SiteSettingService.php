<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class SiteSettingService
{
    public const CACHE_KEY = 'drymunch.site_settings.map';

    /**
     * Canonical defaults matching the exact existing Dry Munch storefront design & copy.
     */
    public static function defaults(): array
    {
        return [
            'theme.colors' => [
                'group' => 'theme',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'page_bg' => '#FAF9F5',
                    'primary_dark' => '#122911',
                    'primary_green' => '#1E3F20',
                    'accent_amber' => '#8B5E2B',
                    'accent_gold' => '#E5A93D',
                    'surface_cream' => '#F1E8D7',
                    'surface_white' => '#FFFFFF',
                    'text_body' => '#435343',
                    'text_muted' => '#6E7A6E',
                    'border_subtle' => '#E6E2D8',
                ],
            ],
            'theme.typography' => [
                'group' => 'theme',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'heading_font' => 'Playfair Display',
                    'body_font' => 'Plus Jakarta Sans',
                    'font_scale' => 1.0,
                ],
            ],
            'theme.section_colors' => [
                'group' => 'theme',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'topbar_bg' => '#1E3F20',
                    'topbar_text' => '#FFFFFF',
                    'navbar_bg' => '#FAF9F5',
                    'navbar_text' => '#122911',
                    'banner_bg' => '#FAF9F5',
                    'banner_text' => '#122911',
                    'freeze_bg' => '#FFFFFF',
                    'freeze_text' => '#122911',
                    'signature_bg' => '#FAF9F5',
                    'signature_text' => '#122911',
                    'micronutrient_bg' => '#FAF9F5',
                    'micronutrient_text' => '#122911',
                    'reviews_bg' => '#FAF9F5',
                    'reviews_text' => '#122911',
                    'cod_bg' => '#09260D',
                    'cod_text' => '#FFFFFF',
                    'footer_bg' => '#FAF9F5',
                    'footer_text' => '#4E544C',
                ],
            ],
            'header.topbar' => [
                'group' => 'header',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'enabled' => true,
                    'promo_text' => '100% Sub-Zero Freeze-Dried • 98%+ Nutrition • Dhaka ৳80 & BD ৳120',
                    'hotline_label' => 'Order Hotline:',
                    'hotline_phone' => '+880 1711-234567',
                ],
            ],
            'header.navbar' => [
                'group' => 'header',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'brand_name' => 'Dry Munch',
                    'brand_subtitle' => 'PURE BENGAL HARVEST',
                    'logo_url' => '',
                    'favicon_url' => '',
                    'guarantee_badge' => '100% Preservative Free Guarantee',
                    'search_placeholder' => 'Search freeze-dried mango, guava, banana, superfoods...',
                    'help_orders_label' => 'Help & Orders',
                    'help_orders_hours' => '9 AM - 10 PM',
                    'cart_label' => 'Cart',
                    'nav_items' => [
                        ['label' => 'Home', 'href' => '/'],
                        ['label' => 'Shop Superfoods', 'href' => '/category'],
                        ['label' => 'Nutrition Science', 'href' => '/nutrition-science'],
                        ['label' => 'Freeze-Dry Tech', 'href' => '/freeze-dry-tech'],
                        ['label' => 'Our Story', 'href' => '/our-story'],
                        ['label' => 'Contact Us', 'href' => '/contact'],
                    ],
                    'bottom_nav' => [
                        ['id' => 'home', 'label' => 'Home', 'href' => '/'],
                        ['id' => 'products', 'label' => 'Products', 'href' => '/category'],
                        ['id' => 'nutrition', 'label' => 'Nutrition', 'href' => '/nutrition-science'],
                        ['id' => 'cart', 'label' => 'Cart', 'href' => '/cart'],
                        ['id' => 'orders', 'label' => 'Orders', 'href' => '/help-orders'],
                    ],
                ],
            ],
            'footer.config' => [
                'group' => 'footer',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'brand_description' => "Bangladesh's premier single-origin sub-zero freeze-dried superfood brand. Retaining 98%+ vitamins and authentic Bengal flavor without preservatives.",
                    'badges' => ['BSTI Certified', '100% Halal Verified'],
                    'col2_heading' => '8 Signature Fruits',
                    'quick_links' => [
                        ['label' => 'Rajshahi Mango (Amrapali)', 'href' => '/category/product/rajshahi-amrapali-mango'],
                        ['label' => 'Srimangal Pineapple (Honey Queen)', 'href' => '/category/product/srimangal-pineapple'],
                        ['label' => 'Modhupur Jackfruit', 'href' => '/category/product/modhupur-jackfruit'],
                        ['label' => 'Sagar Banana Crunch (Bogura)', 'href' => '/category/product/sagar-banana-crunch'],
                        ['label' => 'Panchagarh Strawberry', 'href' => '/category/product/panchagarh-strawberry'],
                        ['label' => 'Dinajpur Kiwi (Organic)', 'href' => '/category/product/dinajpur-kiwi'],
                        ['label' => 'Bandarban Apple Slices', 'href' => '/category/product/bandarban-apple-slices'],
                        ['label' => 'Rangamati Sweet Papaya', 'href' => '/category/product/rangamati-papaya'],
                    ],
                    'dispatch_heading' => 'Dispatch & Delivery',
                    'dispatch_note' => 'Vacuum sealed foil pouches ensure 12-month ambient shelf life without refrigeration.',
                    'office_heading' => 'Corporate Office',
                    'payment_heading' => 'Accepted Payment Methods in Bangladesh:',
                    'office_name' => 'Dry Munch Ltd.',
                    'address_line_1' => 'House 42, Road 11, Gulshan-2',
                    'address_line_2' => 'Dhaka-1212, Bangladesh',
                    'email' => 'concierge@drymunch.com',
                    'phone' => '+880 1711-234567',
                    'dispatch_dhaka_title' => 'Dhaka Metro Courier (৳80)',
                    'dispatch_dhaka_text' => 'Express dispatch within 24 hours across Dhaka North & South.',
                    'dispatch_outside_title' => 'Nationwide 64 Districts (৳120)',
                    'dispatch_outside_text' => 'Insured air-tight courier via Pathao, Steadfast, and RedX (2–3 days).',
                    'payment_methods' => ['Cash on Delivery', 'bKash', 'Nagad', 'SSLCommerz'],
                    'copyright' => '© ' . date('Y') . ' Dry Munch Bangladesh. All rights reserved.',
                    'legal_links' => [
                        ['label' => 'Privacy Policy', 'href' => '/privacy-policy'],
                        ['label' => 'Terms & Conditions', 'href' => '/terms'],
                        ['label' => 'Harvest Standards', 'href' => '/harvest-standards'],
                    ],
                ],
            ],
            'sections.home' => [
                'group' => 'sections',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'banner' => [
                        'enabled' => true,
                        'badge' => 'Revolutionizing Healthy Snacking in Bangladesh',
                        'heading' => 'Nature’s Purest Crunch, Freeze-Dried to Perfection.',
                        'description' => 'Advanced Sub-Zero Freeze Drying locks in 98%+ bioactive vitamins, crisp airy cellular texture, and authentic natural aroma with zero added cane sugar. Featuring handpicked local mangoes, jackfruits, strawberries, and pineapples direct from certified regional groves.',
                        'primary_cta_label' => 'Explore Freeze-Dried Fruits (250g / 500g)',
                        'primary_cta_href' => '/category',
                        'secondary_cta_label' => 'How Freeze Drying Works',
                        'secondary_cta_href' => '/freeze-dry-tech',
                        'hero_image_url' => '',
                        'image_pill' => '0% Added Sugar • Raw Pulp',
                        'batch_badge' => 'Heritage Batch #084',
                        'batch_title' => 'Sun-Kissed Bengal Superfoods',
                        'stat1_value' => '+340%',
                        'stat1_label' => 'Bioactive Vitamin C vs Air Drying',
                        'stat2_title' => 'Zero Chemical Sulfites',
                        'stat2_subtitle' => '100% toddler & senior safe daily crunch',
                        'trust_badges' => [
                            ['title' => '100% Pure', 'subtitle' => '0% Added Sugar'],
                            ['title' => 'BSTI Certified', 'subtitle' => 'Standard BDS 1157'],
                            ['title' => 'Lab Tested', 'subtitle' => '98% Retention'],
                            ['title' => '৳80 Dhaka', 'subtitle' => 'Next-Day Swift'],
                        ],
                    ],
                    'freeze_drying' => [
                        'enabled' => true,
                        'eyebrow' => 'STATE-OF-THE-ART FOOD ENGINEERING',
                        'heading' => 'Why Advanced Freeze Drying Beats Conventional Hot-Air & Sun Drying',
                        'description' => 'Conventional drying relies on intense thermal heat that oxidizes fruit sugars, browns pigments, and leaches up to 80% of delicate vitamins. Dry Munch utilizes sub-zero deep freezing down to -40°C followed by high-vacuum sublimation—vaporizing ice directly into vapor without liquid melting to preserve cellular integrity, natural color, and crispness.',
                        'validation_pill' => 'Validated by Institute of Food Science & Tech, Dhaka',
                        'cards' => [
                            [
                                'id' => 'sun-hot-air',
                                'tag' => 'CONVENTIONAL',
                                'badge' => '',
                                'topIcon' => 'cross-circle',
                                'title' => 'Sun & Hot-Air Drying',
                                'subtitle' => 'Fruit exposed to 75°C heat for 24–48 hours outdoors or in blast kilns.',
                                'points_text' => "Browned caramel color due to sugar oxidation\nDense, leathery, and sticky texture stuck in teeth\nUp to 75% loss of natural Vitamin C and flavonoids\nOften requires sulfur dioxide preservatives",
                                'integrityPercent' => 25,
                                'integrityLabel' => 'Only ~25% Preserved',
                            ],
                            [
                                'id' => 'oven-dehydrating',
                                'tag' => 'THERMAL DEHYDRATION',
                                'badge' => '',
                                'topIcon' => 'minus-circle',
                                'title' => 'Standard Oven Dehydrating',
                                'subtitle' => 'Warm air circulation dehydrating at 55°C–65°C over prolonged cycles.',
                                'points_text' => "Moderate preservation of bulk fiber (~65%)\nChewy, rubbery bite lacking airy crunch\nHeat denatures active live digestive enzymes\nResidual moisture often leads to rapid spoilage",
                                'integrityPercent' => 65,
                                'integrityLabel' => '~65% Preserved (Tough Chew)',
                            ],
                            [
                                'id' => 'freeze-drying',
                                'tag' => 'THE DRY MUNCH STANDARD',
                                'badge' => 'Gold Standard',
                                'topIcon' => '',
                                'title' => 'Sub-Zero Freeze Drying',
                                'subtitle' => 'Deep cryogenic freezing at -40°C followed by sub-atmospheric ice sublimation.',
                                'points_text' => "Intact Cellular Structure: Zero shrinkage creates an ultra-crispy, melt-in-mouth airy crunch\n98%+ Bioactive Nutrition: Retains fragile vitamin C, live enzymes, and potent flavonoids\n100% Vivid Natural Color: Retains authentic garden-fresh pigments without caramelization\nAroma Lock Technology: Preserves fresh orchard scent, natural fruit sugars, and terpenes",
                                'integrityPercent' => 98,
                                'integrityLabel' => '98%+ Clinically Intact',
                            ],
                        ],
                    ],
                    'signature_fruits' => [
                        'enabled' => true,
                        'eyebrow' => 'SINGLE-ORIGIN BANGLADESHI HARVESTS',
                        'heading' => 'The 8 Signature Dried Fruits',
                        'subtitle' => 'Hand-picked from certified smallholder orchards in Rajshahi, Srimangal, Modhupur, and Panchagarh. Freeze-dried within 6 hours of harvest to lock in peak ripeness, vibrant flavor, and crunch.',
                        'desktop_columns' => 4,
                        'mobile_columns' => 2,
                        'max_items' => 8,
                        'quick_add_label' => 'Quick Add',
                    ],
                    'micronutrient' => [
                        'enabled' => true,
                        'eyebrow' => 'LABORATORY VERIFIED BIO-CONCENTRATION',
                        'heading' => 'Micro-Nutrient Density: Raw Fruit vs Dry Munch',
                        'description' => 'Because Sub-Zero Freeze Drying sublimes ice crystals into vapor under vacuum without heat degradation, 100g of Dry Munch contains the concentrated vitamin equivalent of up to 1,000g of fresh raw fruit.',
                        'callout_title' => '< 3.5% Residual Moisture',
                        'callout' => 'Puffy crunch stays crispy at room temp for 12 months in our multilayer foil pack.',
                        'col_nutrient' => 'NUTRIENT PER 100G',
                        'col_raw' => 'RAW MANGO (FRESH)',
                        'col_sun' => 'SUN-DRIED MANGO',
                        'col_freeze' => 'DRY MUNCH (FREEZE-DRIED)',
                        'rows' => [
                            ['nutrient' => 'Vitamin C', 'rawValue' => '36.4 mg', 'sunDriedValue' => '8.2 mg (-78%)', 'sunDriedTone' => 'muted', 'freezeDriedValue' => '145.6 mg (Retained)'],
                            ['nutrient' => 'Beta-Carotene (Vit A)', 'rawValue' => '445 mcg', 'sunDriedValue' => '120 mcg (-73%)', 'sunDriedTone' => 'muted', 'freezeDriedValue' => '1,780 mcg (4× Density)'],
                            ['nutrient' => 'Dietary Fiber', 'rawValue' => '1.6 g', 'sunDriedValue' => '5.8 g', 'sunDriedTone' => 'normal', 'freezeDriedValue' => '6.4 g (Intact)'],
                            ['nutrient' => 'Active Bio-Enzymes', 'rawValue' => '100% (Raw)', 'sunDriedValue' => '0% (Heat Denatured)', 'sunDriedTone' => 'danger', 'freezeDriedValue' => '94% Active Enzyme Level'],
                            ['nutrient' => 'Chemical Sulfites', 'rawValue' => '0 ppm', 'sunDriedValue' => '500–1500 ppm (SO2)', 'sunDriedTone' => 'danger', 'freezeDriedValue' => '0 ppm (100% Pure)'],
                        ],
                    ],
                    'reviews' => [
                        'enabled' => true,
                        'eyebrow' => 'LOVED ACROSS BANGLADESH',
                        'heading' => 'Trusted by Parents, Doctors & Athletes',
                        'subtitle' => 'Hear how our zero-sugar, vacuum-microwave crunch is replacing junk fried chips in homes across Dhaka, Chittagong, and Sylhet.',
                        'max_items' => 6,
                    ],
                    'cod' => [
                        'enabled' => true,
                        'pill' => 'FAST RELIABLE LOGISTICS',
                        'heading' => 'Cash on Delivery Across All 64 Districts',
                        'description' => 'Pay at your doorstep or enjoy 1-click seamless checkout with bKash, Nagad, or Cards. We vacuum seal each pouch directly at the production line so it arrives factory-fresh in any corner of Bangladesh.',
                        'assistance_label' => 'NEED ASSISTANCE ORDERING?',
                        'hours_label' => 'Daily 9:00 AM - 10:00 PM',
                        'cta_label' => 'Order Your Fresh Batch Now',
                        'cta_href' => '/category',
                    ],
                ],
            ],
            'pages.shop' => [
                'group' => 'pages',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'desktop_columns' => 3,
                    'mobile_columns' => 2,
                    'products_per_page' => 6,
                    'pagination_mode' => 'load_more',
                    'default_in_stock_only' => false,
                    'default_no_sugar_only' => false,
                    'default_weight' => '250g',
                    'eyebrow' => 'ALL SIGNATURE PURE DRIED FRUITS',
                    'description' => 'Sub-zero freeze-dried and vacuum-microwave processed with 0% preservatives, zero chemical sulfur dioxide, and 0% added sugar. Retaining 98%+ of orchard-fresh cellular nutrition.',
                    'mobile_title' => 'Dry Fruits & Superfoods',
                    'mobile_subtitle' => '100% Vacuum-Dried & Pure',
                    'batch_label' => 'BATCH',
                    'badges' => [
                        ['title' => 'BSTI Certified', 'subtitle' => 'Standard BDS 1157', 'tone' => 'amber'],
                        ['title' => '100% Lab Verified', 'subtitle' => 'Zero Added Sugar', 'tone' => 'green'],
                    ],
                    'quick_pills_enabled' => true,
                    'all_pill_label' => 'All Dried Fruits',
                    'mango_pill_label' => 'Dried Mangoes',
                    'pineapple_pill_label' => 'Pineapples',
                    'chips_pill_label' => 'Fruit Chips',
                    'showing_label' => 'Showing',
                    'items_label' => 'Harvest Items',
                    'search_placeholder' => 'Search fruits...',
                    'in_stock_label' => 'In Stock',
                    'no_sugar_label' => '0% Sugar',
                    'sort_label' => 'Sort:',
                    'all_categories_label' => 'All Categories',
                    'all_brands_label' => 'All Brands',
                    'load_more_label' => 'Load More Harvest Items',
                    'empty_heading' => 'No fruits match your selected filter',
                    'empty_description' => 'Try increasing the price range or resetting filters to view all signature harvests.',
                    'reset_filters_label' => 'Reset All Filters',
                    'select_portion_label' => 'Select Portion:',
                    'total_price_label' => 'Total Price:',
                    'add_button_label' => 'Add',
                    'out_of_stock_label' => 'Out of Stock',
                    'sidebar' => [
                        'enabled' => true,
                        'title' => 'Refine Harvest',
                        'reset_label' => 'Reset All',
                        'mobile_drawer_title' => 'Filter & Refine',
                        'package_enabled' => true,
                        'package_title' => 'Package Size',
                        'package_sizes' => [
                            ['id' => '250g', 'label' => '250g Essential Pouch', 'badge' => '250g'],
                            ['id' => '500g', 'label' => '500g Family Pantry', 'badge' => '500g'],
                        ],
                        'focus_enabled' => true,
                        'focus_title' => 'Health & Bioactive Focus',
                        'health_focus' => [
                            ['id' => 'immunity', 'label' => 'Immunity & Vitamin C', 'sub' => 'Antioxidant & Cellular Defense'],
                            ['id' => 'digestion', 'label' => 'Digestion & Active Enzymes', 'sub' => 'Natural Fiber & Gut Health'],
                            ['id' => 'energy', 'label' => 'Natural Potassium & Sustained Energy', 'sub' => 'Pre-Workout & Clean Fuel'],
                        ],
                        'price_enabled' => true,
                        'price_title' => 'Price Range',
                        'price_min' => 300,
                        'price_step' => 20,
                        'regions_enabled' => true,
                        'regions_title' => 'Orchard Harvest Region',
                        'regions' => [
                            ['id' => 'rajshahi', 'label' => 'Rajshahi Mango Orchards', 'sub' => 'Amrapali & Fazli'],
                            ['id' => 'srimangal', 'label' => 'Srimangal Sylhet', 'sub' => 'Honey Queen'],
                            ['id' => 'modhupur', 'label' => 'Modhupur Forest Tract', 'sub' => 'Gala & Khaja'],
                            ['id' => 'panchagarh', 'label' => 'Panchagarh Eco-Valley', 'sub' => 'High-Altitude Berry'],
                            ['id' => 'dinajpur', 'label' => 'Dinajpur & Khagrachari', 'sub' => 'Hill & Orchard'],
                        ],
                        'lab_enabled' => true,
                        'lab_title' => 'Lab-Tested Purity',
                        'lab_description' => 'Every batch undergoes rigorous moisture (< 3.5%), microbial, and nutrient retention testing before vacuum sealing.',
                    ],
                    'mid_banner' => [
                        'enabled' => true,
                        'after_rows' => 1,
                        'pill' => 'THE DRY MUNCH ADVANTAGE',
                        'heading' => 'Why One 250g Pouch Equals 2.5kg of Fresh Orchard Harvest',
                        'description' => 'Conventional sun or hot-air drying destroys delicate enzymes and oxidizes vitamins. Our sub-zero freeze-drying and vacuum-microwave process removes water vapor gently at low temperatures inside a high-vacuum chamber—keeping fruit porous, crisp, and nutrient-dense.',
                        'highlights' => ['100% Real Fruit', 'Zero Added Sugar', '100% Pure Crunch'],
                        'conc_label' => 'MASS CONCENTRATION',
                        'raw_weight' => '2.5 kg',
                        'raw_caption' => 'Fresh Raw Fruit',
                        'dried_weight' => '250 g',
                        'dried_caption' => 'Freeze-Dried Pouch',
                        'footer_note' => '10x Nutrient & Flavor Density',
                    ],
                    'pledge' => [
                        'enabled' => true,
                        'title' => 'The Dry Munch Harvest Pledge',
                        'subtitle' => 'Direct farm sourcing from Chapainawabganj, Rajshahi & Bandarban',
                        'items' => [
                            ['title' => 'Next-Day Dhaka', 'sub' => 'Flat ৳80 Express'],
                            ['title' => 'COD & bKash', 'sub' => 'Zero extra fees'],
                            ['title' => '0% Added Sugar', 'sub' => 'No artificial sulphur'],
                            ['title' => 'BSTI Certified', 'sub' => 'Export Grade Batch'],
                        ],
                    ],
                    'faq' => [
                        'enabled' => true,
                        'eyebrow' => 'TRUST & TRANSPARENCY',
                        'heading_1' => 'Frequently Asked Questions for Bangladeshi',
                        'heading_2' => 'Households',
                        'subtitle' => 'Everything you need to know about our microwave vacuum process, zero preservatives, and climate preservation in Bangladesh.',
                    ],
                ],
            ],
            'pages.product_detail' => [
                'group' => 'pages',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'vat_note' => 'VAT & Taxes Included',
                    'pack_note' => 'Air-tight Nitrogen Flushed',
                    'gallery_badge_default' => 'Vacuum Microwave Crisp Tech',
                    'verified_reviews_suffix' => 'Verified Bangladeshi Reviews',
                    'add_to_cart_label' => 'Add to Harvest Cart',
                    'buy_now_label' => 'Instant Order (COD / bKash)',
                    'mobile_instant_eyebrow' => 'INSTANT ORDER',
                    'mobile_instant_sub' => 'bKash / COD',
                    'guarantees' => [
                        ['title' => '0% Added Sugar', 'subtitle' => 'Natural Fructose', 'desktopSubtitle' => 'Pure fruit sweetness'],
                        ['title' => 'Zero Preservatives', 'subtitle' => 'No Sulphur Dioxide', 'desktopSubtitle' => 'No sulfur dioxide or additives'],
                        ['title' => '12-Mo Fresh', 'subtitle' => 'Nitrogen Flushed', 'desktopSubtitle' => 'Multi-barrier foil pouch'],
                    ],
                    'nutrition_enabled' => true,
                    'nutrition_eyebrow' => 'LABORATORY NUTRITIONAL PROFILE',
                    'nutrition_heading' => 'Pure Orchard Bioactive Retention',
                    'nutrition_lead' => 'Unlike industrial sun drying which oxidizes nutrients or commercial heat dehydrators that scorch enzymes, Vacuum Microwave Drying (VMD) boils water out at human body temperatures inside a negative atmosphere chamber.',
                    'retention_title' => 'Bioactive Vitamin & Enzyme Retention',
                    'retention_sub' => 'Independent laboratory chromatography test measuring preservation of heat-sensitive bio-nutrients after drying.',
                    'retention_lab_note' => 'Tested in compliance with BSTI ISO-17025 Certified Agricultural Bio-assay, Dhaka.',
                    'nutrition_facts_title' => 'Nutrition Facts',
                    'nutrition_badge' => '100% Pure Fruit',
                    'nutrition_meta_default' => 'Serving Size: 100g Pure Dried Fruit',
                    'related_enabled' => true,
                    'related_eyebrow' => 'HERITAGE HARVEST OF BANGLADESH',
                    'related_heading' => 'Discover More From Our Orchard',
                    'related_sub' => 'Every pack dried using identical low-temperature Vacuum Microwave technology without sugar or chemical glazes.',
                    'reviews_enabled' => true,
                    'reviews_eyebrow' => 'REAL BANGLADESHI HOUSEHOLDS',
                    'reviews_heading' => 'Customer Experiences & Taste Tests',
                    'write_review_label' => 'Write a Review',
                ],
            ],
            'pages.cart' => [
                'group' => 'pages',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'title' => 'Your Healthy Harvest Cart',
                    'top_badge_text' => 'Vacuum Microwave Preserved • 98% Bioactive Vitamins',
                    'empty_title' => 'Your harvest cart is currently empty',
                    'empty_subtitle' => 'Explore our single-origin freeze-dried fruits and add your favorite packs to begin your order.',
                    'empty_cta_label' => 'Browse Fruits',
                    'booster_enabled' => true,
                    'booster_product_slug' => 'srimangal-pineapple',
                    'booster_product_title' => 'Srimangal Honey Queen Dried Pineapple',
                    'booster_product_weight' => '250g',
                    'booster_product_price' => 450,
                    'booster_pill' => 'FREE DELIVERY BOOSTER',
                    'booster_unlocked_pill' => 'FREE DELIVERY UNLOCKED ✓',
                    'voucher_title' => 'Artisanal Privilege Voucher',
                    'voucher_subtitle' => 'Apply welcome discount or partner code',
                    'voucher_placeholder' => 'E.G. DRYMUNCH10',
                    'voucher_apply_label' => 'Apply',
                    'voucher_helper_note' => 'Eligible for automatic festive harvest perks upon checkout',
                    'journey_enabled' => true,
                    'journey_title' => 'Traceable Harvest Journey',
                    'journey_badge' => '100% Direct From Growers',
                    'journey_cards' => [
                        ['icon' => '🚚', 'title' => 'Chapai & Rajshahi', 'description' => 'Hand-plucked Fazli & Amrapali mangoes from certified non-toxic orchards along the Padma basin.', 'mobileSubtitle' => 'Rajshahi & North Bengal'],
                        ['icon' => '🌿', 'title' => 'Vacuum Microwave Dry', 'description' => 'Processed at 38°C under deep negative pressure. Retains crunchy fiber, aroma, and essential natural color.', 'mobileSubtitle' => '40°C Low Thermal Lock'],
                        ['icon' => '↺', 'title' => 'Triple Foil Nitrogen Flush', 'description' => 'Packaged in medical-grade barrier pouches with resealable Japanese zippers for zero moisture intrusion.', 'mobileSubtitle' => 'Triple Foil & Nitrogen Flush'],
                    ],
                    'summary_title' => 'Order Summary',
                    'subtotal_label' => 'Harvest Subtotal',
                    'air_seal_label' => 'Vacuum Nitrogen Air-Seal',
                    'air_seal_badge' => 'COMPLIMENTARY',
                    'delivery_label' => 'Estimated Delivery',
                    'delivery_calc_badge' => 'Calculated at Checkout',
                    'estimated_total_label' => 'Estimated Total',
                    'estimated_total_note' => 'Taxes included • Shipping added next step',
                    'checkout_cta_label' => 'Proceed to Checkout',
                    'otp_note' => 'Instant OTP confirmation • No mandatory registration',
                    'ssl_badge_text' => '🔒 256-Bit SSL Encrypted',
                    'why_enabled' => true,
                    'why_eyebrow' => 'PURITY BEYOND STANDARDS',
                    'why_heading' => 'Why Discerning Families Choose Dry Munch',
                    'why_subtitle' => 'We bridge direct harvest orchards with groundbreaking sub-ambient dehydration science, delivering real superfoods without chemical compromises.',
                    'why_mobile_heading' => 'Why Families Trust Dry Munch',
                    'why_cards' => [
                        ['icon' => '🚫', 'title' => '0% Added Sugar & Zero Sulfites', 'description' => 'Unlike conventional candied dried fruits, our harvest contains 0% white sugar, artificial syrups, sulfur dioxide, or synthetic preservatives. Every bite is 100% pure fruit.', 'ctaLabel' => 'Clean Nutrition Label →', 'ctaHref' => '/nutrition-science'],
                        ['icon' => '⚗️', 'title' => '98% Vitamin Retention', 'description' => 'Traditional sun or heat dehydrators destroy sensitive Vitamin C and enzymes. Our low-temp Vacuum Microwave Dryer removes water molecules in seconds while preserving heat-sensitive micronutrients.', 'ctaLabel' => '', 'ctaHref' => ''],
                        ['icon' => '🤝', 'title' => 'Fair Trade Bangladeshi Harvest', 'description' => 'Direct orchard procurement provides our partner farming cooperatives in Rajshahi, Panchagarh, and Srimangal with guaranteed fair market prices, eliminating extortionate intermediary cartels.', 'ctaLabel' => '', 'ctaHref' => ''],
                    ],
                ],
            ],
            'pages.checkout' => [
                'group' => 'pages',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'step1_label' => 'Fruit Cart',
                    'step2_label' => 'Shipping & Billing',
                    'step3_label' => 'MFS & Gateway',
                    'step4_label' => 'Harvest Receipt',
                    'eyebrow' => 'DIRECT FROM ORCHARD LAB',
                    'heading' => 'Finalize Your Harvest Order',
                    'subtitle' => 'Carefully packaged inside oxygen-barrier metallic foils with natural nitrogen flushing.',
                    'dispatch_pill' => 'Dispatching within 14 hours from Tejgaon Hub',
                    'contact_title' => 'Customer Contact',
                    'contact_subtitle' => 'Rider phone verification & order confirmation receipt.',
                    'otp_box_title' => 'Phone Verification (Rider Call & OTP)',
                    'otp_box_subtitle' => 'Our dispatch rider contacts this number right before arrival.',
                    'email_label' => 'Email Address (For Tax Invoice)',
                    'email_help' => 'Digital BSTI quality certificate & official invoice sent here.',
                    'address_title' => 'Bangladeshi Shipping Address',
                    'address_subtitle' => 'Exact premises and street landmark for swift delivery.',
                    'street_label' => 'Detailed Street Address',
                    'street_placeholder' => 'Apt 4B, House 12, Road 7, Block C, Banani, Dhaka (Flat No, House, Road, Area)',
                    'street_help' => 'Example: Flat No, House/Road, Area/Sector (e.g. Apt 4B, House 13, Road 7, Block C, Banani).',
                    'district_label' => 'District (জেলা)',
                    'thana_label' => 'Police Station / Thana (থানা)',
                    'post_office_label' => 'Post Office (ডাকঘর)',
                    'post_code_label' => 'Post Code',
                    'delivery_title' => 'Delivery Zone & Logistics',
                    'delivery_subtitle' => 'Guaranteed climate-controlled transport in insulated metallic foil packs.',
                    'delivery_badge' => '✦ Vacuum Sealed Transit',
                    'dhaka_title' => 'Inside Dhaka City',
                    'dhaka_desc' => 'Express Delivery via Dry Munch EcoFleet direct to your door.',
                    'outside_title' => 'Outside Dhaka',
                    'outside_desc' => 'All 64 Districts via Pathao / Steadfast / RedX Courier with real-time SMS tracking.',
                    'payment_title' => 'Payment Method Selection',
                    'payment_subtitle' => 'Official instant MFS gateways & doorstep Cash on Delivery.',
                    'cod_title' => 'Cash On Delivery (COD)',
                    'cod_badge' => 'Most Popular',
                    'cod_desc' => 'Pay in cash or show QR code when you inspect the vacuum-sealed parcel at your door.',
                    'bkash_title' => 'bKash Instant Checkout',
                    'bkash_badge' => '0% MFS Charge',
                    'bkash_desc' => 'Automated bKash Merchant Gateway. Direct OTP & PIN confirmation on official popup.',
                    'nagad_title' => 'Nagad Direct Payment',
                    'nagad_badge' => 'Fast Track',
                    'nagad_desc' => 'Direct Postal Department Digital Financial Service gateway with 0% extra surcharge.',
                    'card_title' => 'Online Banking / Cards (SSLCommerz)',
                    'card_badge' => '',
                    'card_desc' => 'Visa, Mastercard, American Express, Citytouch, DBBL Nexus, Islami Bank iBanking.',
                    'rider_note_title' => 'Special Instructions for Rider (রাইডার)',
                    'rider_note_placeholder' => 'e.g. Please ring doorbell twice, leave with reception if unavailable, or call 5 mins ahead.',
                    'basket_title' => 'Harvest Basket',
                    'edit_cart_label' => 'Edit Cart',
                    'vacuum_box_enabled' => true,
                    'vacuum_box_eyebrow' => '✦ VACUUM MICROWAVE DRIED',
                    'vacuum_box_text' => 'Processed under vacuum pressure at 40°C in Dhaka processing plant. Preserves 98% bioactive vitamins, vitamin C, and enzymes with 0% added cane sugar or sulfites.',
                    'place_order_label' => 'Confirm & Place Order',
                    'guarantee_note' => '🛡 Money-Back Freshness Guarantee if vacuum seal is breached.',
                    'help_box_enabled' => true,
                    'help_box_title' => '🎧 Need Instant Help Ordering?',
                    'help_box_text' => 'Direct concierge line open 9 AM – 10 PM. Our food scientists can guide diabetic-friendly portions or bulk wedding/corporate gifting.',
                    'badge1_title' => 'Zero Chemicals',
                    'badge1_sub' => 'No artificial sulfur',
                    'badge2_title' => 'Lab Verified',
                    'badge2_sub' => 'BSTI ISO-17025 test',
                    'thank_you_badge_paid' => '✓ Payment & Harvest Receipt Confirmed',
                    'thank_you_badge_unpaid' => '✓ Harvest Order Recorded',
                    'thank_you_heading_prefix' => 'Thank You',
                ],
            ],
            'pages.other' => [
                'group' => 'pages',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'track_eyebrow' => 'Live Order Tracking & Concierge',
                    'track_heading' => 'Track Your Dry Munch Order',
                    'track_subtitle' => 'Enter your Order ID (e.g. DM-823197) and checkout mobile number to see live dispatch & courier tracking.',
                    'order_ref_label' => 'Order Reference',
                    'order_ref_placeholder' => 'DM-XXXXXX',
                    'phone_label' => 'Mobile Number',
                    'phone_placeholder' => '017XXXXXXXX',
                    'track_btn_label' => 'Track Order',
                    'recent_orders_heading' => 'Your Recent Orders',
                    'help_banner_title' => 'Need Instant Delivery Assistance?',
                    'help_banner_sub' => 'Call or WhatsApp Dry Munch Dhaka Hotline:',
                    'continue_shopping_label' => 'Continue Shopping →',
                    'login_eyebrow' => 'WELCOME BACK TO DRY MUNCH',
                    'login_heading' => 'Sign In to Your Account',
                    'login_subtitle' => 'Access your harvest orders, saved items, and faster checkout.',
                    'login_remember_label' => 'Keep me signed in on this device',
                    'login_btn_label' => 'Sign In',
                    'login_switch_text' => 'New to Dry Munch?',
                    'login_switch_cta' => 'Create an Account',
                    'login_trust_note' => 'Protected Login • Instant Order Tracking',
                    'signup_eyebrow' => 'HARVEST MEMBER ACCOUNT',
                    'signup_heading' => 'Create Your Account',
                    'signup_subtitle' => 'Join Dry Munch to track orders, save favorites, and get fresh orchard batch alerts.',
                    'signup_btn_label' => 'Create Account',
                    'signup_switch_text' => 'Already have an account?',
                    'signup_switch_cta' => 'Sign In',
                    'signup_trust_note' => '100% Pure Freeze-Dried Harvest • Secure Account',
                    'cms_show_bottom_ctas' => true,
                    'cms_primary_cta_label' => 'Explore Pure Superfoods →',
                    'cms_primary_cta_href' => '/category',
                    'cms_secondary_cta_label' => 'Track an Existing Order',
                    'cms_secondary_cta_href' => '/help-orders',
                ],
            ],
            'seo.config' => [
                'group' => 'seo',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'site_title' => 'Dry Munch | 100% Pure Sub-Zero Freeze-Dried Fruits in Bangladesh',
                    'title_template' => '%s | Dry Munch Bangladesh',
                    'meta_description' => 'Order premium sub-zero freeze-dried Rajshahi mango, Barishal guava, Bogura banana, and superfood fruits across Bangladesh. 98%+ nutrition preserved, zero sugar added.',
                    'meta_keywords' => 'freeze dried fruits bangladesh, dry munch, rajshahi mango freeze dried, healthy snacks dhaka, sugar free dried fruit',
                    'canonical_base_url' => 'https://drymunch.com',
                    'og_image_url' => '/mainLogo.png',
                    'google_site_verification' => '',
                    'bing_site_verification' => '',
                    'robots_index' => true,
                    'organization_name' => 'Dry Munch Ltd.',
                    'organization_phone' => '+880 1711-234567',
                    'organization_email' => 'concierge@drymunch.com',
                ],
            ],
            'pixels.public' => [
                'group' => 'pixels',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'enabled' => true,
                    'meta_pixel_id' => '',
                    'gtm_id' => '',
                    'ga4_id' => '',
                    'tiktok_pixel_id' => '',
                    'clarity_id' => '',
                    'meta_domain_verification' => '',
                ],
            ],
            'pixels.meta_capi' => [
                'group' => 'pixels',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'enabled' => false,
                    'pixel_id' => '',
                    'access_token' => '',
                    'test_event_code' => '',
                ],
            ],
            'shipping.config' => [
                'group' => 'shipping',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'dhaka_fee' => 80,
                    'outside_fee' => 120,
                    'free_delivery_threshold' => 1500,
                    'vat_percent' => 0,
                    'vat_label' => 'VAT',
                    'estimated_dhaka_days' => '1–2 business days',
                    'estimated_outside_days' => '2–4 business days',
                    'allow_cod_outside_dhaka' => true,
                ],
            ],
            'couriers.pathao' => [
                'group' => 'couriers',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'enabled' => false,
                    'sandbox' => true,
                    'base_url' => 'https://courier-api-sandbox.pathao.com',
                    'client_id' => '',
                    'client_secret' => '',
                    'username' => '',
                    'password' => '',
                    'store_id' => '',
                    'webhook_secret' => '',
                ],
            ],
            'couriers.steadfast' => [
                'group' => 'couriers',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'enabled' => true,
                    'sandbox' => true,
                    'base_url' => 'https://portal.packzy.com/api/v1',
                    'api_key' => '',
                    'secret_key' => '',
                    'webhook_secret' => '',
                ],
            ],
            'couriers.redx' => [
                'group' => 'couriers',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'enabled' => false,
                    'sandbox' => true,
                    'base_url' => 'https://openapi.redx.com.bd/v1.0.0-beta',
                    'access_token' => '',
                    'pickup_store_id' => '',
                    'webhook_secret' => '',
                ],
            ],
            'couriers.ecofleet' => [
                'group' => 'couriers',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'enabled' => false,
                    'sandbox' => true,
                    'base_url' => '',
                    'api_key' => '',
                    'api_secret' => '',
                    'webhook_secret' => '',
                ],
            ],
            'payments.public' => [
                'group' => 'payments',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'cod_enabled' => true,
                    'bkash_enabled' => true,
                    'nagad_enabled' => true,
                    'sslcommerz_enabled' => true,
                ],
            ],
            'payments.bkash' => [
                'group' => 'payments',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'sandbox' => true,
                    'base_url' => 'https://tokenized.sandbox.bka.sh/v1.2.0-beta',
                    'app_key' => '',
                    'app_secret' => '',
                    'username' => '',
                    'password' => '',
                ],
            ],
            'payments.nagad' => [
                'group' => 'payments',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'sandbox' => true,
                    'merchant_id' => '',
                    'merchant_number' => '',
                    'public_key' => '',
                    'private_key' => '',
                ],
            ],
            'payments.sslcommerz' => [
                'group' => 'payments',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'sandbox' => true,
                    'store_id' => '',
                    'store_password' => '',
                ],
            ],
            'sms.public' => [
                'group' => 'sms',
                'is_secret' => false,
                'is_public' => true,
                'value' => [
                    'otp_enabled' => true,
                    'whatsapp_enabled' => true,
                ],
            ],
            'sms.gateway' => [
                'group' => 'sms',
                'is_secret' => true,
                'is_public' => false,
                'value' => [
                    'provider' => 'log',
                    'api_url' => '',
                    'api_token' => '',
                    'sender_id' => 'DRYMUNCH',
                    'whatsapp_phone_number_id' => '',
                    'whatsapp_token' => '',
                ],
            ],
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $map = $this->allCached();
        if (!array_key_exists($key, $map)) {
            return $default ?? (self::defaults()[$key]['value'] ?? null);
        }

        $row = $map[$key];
        if ($row['is_secret']) {
            return $default;
        }

        return $row['value'] ?? ($default ?? (self::defaults()[$key]['value'] ?? null));
    }

    public function getSecret(string $key, array $default = []): array
    {
        $map = $this->allCached();
        $baseDefault = self::defaults()[$key]['value'] ?? $default;

        if (!array_key_exists($key, $map)) {
            return is_array($baseDefault) ? $baseDefault : $default;
        }

        $row = $map[$key];
        $decoded = $row['value'];

        if ($row['is_secret'] && is_string($decoded) && $decoded !== '') {
            try {
                $decrypted = Crypt::decryptString($decoded);
                $parsed = json_decode($decrypted, true);
                if (is_array($parsed)) {
                    return array_merge(is_array($baseDefault) ? $baseDefault : [], $parsed);
                }
            } catch (\Throwable) {
                return is_array($baseDefault) ? $baseDefault : $default;
            }
        }

        if (is_array($decoded)) {
            return array_merge(is_array($baseDefault) ? $baseDefault : [], $decoded);
        }

        return is_array($baseDefault) ? $baseDefault : $default;
    }

    /**
     * Save or update a single setting key. When $isSecret is true and $secretFields
     * are provided, empty strings preserve the existing stored secret value.
     */
    public function set(
        string $key,
        mixed $value,
        ?string $group = null,
        ?bool $isSecret = null,
        ?bool $isPublic = null,
        array $preserveIfEmptyKeys = []
    ): SiteSetting {
        $meta = self::defaults()[$key] ?? [];
        $resolvedGroup = $group ?? ($meta['group'] ?? explode('.', $key)[0]);
        $resolvedSecret = $isSecret ?? ($meta['is_secret'] ?? false);
        $resolvedPublic = $isPublic ?? ($meta['is_public'] ?? !$resolvedSecret);

        if ($resolvedSecret && is_array($value) && !empty($preserveIfEmptyKeys)) {
            $existing = $this->getSecret($key);
            foreach ($preserveIfEmptyKeys as $field) {
                if (!array_key_exists($field, $value) || trim((string) $value[$field]) === '' || str_contains((string) $value[$field], '••••')) {
                    $value[$field] = $existing[$field] ?? '';
                }
            }
        }

        $encoded = $resolvedSecret
            ? Crypt::encryptString(json_encode($value, JSON_UNESCAPED_UNICODE))
            : json_encode($value, JSON_UNESCAPED_UNICODE);

        $record = SiteSetting::updateOrCreate(
            ['key' => $key],
            [
                'group' => $resolvedGroup,
                'value' => $encoded,
                'is_secret' => $resolvedSecret,
                'is_public' => $resolvedPublic,
            ]
        );

        $this->clearCache();

        return $record;
    }

    public function resetThemeToDefaults(): void
    {
        foreach (['theme.colors', 'theme.typography', 'theme.section_colors'] as $key) {
            $def = self::defaults()[$key];
            $this->set($key, $def['value'], $def['group'], false, true);
        }
    }

    /**
     * Resolve public SMS/WhatsApp OTP availability, guaranteeing at least one
     * channel remains enabled even if a legacy DB row disabled both.
     */
    public function getResolvedSmsPublic(): array
    {
        $raw = $this->get('sms.public', []);
        $smsEnabled = (bool) ($raw['otp_enabled'] ?? true);
        $whatsappEnabled = (bool) ($raw['whatsapp_enabled'] ?? true);

        if (!$smsEnabled && !$whatsappEnabled) {
            $gateway = $this->getSecret('sms.gateway');
            $waToken = trim((string) (($gateway['whatsapp_token'] ?? '') ?: config('drymunch.sms.whatsapp_cloud_token', '')));
            $waPhoneId = trim((string) (($gateway['whatsapp_phone_number_id'] ?? '') ?: config('drymunch.sms.whatsapp_phone_number_id', '')));

            if ($waToken !== '' && $waPhoneId !== '' && ($gateway['provider'] ?? '') === 'whatsapp_cloud') {
                $whatsappEnabled = true;
            } else {
                $smsEnabled = true;
            }
        }

        return [
            'otp_enabled' => $smsEnabled,
            'whatsapp_enabled' => $whatsappEnabled,
        ];
    }

    public function getMerged(string $key): array
    {
        $default = self::defaults()[$key]['value'] ?? [];
        $stored = $this->get($key, []);
        if (!is_array($default)) {
            return is_array($stored) ? $stored : [];
        }
        if (!is_array($stored)) {
            return $default;
        }

        return $this->mergeConfigArrays($default, $stored);
    }

    private function mergeConfigArrays(array $defaults, array $stored): array
    {
        $merged = $defaults;
        foreach ($stored as $k => $v) {
            if (is_array($v) && isset($defaults[$k]) && is_array($defaults[$k]) && !array_is_list($defaults[$k])) {
                $merged[$k] = $this->mergeConfigArrays($defaults[$k], $v);
            } else {
                $merged[$k] = $v;
            }
        }

        return $merged;
    }

    /**
     * Public configuration consumed by Next.js Storefront (NEVER includes secret keys).
     */
    public function getPublicConfig(): array
    {
        return [
            'theme' => [
                'colors' => $this->getMerged('theme.colors'),
                'typography' => $this->getMerged('theme.typography'),
                'section_colors' => $this->getMerged('theme.section_colors'),
            ],
            'header' => [
                'topbar' => $this->getMerged('header.topbar'),
                'navbar' => $this->getMerged('header.navbar'),
            ],
            'footer' => $this->getMerged('footer.config'),
            'sections' => [
                'home' => $this->getMerged('sections.home'),
            ],
            'pages' => [
                'shop' => $this->getMerged('pages.shop'),
                'product_detail' => $this->getMerged('pages.product_detail'),
                'cart' => $this->getMerged('pages.cart'),
                'checkout' => $this->getMerged('pages.checkout'),
                'other' => $this->getMerged('pages.other'),
            ],
            'seo' => $this->getMerged('seo.config'),
            'pixels' => $this->getMerged('pixels.public'),
            'shipping' => $this->getMerged('shipping.config'),
            'payments' => $this->getMerged('payments.public'),
            'sms' => $this->getResolvedSmsPublic(),
        ];
    }

    /**
     * Admin view helper: returns config with secret fields masked as boolean/placeholder.
     */
    public function getMaskedForAdmin(string $key, array $secretFields): array
    {
        $data = $this->getSecret($key);
        foreach ($secretFields as $field) {
            $val = (string) ($data[$field] ?? '');
            $data["{$field}_is_set"] = $val !== '';
            $data[$field] = '';
        }
        return $data;
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function allCached(): array
    {
        try {
            if (!Schema::hasTable('site_settings')) {
                return [];
            }

            return Cache::remember(self::CACHE_KEY, 300, function () {
                $rows = SiteSetting::all();
                $map = [];
                foreach ($rows as $row) {
                    $map[$row->key] = [
                        'group' => $row->group,
                        'is_secret' => (bool) $row->is_secret,
                        'is_public' => (bool) $row->is_public,
                        'value' => $row->is_secret
                            ? $row->value
                            : (json_decode((string) $row->value, true) ?? $row->value),
                    ];
                }
                return $map;
            });
        } catch (\Throwable) {
            return [];
        }
    }
}
