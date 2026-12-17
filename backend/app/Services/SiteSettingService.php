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
                    'nav_items' => [
                        ['label' => 'Home', 'href' => '/'],
                        ['label' => 'Shop Superfoods', 'href' => '/category'],
                        ['label' => 'Nutrition Science', 'href' => '/nutrition-science'],
                        ['label' => 'Freeze-Dry Tech', 'href' => '/freeze-dry-tech'],
                        ['label' => 'Our Story', 'href' => '/our-story'],
                        ['label' => 'Contact Us', 'href' => '/contact'],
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
                        'description' => '100% pure Rajshahi mangoes, Bogura berries, and Barishal guavas sub-zero vacuum dehydrated at -40°C to preserve 98% of fresh vitamins, natural enzymes, and vibrant authentic aroma. Zero sugar added, zero oil, zero preservatives.',
                        'primary_cta_label' => 'Shop Superfoods',
                        'primary_cta_href' => '/category',
                        'secondary_cta_label' => 'How It Works',
                        'secondary_cta_href' => '/freeze-dry-tech',
                        'batch_badge' => 'Heritage Batch #084',
                        'batch_title' => 'Sun-Kissed Bengal Superfoods',
                    ],
                    'freeze_drying' => [
                        'enabled' => true,
                        'eyebrow' => 'STATE-OF-THE-ART FOOD ENGINEERING',
                        'heading' => 'Why Advanced Freeze Drying Beats Conventional Hot-Air & Sun Drying',
                        'description' => 'Hot dehydration shrivels cells, oxidizes sensitive polyphenols, and destroys heat-labile Vitamin C. Sub-zero sublimation preserves cellular honeycombs so every slice delivers an airy, melt-in-the-mouth crunch.',
                        'validation_pill' => 'Validated by BCSIR & SGS Accredited Nutritional Testing',
                    ],
                    'signature_fruits' => [
                        'enabled' => true,
                        'eyebrow' => 'SINGLE-ORIGIN BANGLADESHI HARVESTS',
                        'heading' => 'The 8 Signature Dried Fruits',
                        'subtitle' => 'Pure 250g & 500g resealable packs harvested from iconic regions across Bangladesh. Zero added sugar, zero oil, zero artificial colors.',
                    ],
                    'micronutrient' => [
                        'enabled' => true,
                        'eyebrow' => 'LABORATORY VERIFIED BIO-AVAILABILITY',
                        'heading' => '98%+ Micro-Nutrient Density vs. Fresh',
                        'description' => 'Unlike sun-dried or fried fruit chips, sub-zero freeze-drying bypasses liquid thermal stress, locking natural electrolytes, antioxidants, and live phyto-nutrients inside.',
                        'callout' => 'Less than 2% residual moisture prevents microbial spoilage naturally without chemical preservatives.',
                    ],
                    'reviews' => [
                        'enabled' => true,
                        'eyebrow' => 'LOVED ACROSS BANGLADESH',
                        'heading' => 'Trusted by Parents, Doctors & Athletes',
                        'subtitle' => 'Verified reviews from real families enjoying clean, preservative-free Bangladeshi superfoods every day.',
                    ],
                    'cod' => [
                        'enabled' => true,
                        'pill' => 'FAST RELIABLE LOGISTICS',
                        'heading' => 'Cash on Delivery Across All 64 Districts',
                        'description' => 'Order with complete peace of mind. Inspect our tamper-sealed nitrogen-flushed foil packaging right at your doorstep before paying.',
                        'cta_label' => 'Start Healthy Snacking Now',
                        'cta_href' => '/category',
                    ],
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
                    'canonical_base_url' => 'http://localhost:3000',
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
     * Public configuration consumed by Next.js Storefront (NEVER includes secret keys).
     */
    public function getPublicConfig(): array
    {
        return [
            'theme' => [
                'colors' => $this->get('theme.colors'),
                'typography' => $this->get('theme.typography'),
                'section_colors' => $this->get('theme.section_colors'),
            ],
            'header' => [
                'topbar' => $this->get('header.topbar'),
                'navbar' => $this->get('header.navbar'),
            ],
            'footer' => $this->get('footer.config'),
            'sections' => [
                'home' => $this->get('sections.home'),
            ],
            'seo' => $this->get('seo.config'),
            'pixels' => $this->get('pixels.public'),
            'shipping' => $this->get('shipping.config'),
            'payments' => $this->get('payments.public'),
            'sms' => $this->get('sms.public'),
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
