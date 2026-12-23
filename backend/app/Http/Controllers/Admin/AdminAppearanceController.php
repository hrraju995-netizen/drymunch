<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Product;
use App\Services\HtmlSanitizer;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAppearanceController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function theme(): View
    {
        $colors = $this->settings->get('theme.colors', []);
        $typography = $this->settings->get('theme.typography', []);
        $sectionColors = $this->settings->get('theme.section_colors', []);
        $defaults = SiteSettingService::defaults();

        return view('admin.appearance-theme', compact('colors', 'typography', 'sectionColors', 'defaults'));
    }

    public function saveTheme(Request $request): RedirectResponse
    {
        $defaults = SiteSettingService::defaults();
        $hexPattern = '/^#[0-9A-Fa-f]{6}$/';
        $allowedFonts = ['Playfair Display', 'Plus Jakarta Sans', 'Lora', 'Merriweather', 'Inter', 'DM Sans', 'Poppins', 'Georgia', 'serif', 'sans-serif'];

        $colorKeys = [
            'page_bg', 'primary_dark', 'primary_green', 'accent_amber', 'accent_gold',
            'surface_cream', 'surface_white', 'text_body', 'text_muted', 'border_subtle',
        ];
        $colors = [];
        foreach ($colorKeys as $k) {
            $val = trim((string) $request->input("colors.{$k}", $defaults['theme.colors']['value'][$k]));
            $colors[$k] = preg_match($hexPattern, $val) ? strtoupper($val) : $defaults['theme.colors']['value'][$k];
        }

        $sectionKeys = [
            'topbar_bg', 'topbar_text', 'navbar_bg', 'navbar_text',
            'banner_bg', 'banner_text', 'freeze_bg', 'freeze_text',
            'signature_bg', 'signature_text', 'micronutrient_bg', 'micronutrient_text',
            'reviews_bg', 'reviews_text', 'cod_bg', 'cod_text',
            'footer_bg', 'footer_text',
        ];
        $sectionColors = [];
        foreach ($sectionKeys as $k) {
            $val = trim((string) $request->input("section_colors.{$k}", $defaults['theme.section_colors']['value'][$k]));
            $sectionColors[$k] = preg_match($hexPattern, $val) ? strtoupper($val) : $defaults['theme.section_colors']['value'][$k];
        }

        $headingFont = trim((string) $request->input('typography.heading_font', 'Playfair Display'));
        $bodyFont = trim((string) $request->input('typography.body_font', 'Plus Jakarta Sans'));
        $typography = [
            'heading_font' => in_array($headingFont, $allowedFonts, true) ? $headingFont : 'Playfair Display',
            'body_font' => in_array($bodyFont, $allowedFonts, true) ? $bodyFont : 'Plus Jakarta Sans',
            'font_scale' => max(0.85, min(1.25, (float) $request->input('typography.font_scale', 1.0))),
        ];

        $this->settings->set('theme.colors', $colors, 'theme', false, true);
        $this->settings->set('theme.typography', $typography, 'theme', false, true);
        $this->settings->set('theme.section_colors', $sectionColors, 'theme', false, true);

        return back()->with('success', 'Theme colors & typography saved.');
    }

    public function resetTheme(): RedirectResponse
    {
        $this->settings->resetThemeToDefaults();

        return back()->with('success', 'Theme reset to original Dry Munch colors & fonts.');
    }

    public function headerFooter(): View
    {
        $topbar = $this->settings->getMerged('header.topbar');
        $navbar = $this->settings->getMerged('header.navbar');
        $footer = $this->settings->getMerged('footer.config');
        $cmsPages = CmsPage::where('is_active', true)->orderBy('title')->get();
        $categories = Category::where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $subcategories = Category::where('is_active', true)
            ->whereNotNull('parent_id')
            ->with('parent:id,name,slug')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.appearance-header-footer', compact('topbar', 'navbar', 'footer', 'cmsPages', 'categories', 'subcategories'));
    }

    public function saveHeaderFooter(Request $request): RedirectResponse
    {
        $request->validate([
            'logo_file' => ['nullable', 'image', 'max:3072'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,webp,jpg,jpeg', 'max:1024'],
        ]);

        $existingNav = $this->settings->getMerged('header.navbar');
        $existingFooter = $this->settings->getMerged('footer.config');

        $logoUrl = HtmlSanitizer::sanitizeImageSrc(trim((string) $request->input('navbar.logo_url', $existingNav['logo_url'] ?? '')));
        if ($request->boolean('remove_logo')) {
            $logoUrl = '';
        }
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('branding', 'public');
            $logoUrl = asset('storage/' . $path);
        }

        $faviconUrl = HtmlSanitizer::sanitizeImageSrc(trim((string) $request->input('navbar.favicon_url', $existingNav['favicon_url'] ?? '')));
        if ($request->boolean('remove_favicon')) {
            $faviconUrl = '';
        }
        if ($request->hasFile('favicon_file')) {
            $path = $request->file('favicon_file')->store('branding', 'public');
            $faviconUrl = asset('storage/' . $path);
        }

        $this->settings->set('header.topbar', [
            'enabled' => $request->boolean('topbar.enabled'),
            'promo_text' => trim((string) $request->input('topbar.promo_text', '')),
            'hotline_label' => trim((string) $request->input('topbar.hotline_label', 'Order Hotline:')),
            'hotline_phone' => trim((string) $request->input('topbar.hotline_phone', '+880 1711-234567')),
        ], 'header', false, true);

        $navItems = [];
        if ($request->has('nav_items') && is_array($request->input('nav_items'))) {
            foreach ($request->input('nav_items') as $rawItem) {
                if (!is_array($rawItem)) {
                    continue;
                }
                $lbl = trim((string) ($rawItem['label'] ?? ''));
                $href = HtmlSanitizer::sanitizeHref((string) ($rawItem['href'] ?? ''), '');

                $children = [];
                if (!empty($rawItem['children']) && is_array($rawItem['children'])) {
                    foreach ($rawItem['children'] as $rawChild) {
                        if (!is_array($rawChild)) {
                            continue;
                        }
                        $cLabel = trim((string) ($rawChild['label'] ?? ''));
                        $cHref = HtmlSanitizer::sanitizeHref((string) ($rawChild['href'] ?? ''), '');
                        if ($cLabel !== '' && $cHref !== '') {
                            $children[] = [
                                'label' => $cLabel,
                                'href' => $cHref,
                            ];
                        }
                    }
                }

                if ($lbl !== '' && ($href !== '' || !empty($children))) {
                    $entry = [
                        'label' => $lbl,
                        'href' => $href !== '' ? $href : '#',
                    ];
                    if (!empty($children)) {
                        $entry['children'] = $children;
                    }
                    $navItems[] = $entry;
                }
            }
        } else {
            $navLabels = $request->input('nav_label', []);
            $navHrefs = $request->input('nav_href', []);
            foreach ($navLabels as $idx => $label) {
                $lbl = trim((string) $label);
                $href = HtmlSanitizer::sanitizeHref((string) ($navHrefs[$idx] ?? ''), '');
                if ($lbl !== '' && $href !== '') {
                    $navItems[] = ['label' => $lbl, 'href' => $href];
                }
            }
        }

        $bottomNav = $existingNav['bottom_nav'] ?? [];
        if ($request->has('bottom_nav_label')) {
            $bnLabels = $request->input('bottom_nav_label', []);
            $bnHrefs = $request->input('bottom_nav_href', []);
            $bnIds = $request->input('bottom_nav_id', []);
            $nextBottom = [];
            foreach ($bnLabels as $idx => $label) {
                $lbl = trim((string) $label);
                $href = HtmlSanitizer::sanitizeHref((string) ($bnHrefs[$idx] ?? ''), '/');
                $id = trim((string) ($bnIds[$idx] ?? '')) ?: ('tab-' . $idx);
                if ($lbl !== '') {
                    $nextBottom[] = ['id' => $id, 'label' => $lbl, 'href' => $href];
                }
            }
            if (!empty($nextBottom)) {
                $bottomNav = $nextBottom;
            }
        }

        $this->settings->set('header.navbar', [
            'brand_name' => trim((string) $request->input('navbar.brand_name', $existingNav['brand_name'] ?? 'Dry Munch')),
            'brand_subtitle' => trim((string) $request->input('navbar.brand_subtitle', $existingNav['brand_subtitle'] ?? 'PURE BENGAL HARVEST')),
            'logo_url' => $logoUrl,
            'favicon_url' => $faviconUrl,
            'guarantee_badge' => trim((string) $request->input('navbar.guarantee_badge', $existingNav['guarantee_badge'] ?? '100% Preservative Free Guarantee')),
            'search_placeholder' => trim((string) $request->input('navbar.search_placeholder', $existingNav['search_placeholder'] ?? '')),
            'help_orders_label' => trim((string) $request->input('navbar.help_orders_label', $existingNav['help_orders_label'] ?? 'Help & Orders')),
            'help_orders_hours' => trim((string) $request->input('navbar.help_orders_hours', $existingNav['help_orders_hours'] ?? '9 AM - 10 PM')),
            'cart_label' => trim((string) $request->input('navbar.cart_label', $existingNav['cart_label'] ?? 'Cart')),
            'nav_items' => $navItems,
            'bottom_nav' => $bottomNav,
        ], 'header', false, true);

        $badges = $existingFooter['badges'] ?? ['BSTI Certified', '100% Halal Verified'];
        if ($request->has('footer.badges_csv')) {
            $badges = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('footer.badges_csv', '')))));
        }

        $payments = $existingFooter['payment_methods'] ?? ['Cash on Delivery', 'bKash', 'Nagad', 'SSLCommerz'];
        if ($request->has('footer.payment_methods_csv')) {
            $payments = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('footer.payment_methods_csv', '')))));
        }

        $legalLinks = $existingFooter['legal_links'] ?? [];
        if ($request->has('legal_label')) {
            $legalLabels = $request->input('legal_label', []);
            $legalHrefs = $request->input('legal_href', []);
            $legalLinks = [];
            foreach ($legalLabels as $idx => $label) {
                $lbl = trim((string) $label);
                $href = HtmlSanitizer::sanitizeHref((string) ($legalHrefs[$idx] ?? ''), '');
                if ($lbl !== '' && $href !== '') {
                    $legalLinks[] = ['label' => $lbl, 'href' => $href];
                }
            }
        }

        $quickLinks = $existingFooter['quick_links'] ?? [];
        if ($request->has('quick_label')) {
            $qLabels = $request->input('quick_label', []);
            $qHrefs = $request->input('quick_href', []);
            $quickLinks = [];
            foreach ($qLabels as $idx => $label) {
                $lbl = trim((string) $label);
                $href = HtmlSanitizer::sanitizeHref((string) ($qHrefs[$idx] ?? ''), '');
                if ($lbl !== '' && $href !== '') {
                    $quickLinks[] = ['label' => $lbl, 'href' => $href];
                }
            }
        }

        $this->settings->set('footer.config', [
            'brand_description' => trim((string) $request->input('footer.brand_description', $existingFooter['brand_description'] ?? '')),
            'badges' => $badges,
            'col2_heading' => trim((string) $request->input('footer.col2_heading', $existingFooter['col2_heading'] ?? '8 Signature Fruits')),
            'quick_links' => $quickLinks,
            'dispatch_heading' => trim((string) $request->input('footer.dispatch_heading', $existingFooter['dispatch_heading'] ?? 'Dispatch & Delivery')),
            'dispatch_note' => trim((string) $request->input('footer.dispatch_note', $existingFooter['dispatch_note'] ?? '')),
            'office_heading' => trim((string) $request->input('footer.office_heading', $existingFooter['office_heading'] ?? 'Corporate Office')),
            'payment_heading' => trim((string) $request->input('footer.payment_heading', $existingFooter['payment_heading'] ?? 'Accepted Payment Methods in Bangladesh:')),
            'office_name' => trim((string) $request->input('footer.office_name', $existingFooter['office_name'] ?? 'Dry Munch Ltd.')),
            'address_line_1' => trim((string) $request->input('footer.address_line_1', $existingFooter['address_line_1'] ?? '')),
            'address_line_2' => trim((string) $request->input('footer.address_line_2', $existingFooter['address_line_2'] ?? '')),
            'email' => trim((string) $request->input('footer.email', $existingFooter['email'] ?? '')),
            'phone' => trim((string) $request->input('footer.phone', $existingFooter['phone'] ?? '')),
            'dispatch_dhaka_title' => trim((string) $request->input('footer.dispatch_dhaka_title', $existingFooter['dispatch_dhaka_title'] ?? '')),
            'dispatch_dhaka_text' => trim((string) $request->input('footer.dispatch_dhaka_text', $existingFooter['dispatch_dhaka_text'] ?? '')),
            'dispatch_outside_title' => trim((string) $request->input('footer.dispatch_outside_title', $existingFooter['dispatch_outside_title'] ?? '')),
            'dispatch_outside_text' => trim((string) $request->input('footer.dispatch_outside_text', $existingFooter['dispatch_outside_text'] ?? '')),
            'payment_methods' => $payments,
            'copyright' => trim((string) $request->input('footer.copyright', $existingFooter['copyright'] ?? '')),
            'legal_links' => $legalLinks,
        ], 'footer', false, true);

        return back()->with('success', 'Header, Mobile Bottom Nav & Footer settings saved.');
    }

    public function sections(): View
    {
        $sections = $this->settings->getMerged('sections.home');

        return view('admin.appearance-sections', compact('sections'));
    }

    public function saveSections(Request $request): RedirectResponse
    {
        $request->validate([
            'hero_image_file' => ['nullable', 'image', 'max:4096'],
        ]);

        $existing = $this->settings->getMerged('sections.home');
        $input = $request->input('sections', []);
        $saved = $existing;

        foreach ($existing as $sectionKey => $existingFields) {
            $sectionInput = is_array($input[$sectionKey] ?? null) ? $input[$sectionKey] : [];
            $entry = [];
            foreach ($existingFields as $field => $currentVal) {
                if ($field === 'enabled') {
                    $entry['enabled'] = array_key_exists('enabled', $sectionInput)
                        ? !empty($sectionInput['enabled'])
                        : (bool) $currentVal;
                } elseif (is_array($currentVal)) {
                    $entry[$field] = $currentVal;
                } elseif (str_ends_with($field, '_href')) {
                    $entry[$field] = HtmlSanitizer::sanitizeHref((string) ($sectionInput[$field] ?? $currentVal), (string) $currentVal);
                } elseif (in_array($field, ['desktop_columns', 'mobile_columns', 'max_items'], true)) {
                    $rawNum = (int) ($sectionInput[$field] ?? $currentVal);
                    if ($field === 'desktop_columns') {
                        $entry[$field] = in_array($rawNum, [2, 3, 4], true) ? $rawNum : 4;
                    } elseif ($field === 'mobile_columns') {
                        $entry[$field] = in_array($rawNum, [1, 2], true) ? $rawNum : 2;
                    } else {
                        $entry[$field] = max(1, min(40, $rawNum));
                    }
                } else {
                    $entry[$field] = trim((string) (array_key_exists($field, $sectionInput) ? $sectionInput[$field] : $currentVal));
                }
            }
            $saved[$sectionKey] = $entry;
        }

        // Hero banner image upload / reset
        $heroUrl = HtmlSanitizer::sanitizeImageSrc(trim((string) ($input['banner']['hero_image_url'] ?? ($existing['banner']['hero_image_url'] ?? ''))));
        if ($request->boolean('remove_hero_image')) {
            $heroUrl = '';
        }
        if ($request->hasFile('hero_image_file')) {
            $path = $request->file('hero_image_file')->store('banners', 'public');
            $heroUrl = asset('storage/' . $path);
        }
        $saved['banner']['hero_image_url'] = $heroUrl;

        // Banner trust badges
        if ($request->has('banner_trust_title')) {
            $titles = $request->input('banner_trust_title', []);
            $subs = $request->input('banner_trust_sub', []);
            $badges = [];
            foreach ($titles as $idx => $t) {
                $lbl = trim((string) $t);
                if ($lbl !== '') {
                    $badges[] = ['title' => $lbl, 'subtitle' => trim((string) ($subs[$idx] ?? ''))];
                }
            }
            if (!empty($badges)) {
                $saved['banner']['trust_badges'] = $badges;
            }
        }

        // Freeze-drying comparison cards
        if ($request->has('freeze_card') && is_array($request->input('freeze_card'))) {
            $cards = [];
            foreach ($request->input('freeze_card') as $idx => $c) {
                $title = trim((string) ($c['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $cards[] = [
                    'id' => trim((string) ($c['id'] ?? '')) ?: ('card-' . $idx),
                    'tag' => trim((string) ($c['tag'] ?? '')),
                    'badge' => trim((string) ($c['badge'] ?? '')),
                    'topIcon' => trim((string) ($c['topIcon'] ?? '')),
                    'title' => $title,
                    'subtitle' => trim((string) ($c['subtitle'] ?? '')),
                    'points_text' => trim((string) ($c['points_text'] ?? '')),
                    'integrityPercent' => max(0, min(100, (int) ($c['integrityPercent'] ?? 0))),
                    'integrityLabel' => trim((string) ($c['integrityLabel'] ?? '')),
                ];
            }
            if (!empty($cards)) {
                $saved['freeze_drying']['cards'] = $cards;
            }
        }

        // Micro-nutrient comparison table rows
        if ($request->has('mn_nutrient')) {
            $nutrients = $request->input('mn_nutrient', []);
            $rawVals = $request->input('mn_raw', []);
            $sunVals = $request->input('mn_sun', []);
            $sunTones = $request->input('mn_tone', []);
            $freezeVals = $request->input('mn_freeze', []);
            $rows = [];
            foreach ($nutrients as $idx => $n) {
                $lbl = trim((string) $n);
                if ($lbl === '') {
                    continue;
                }
                $tone = (string) ($sunTones[$idx] ?? 'muted');
                $rows[] = [
                    'nutrient' => $lbl,
                    'rawValue' => trim((string) ($rawVals[$idx] ?? '')),
                    'sunDriedValue' => trim((string) ($sunVals[$idx] ?? '')),
                    'sunDriedTone' => in_array($tone, ['muted', 'normal', 'danger'], true) ? $tone : 'muted',
                    'freezeDriedValue' => trim((string) ($freezeVals[$idx] ?? '')),
                ];
            }
            if (!empty($rows)) {
                $saved['micronutrient']['rows'] = $rows;
            }
        }

        $this->settings->set('sections.home', $saved, 'sections', false, true);

        return back()->with('success', 'Homepage sections, grid settings & copy saved.');
    }

    public function storefront(): View
    {
        $shop = $this->settings->getMerged('pages.shop');
        $productDetail = $this->settings->getMerged('pages.product_detail');
        $cart = $this->settings->getMerged('pages.cart');
        $checkout = $this->settings->getMerged('pages.checkout');
        $other = $this->settings->getMerged('pages.other');
        $products = Product::where('is_active', true)->orderBy('title')->get(['slug', 'title']);

        return view('admin.appearance-storefront', compact('shop', 'productDetail', 'cart', 'checkout', 'other', 'products'));
    }

    public function saveStorefront(Request $request): RedirectResponse
    {
        $tab = trim((string) $request->input('_tab', 'shop'));

        // 1. Shop Page & Left Sidebar
        $shopCurrent = $this->settings->getMerged('pages.shop');
        if ($request->has('shop') && is_array($request->input('shop'))) {
            $in = $request->input('shop');
            $desktopCols = (int) ($in['desktop_columns'] ?? $shopCurrent['desktop_columns']);
            $mobileCols = (int) ($in['mobile_columns'] ?? $shopCurrent['mobile_columns']);
            $perPage = (int) ($in['products_per_page'] ?? $shopCurrent['products_per_page']);
            $mode = (string) ($in['pagination_mode'] ?? $shopCurrent['pagination_mode']);
            $defWeight = trim((string) ($in['default_weight'] ?? $shopCurrent['default_weight']));

            $shopNext = array_merge($shopCurrent, [
                'desktop_columns' => in_array($desktopCols, [2, 3, 4], true) ? $desktopCols : 3,
                'mobile_columns' => in_array($mobileCols, [1, 2], true) ? $mobileCols : 2,
                'products_per_page' => max(1, min(100, $perPage)),
                'pagination_mode' => in_array($mode, ['load_more', 'pagination', 'fixed'], true) ? $mode : 'load_more',
                'default_in_stock_only' => !empty($in['default_in_stock_only']),
                'default_no_sugar_only' => !empty($in['default_no_sugar_only']),
                'default_weight' => $defWeight !== '' ? $defWeight : '250g',
                'eyebrow' => trim((string) ($in['eyebrow'] ?? $shopCurrent['eyebrow'])),
                'description' => trim((string) ($in['description'] ?? $shopCurrent['description'])),
                'mobile_title' => trim((string) ($in['mobile_title'] ?? $shopCurrent['mobile_title'])),
                'mobile_subtitle' => trim((string) ($in['mobile_subtitle'] ?? $shopCurrent['mobile_subtitle'])),
                'batch_label' => trim((string) ($in['batch_label'] ?? $shopCurrent['batch_label'])),
                'quick_pills_enabled' => !empty($in['quick_pills_enabled']),
                'all_pill_label' => trim((string) ($in['all_pill_label'] ?? $shopCurrent['all_pill_label'])),
                'mango_pill_label' => trim((string) ($in['mango_pill_label'] ?? $shopCurrent['mango_pill_label'])),
                'pineapple_pill_label' => trim((string) ($in['pineapple_pill_label'] ?? $shopCurrent['pineapple_pill_label'])),
                'chips_pill_label' => trim((string) ($in['chips_pill_label'] ?? $shopCurrent['chips_pill_label'])),
                'showing_label' => trim((string) ($in['showing_label'] ?? $shopCurrent['showing_label'])),
                'items_label' => trim((string) ($in['items_label'] ?? $shopCurrent['items_label'])),
                'search_placeholder' => trim((string) ($in['search_placeholder'] ?? $shopCurrent['search_placeholder'])),
                'in_stock_label' => trim((string) ($in['in_stock_label'] ?? $shopCurrent['in_stock_label'])),
                'no_sugar_label' => trim((string) ($in['no_sugar_label'] ?? $shopCurrent['no_sugar_label'])),
                'sort_label' => trim((string) ($in['sort_label'] ?? $shopCurrent['sort_label'])),
                'all_categories_label' => trim((string) ($in['all_categories_label'] ?? $shopCurrent['all_categories_label'])),
                'all_brands_label' => trim((string) ($in['all_brands_label'] ?? $shopCurrent['all_brands_label'])),
                'load_more_label' => trim((string) ($in['load_more_label'] ?? $shopCurrent['load_more_label'])),
                'empty_heading' => trim((string) ($in['empty_heading'] ?? $shopCurrent['empty_heading'])),
                'empty_description' => trim((string) ($in['empty_description'] ?? $shopCurrent['empty_description'])),
                'reset_filters_label' => trim((string) ($in['reset_filters_label'] ?? $shopCurrent['reset_filters_label'])),
                'select_portion_label' => trim((string) ($in['select_portion_label'] ?? $shopCurrent['select_portion_label'])),
                'total_price_label' => trim((string) ($in['total_price_label'] ?? $shopCurrent['total_price_label'])),
                'add_button_label' => trim((string) ($in['add_button_label'] ?? $shopCurrent['add_button_label'])),
                'out_of_stock_label' => trim((string) ($in['out_of_stock_label'] ?? $shopCurrent['out_of_stock_label'])),
            ]);

            if ($request->has('shop_badge_title')) {
                $badges = [];
                foreach ($request->input('shop_badge_title', []) as $idx => $title) {
                    $t = trim((string) $title);
                    if ($t === '') {
                        continue;
                    }
                    $tone = (string) ($request->input("shop_badge_tone.{$idx}") ?? 'green');
                    $badges[] = [
                        'title' => $t,
                        'subtitle' => trim((string) ($request->input("shop_badge_sub.{$idx}") ?? '')),
                        'tone' => in_array($tone, ['amber', 'green'], true) ? $tone : 'green',
                    ];
                }
                $shopNext['badges'] = $badges;
            }

            if (is_array($in['mid_banner'] ?? null)) {
                $mb = $in['mid_banner'];
                $hlRaw = trim((string) ($mb['highlights_csv'] ?? ''));
                $highlights = $hlRaw !== ''
                    ? array_values(array_filter(array_map('trim', explode(',', $hlRaw))))
                    : ($shopCurrent['mid_banner']['highlights'] ?? []);
                $shopNext['mid_banner'] = [
                    'enabled' => !empty($mb['enabled']),
                    'after_rows' => max(1, min(10, (int) ($mb['after_rows'] ?? 1))),
                    'pill' => trim((string) ($mb['pill'] ?? '')),
                    'heading' => trim((string) ($mb['heading'] ?? '')),
                    'description' => trim((string) ($mb['description'] ?? '')),
                    'highlights' => $highlights,
                    'conc_label' => trim((string) ($mb['conc_label'] ?? '')),
                    'raw_weight' => trim((string) ($mb['raw_weight'] ?? '')),
                    'raw_caption' => trim((string) ($mb['raw_caption'] ?? '')),
                    'dried_weight' => trim((string) ($mb['dried_weight'] ?? '')),
                    'dried_caption' => trim((string) ($mb['dried_caption'] ?? '')),
                    'footer_note' => trim((string) ($mb['footer_note'] ?? '')),
                ];
            }

            if (is_array($in['pledge'] ?? null)) {
                $pl = $in['pledge'];
                $pledgeItems = $shopCurrent['pledge']['items'] ?? [];
                if ($request->has('pledge_title')) {
                    $pledgeItems = [];
                    foreach ($request->input('pledge_title', []) as $idx => $title) {
                        $t = trim((string) $title);
                        if ($t !== '') {
                            $pledgeItems[] = [
                                'title' => $t,
                                'sub' => trim((string) ($request->input("pledge_sub.{$idx}") ?? '')),
                            ];
                        }
                    }
                }
                $shopNext['pledge'] = [
                    'enabled' => !empty($pl['enabled']),
                    'title' => trim((string) ($pl['title'] ?? '')),
                    'subtitle' => trim((string) ($pl['subtitle'] ?? '')),
                    'items' => $pledgeItems,
                ];
            }

            if (is_array($in['faq'] ?? null)) {
                $fq = $in['faq'];
                $shopNext['faq'] = [
                    'enabled' => !empty($fq['enabled']),
                    'eyebrow' => trim((string) ($fq['eyebrow'] ?? '')),
                    'heading_1' => trim((string) ($fq['heading_1'] ?? '')),
                    'heading_2' => trim((string) ($fq['heading_2'] ?? '')),
                    'subtitle' => trim((string) ($fq['subtitle'] ?? '')),
                ];
            }

            if (is_array($in['sidebar'] ?? null)) {
                $sb = $in['sidebar'];
                $pkgSizes = $shopCurrent['sidebar']['package_sizes'] ?? [];
                if ($request->has('sb_pkg_id')) {
                    $pkgSizes = [];
                    foreach ($request->input('sb_pkg_id', []) as $idx => $id) {
                        $pid = trim((string) $id);
                        $lbl = trim((string) ($request->input("sb_pkg_label.{$idx}") ?? ''));
                        if ($pid === '' && $lbl === '') {
                            continue;
                        }
                        $pid = $pid !== '' ? $pid : Str::slug($lbl);
                        $pkgSizes[] = [
                            'id' => $pid,
                            'label' => $lbl !== '' ? $lbl : $pid,
                            'badge' => trim((string) ($request->input("sb_pkg_badge.{$idx}") ?? $pid)),
                        ];
                    }
                }

                $focusList = $shopCurrent['sidebar']['health_focus'] ?? [];
                if ($request->has('sb_focus_label')) {
                    $focusList = [];
                    foreach ($request->input('sb_focus_label', []) as $idx => $lbl) {
                        $label = trim((string) $lbl);
                        if ($label === '') {
                            continue;
                        }
                        $fid = trim((string) ($request->input("sb_focus_id.{$idx}") ?? ''));
                        $focusList[] = [
                            'id' => $fid !== '' ? Str::slug($fid) : Str::slug($label),
                            'label' => $label,
                            'sub' => trim((string) ($request->input("sb_focus_sub.{$idx}") ?? '')),
                        ];
                    }
                }

                $regionsList = $shopCurrent['sidebar']['regions'] ?? [];
                if ($request->has('sb_region_label')) {
                    $regionsList = [];
                    foreach ($request->input('sb_region_label', []) as $idx => $lbl) {
                        $label = trim((string) $lbl);
                        if ($label === '') {
                            continue;
                        }
                        $rid = trim((string) ($request->input("sb_region_id.{$idx}") ?? ''));
                        $regionsList[] = [
                            'id' => $rid !== '' ? Str::slug($rid) : Str::slug($label),
                            'label' => $label,
                            'sub' => trim((string) ($request->input("sb_region_sub.{$idx}") ?? '')),
                        ];
                    }
                }

                $shopNext['sidebar'] = [
                    'enabled' => !empty($sb['enabled']),
                    'title' => trim((string) ($sb['title'] ?? 'Refine Harvest')),
                    'reset_label' => trim((string) ($sb['reset_label'] ?? 'Reset All')),
                    'mobile_drawer_title' => trim((string) ($sb['mobile_drawer_title'] ?? 'Filter & Refine')),
                    'package_enabled' => !empty($sb['package_enabled']),
                    'package_title' => trim((string) ($sb['package_title'] ?? 'Package Size')),
                    'package_sizes' => $pkgSizes,
                    'focus_enabled' => !empty($sb['focus_enabled']),
                    'focus_title' => trim((string) ($sb['focus_title'] ?? 'Health & Bioactive Focus')),
                    'health_focus' => $focusList,
                    'price_enabled' => !empty($sb['price_enabled']),
                    'price_title' => trim((string) ($sb['price_title'] ?? 'Price Range')),
                    'price_min' => max(0, (int) ($sb['price_min'] ?? 300)),
                    'price_step' => max(1, (int) ($sb['price_step'] ?? 20)),
                    'regions_enabled' => !empty($sb['regions_enabled']),
                    'regions_title' => trim((string) ($sb['regions_title'] ?? 'Orchard Harvest Region')),
                    'regions' => $regionsList,
                    'lab_enabled' => !empty($sb['lab_enabled']),
                    'lab_title' => trim((string) ($sb['lab_title'] ?? 'Lab-Tested Purity')),
                    'lab_description' => trim((string) ($sb['lab_description'] ?? '')),
                ];
            }

            $this->settings->set('pages.shop', $shopNext, 'pages', false, true);
        }

        // 2. Product Detail Page
        if ($request->has('product_detail') && is_array($request->input('product_detail'))) {
            $pdCurrent = $this->settings->getMerged('pages.product_detail');
            $in = $request->input('product_detail');
            $pdNext = $pdCurrent;
            foreach ($pdCurrent as $key => $val) {
                if (is_bool($val)) {
                    $pdNext[$key] = !empty($in[$key]);
                } elseif (is_string($val) && array_key_exists($key, $in)) {
                    $pdNext[$key] = trim((string) $in[$key]);
                }
            }
            if ($request->has('pd_guarantee_title')) {
                $guarantees = [];
                foreach ($request->input('pd_guarantee_title', []) as $idx => $t) {
                    $title = trim((string) $t);
                    if ($title !== '') {
                        $guarantees[] = [
                            'title' => $title,
                            'subtitle' => trim((string) ($request->input("pd_guarantee_sub.{$idx}") ?? '')),
                            'desktopSubtitle' => trim((string) ($request->input("pd_guarantee_dsub.{$idx}") ?? '')),
                        ];
                    }
                }
                if (!empty($guarantees)) {
                    $pdNext['guarantees'] = $guarantees;
                }
            }
            $this->settings->set('pages.product_detail', $pdNext, 'pages', false, true);
        }

        // 3. Cart Page
        if ($request->has('cart') && is_array($request->input('cart'))) {
            $cartCurrent = $this->settings->getMerged('pages.cart');
            $in = $request->input('cart');
            $cartNext = $cartCurrent;
            foreach ($cartCurrent as $key => $val) {
                if (is_bool($val)) {
                    $cartNext[$key] = !empty($in[$key]);
                } elseif (is_int($val) && array_key_exists($key, $in)) {
                    $cartNext[$key] = max(0, (int) $in[$key]);
                } elseif (is_string($val) && array_key_exists($key, $in)) {
                    $cartNext[$key] = trim((string) $in[$key]);
                }
            }
            if ($request->has('cart_journey_title')) {
                $jCards = [];
                foreach ($request->input('cart_journey_title', []) as $idx => $t) {
                    $title = trim((string) $t);
                    if ($title !== '') {
                        $jCards[] = [
                            'icon' => trim((string) ($request->input("cart_journey_icon.{$idx}") ?? '🌿')),
                            'title' => $title,
                            'description' => trim((string) ($request->input("cart_journey_desc.{$idx}") ?? '')),
                            'mobileSubtitle' => trim((string) ($request->input("cart_journey_msub.{$idx}") ?? '')),
                        ];
                    }
                }
                if (!empty($jCards)) {
                    $cartNext['journey_cards'] = $jCards;
                }
            }
            if ($request->has('cart_why_title')) {
                $wCards = [];
                foreach ($request->input('cart_why_title', []) as $idx => $t) {
                    $title = trim((string) $t);
                    if ($title !== '') {
                        $href = trim((string) ($request->input("cart_why_href.{$idx}") ?? ''));
                        $wCards[] = [
                            'icon' => trim((string) ($request->input("cart_why_icon.{$idx}") ?? '✓')),
                            'title' => $title,
                            'description' => trim((string) ($request->input("cart_why_desc.{$idx}") ?? '')),
                            'ctaLabel' => trim((string) ($request->input("cart_why_cta.{$idx}") ?? '')),
                            'ctaHref' => $href !== '' ? HtmlSanitizer::sanitizeHref($href, '') : '',
                        ];
                    }
                }
                if (!empty($wCards)) {
                    $cartNext['why_cards'] = $wCards;
                }
            }
            $this->settings->set('pages.cart', $cartNext, 'pages', false, true);
        }

        // 4. Checkout Page
        if ($request->has('checkout') && is_array($request->input('checkout'))) {
            $coCurrent = $this->settings->getMerged('pages.checkout');
            $in = $request->input('checkout');
            $coNext = $coCurrent;
            foreach ($coCurrent as $key => $val) {
                if (is_bool($val)) {
                    $coNext[$key] = !empty($in[$key]);
                } elseif (is_string($val) && array_key_exists($key, $in)) {
                    $coNext[$key] = trim((string) $in[$key]);
                }
            }
            $this->settings->set('pages.checkout', $coNext, 'pages', false, true);
        }

        // 5. Track Order / Login / Signup / CMS Bottom CTAs
        if ($request->has('other') && is_array($request->input('other'))) {
            $otCurrent = $this->settings->getMerged('pages.other');
            $in = $request->input('other');
            $otNext = $otCurrent;
            foreach ($otCurrent as $key => $val) {
                if (is_bool($val)) {
                    $otNext[$key] = !empty($in[$key]);
                } elseif (str_ends_with($key, '_href') && array_key_exists($key, $in)) {
                    $otNext[$key] = HtmlSanitizer::sanitizeHref((string) $in[$key], (string) $val);
                } elseif (is_string($val) && array_key_exists($key, $in)) {
                    $otNext[$key] = trim((string) $in[$key]);
                }
            }
            $this->settings->set('pages.other', $otNext, 'pages', false, true);
        }

        return redirect()
            ->route('admin.appearance.storefront', ['tab' => $tab])
            ->with('success', 'Storefront page layout, grid, sidebar & text settings saved live!');
    }
}
