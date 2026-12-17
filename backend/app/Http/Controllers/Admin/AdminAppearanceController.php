<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CmsPage;
use App\Services\HtmlSanitizer;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $topbar = $this->settings->get('header.topbar', []);
        $navbar = $this->settings->get('header.navbar', []);
        $footer = $this->settings->get('footer.config', []);
        $cmsPages = CmsPage::where('is_active', true)->orderBy('title')->get();
        $categories = Category::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.appearance-header-footer', compact('topbar', 'navbar', 'footer', 'cmsPages', 'categories'));
    }

    public function saveHeaderFooter(Request $request): RedirectResponse
    {
        $request->validate([
            'logo_file' => ['nullable', 'image', 'max:3072'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,ico,webp,jpg,jpeg', 'max:1024'],
        ]);

        $existingNav = $this->settings->get('header.navbar', []);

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

        $navLabels = $request->input('nav_label', []);
        $navHrefs = $request->input('nav_href', []);
        $navItems = [];
        foreach ($navLabels as $idx => $label) {
            $lbl = trim((string) $label);
            $href = HtmlSanitizer::sanitizeHref((string) ($navHrefs[$idx] ?? ''), '');
            if ($lbl !== '' && $href !== '') {
                $navItems[] = ['label' => $lbl, 'href' => $href];
            }
        }

        $this->settings->set('header.navbar', [
            'brand_name' => trim((string) $request->input('navbar.brand_name', 'Dry Munch')),
            'brand_subtitle' => trim((string) $request->input('navbar.brand_subtitle', 'PURE BENGAL HARVEST')),
            'logo_url' => $logoUrl,
            'favicon_url' => $faviconUrl,
            'guarantee_badge' => trim((string) $request->input('navbar.guarantee_badge', '100% Preservative Free Guarantee')),
            'search_placeholder' => trim((string) $request->input('navbar.search_placeholder', 'Search freeze-dried mango, guava, banana, superfoods...')),
            'help_orders_label' => trim((string) $request->input('navbar.help_orders_label', 'Help & Orders')),
            'nav_items' => $navItems,
        ], 'header', false, true);

        $badgesRaw = trim((string) $request->input('footer.badges_csv', 'BSTI Certified, 100% Halal Verified'));
        $badges = array_values(array_filter(array_map('trim', explode(',', $badgesRaw))));

        $paymentsRaw = trim((string) $request->input('footer.payment_methods_csv', 'Cash on Delivery, bKash, Nagad, SSLCommerz'));
        $payments = array_values(array_filter(array_map('trim', explode(',', $paymentsRaw))));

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

        $this->settings->set('footer.config', [
            'brand_description' => trim((string) $request->input('footer.brand_description', '')),
            'badges' => $badges,
            'office_name' => trim((string) $request->input('footer.office_name', 'Dry Munch Ltd.')),
            'address_line_1' => trim((string) $request->input('footer.address_line_1', '')),
            'address_line_2' => trim((string) $request->input('footer.address_line_2', '')),
            'email' => trim((string) $request->input('footer.email', '')),
            'phone' => trim((string) $request->input('footer.phone', '')),
            'dispatch_dhaka_title' => trim((string) $request->input('footer.dispatch_dhaka_title', '')),
            'dispatch_dhaka_text' => trim((string) $request->input('footer.dispatch_dhaka_text', '')),
            'dispatch_outside_title' => trim((string) $request->input('footer.dispatch_outside_title', '')),
            'dispatch_outside_text' => trim((string) $request->input('footer.dispatch_outside_text', '')),
            'payment_methods' => $payments,
            'copyright' => trim((string) $request->input('footer.copyright', '')),
            'legal_links' => $legalLinks,
        ], 'footer', false, true);

        return back()->with('success', 'Header & Footer builder settings saved.');
    }

    public function sections(): View
    {
        $sections = $this->settings->get('sections.home', SiteSettingService::defaults()['sections.home']['value']);

        return view('admin.appearance-sections', compact('sections'));
    }

    public function saveSections(Request $request): RedirectResponse
    {
        $defaults = SiteSettingService::defaults()['sections.home']['value'];
        $input = $request->input('sections', []);
        $saved = [];

        foreach ($defaults as $sectionKey => $defaultFields) {
            $sectionInput = is_array($input[$sectionKey] ?? null) ? $input[$sectionKey] : [];
            $entry = [];
            foreach ($defaultFields as $field => $defVal) {
                if ($field === 'enabled') {
                    $entry['enabled'] = !empty($sectionInput['enabled']);
                } elseif (str_ends_with($field, '_href')) {
                    $entry[$field] = HtmlSanitizer::sanitizeHref((string) ($sectionInput[$field] ?? $defVal), (string) $defVal);
                } else {
                    $entry[$field] = trim((string) ($sectionInput[$field] ?? $defVal));
                }
            }
            $saved[$sectionKey] = $entry;
        }

        $this->settings->set('sections.home', $saved, 'sections', false, true);

        return back()->with('success', 'Homepage sections visibility & copy saved.');
    }
}
