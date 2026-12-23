<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Models\Faq;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStoreManagementController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function pixels(): View
    {
        $pixels = $this->settings->get('pixels.public', []);
        $capi = $this->settings->getMaskedForAdmin('pixels.meta_capi', ['access_token']);

        return view('admin.marketing-pixels', compact('pixels', 'capi'));
    }

    public function savePixels(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meta_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^$|^\d{5,25}$/'],
            'gtm_id' => ['nullable', 'string', 'max:30', 'regex:/^$|^GTM-[A-Z0-9]{4,20}$/i'],
            'ga4_id' => ['nullable', 'string', 'max:30', 'regex:/^$|^G-[A-Z0-9]{4,20}$/i'],
            'tiktok_pixel_id' => ['nullable', 'string', 'max:40', 'regex:/^$|^[A-Za-z0-9_-]{4,40}$/'],
            'clarity_id' => ['nullable', 'string', 'max:40', 'regex:/^$|^[A-Za-z0-9_-]{4,40}$/'],
            'meta_domain_verification' => ['nullable', 'string', 'max:120'],
            'capi_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^$|^\d{5,25}$/'],
            'capi_access_token' => ['nullable', 'string', 'max:500'],
            'capi_test_event_code' => ['nullable', 'string', 'max:60'],
        ]);

        $public = [
            'enabled' => $request->boolean('enabled'),
            'meta_pixel_id' => trim((string) ($validated['meta_pixel_id'] ?? '')),
            'gtm_id' => strtoupper(trim((string) ($validated['gtm_id'] ?? ''))),
            'ga4_id' => strtoupper(trim((string) ($validated['ga4_id'] ?? ''))),
            'tiktok_pixel_id' => trim((string) ($validated['tiktok_pixel_id'] ?? '')),
            'clarity_id' => trim((string) ($validated['clarity_id'] ?? '')),
            'meta_domain_verification' => trim((string) ($validated['meta_domain_verification'] ?? '')),
        ];

        $this->settings->set('pixels.public', $public, 'pixels', false, true);

        $capi = [
            'enabled' => $request->boolean('capi_enabled'),
            'pixel_id' => trim((string) (($validated['capi_pixel_id'] ?? '') ?: $public['meta_pixel_id'])),
            'access_token' => trim((string) ($validated['capi_access_token'] ?? '')),
            'test_event_code' => trim((string) ($validated['capi_test_event_code'] ?? '')),
        ];

        $this->settings->set('pixels.meta_capi', $capi, 'pixels', true, false, ['access_token']);

        return back()->with('success', 'Marketing pixels & Meta CAPI settings saved.');
    }

    public function seo(): View
    {
        $seo = $this->settings->get('seo.config', []);

        return view('admin.seo', compact('seo'));
    }

    public function saveSeo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_title' => ['required', 'string', 'max:160'],
            'title_template' => ['required', 'string', 'max:160'],
            'meta_description' => ['required', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:400'],
            'canonical_base_url' => ['required', 'url', 'max:255'],
            'og_image_url' => ['nullable', 'string', 'max:400'],
            'google_site_verification' => ['nullable', 'string', 'max:200'],
            'bing_site_verification' => ['nullable', 'string', 'max:200'],
            'organization_name' => ['required', 'string', 'max:120'],
            'organization_phone' => ['nullable', 'string', 'max:60'],
            'organization_email' => ['nullable', 'email', 'max:120'],
        ]);

        $validated['robots_index'] = $request->boolean('robots_index');

        $this->settings->set('seo.config', $validated, 'seo', false, true);

        return back()->with('success', 'Global SEO & structured metadata updated.');
    }

    public function pages(): View
    {
        $pages = CmsPage::orderBy('id')->get();
        $navbar = $this->settings->get('header.navbar', []);
        $menuHrefs = $this->collectMenuHrefs($navbar['nav_items'] ?? []);

        return view('admin.pages', compact('pages', 'menuHrefs'));
    }

    public function pageCreate(): View
    {
        $page = null;
        $inMenu = false;

        return view('admin.page-form', compact('page', 'inMenu'));
    }

    public function pageEdit(int $id): View
    {
        $page = CmsPage::findOrFail($id);
        $navbar = $this->settings->get('header.navbar', []);
        $inMenu = in_array('/' . $page->slug, $this->collectMenuHrefs($navbar['nav_items'] ?? []), true);

        return view('admin.page-form', compact('page', 'inMenu'));
    }

    private function collectMenuHrefs(mixed $navItems): array
    {
        $hrefs = [];
        if (!is_array($navItems)) {
            return $hrefs;
        }
        foreach ($navItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!empty($item['href'])) {
                $hrefs[] = (string) $item['href'];
            }
            if (!empty($item['children']) && is_array($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (is_array($child) && !empty($child['href'])) {
                        $hrefs[] = (string) $child['href'];
                    }
                }
            }
        }
        return $hrefs;
    }

    public function pageStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:120'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'content_html' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'add_to_menu' => ['nullable', 'boolean'],
            'menu_label' => ['nullable', 'string', 'max:80'],
        ]);

        $base = Str::slug(($validated['slug'] ?? '') ?: $validated['title']) ?: 'page';
        $slug = $base;
        $counter = 2;
        while (CmsPage::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        $page = CmsPage::create([
            'slug' => $slug,
            'title' => $validated['title'],
            'eyebrow' => $validated['eyebrow'] ?? null,
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'content_html' => HtmlSanitizer::sanitize($validated['content_html'] ?? ''),
            'meta_title' => $validated['meta_title'] ?? $validated['title'],
            'meta_description' => $validated['meta_description'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        if ($request->boolean('add_to_menu')) {
            $this->syncPageInHeaderMenu($page, true, $validated['menu_label'] ?? null);
        }

        return redirect()->route('admin.pages')->with('success', "CMS page \"/{$slug}\" created.");
    }

    public function pageUpdate(Request $request, int $id): RedirectResponse
    {
        $page = CmsPage::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'content_html' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
            'add_to_menu' => ['nullable', 'boolean'],
            'menu_label' => ['nullable', 'string', 'max:80'],
        ]);

        $page->update([
            'title' => $validated['title'],
            'eyebrow' => $validated['eyebrow'] ?? null,
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'content_html' => HtmlSanitizer::sanitize($validated['content_html'] ?? ''),
            'meta_title' => $validated['meta_title'] ?? $validated['title'],
            'meta_description' => $validated['meta_description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->has('add_to_menu')) {
            $this->syncPageInHeaderMenu($page, $request->boolean('add_to_menu'), $validated['menu_label'] ?? null);
        }

        return redirect()->route('admin.pages')->with('success', "CMS page \"/{$page->slug}\" updated.");
    }

    private function syncPageInHeaderMenu(CmsPage $page, bool $shouldInclude, ?string $customLabel = null): void
    {
        $navbar = $this->settings->get('header.navbar', []);
        $items = is_array($navbar['nav_items'] ?? null) ? $navbar['nav_items'] : [];
        $targetHref = '/' . $page->slug;

        if ($shouldInclude) {
            $exists = collect($items)->contains(fn ($i) => ($i['href'] ?? '') === $targetHref);
            if (!$exists) {
                $items[] = [
                    'label' => trim((string) $customLabel) ?: Str::limit($page->title, 26, ''),
                    'href' => $targetHref,
                ];
            }
        } else {
            $items = array_values(array_filter($items, fn ($i) => ($i['href'] ?? '') !== $targetHref));
        }

        $navbar['nav_items'] = $items;
        $this->settings->set('header.navbar', $navbar, 'header', false, true);
    }

    public function pageDestroy(int $id): RedirectResponse
    {
        $page = CmsPage::findOrFail($id);
        $slug = $page->slug;
        $page->delete();

        return back()->with('success', "CMS page \"/{$slug}\" deleted.");
    }

    public function pageShow(int $id): View
    {
        $page = CmsPage::findOrFail($id);
        $navbar = $this->settings->get('header.navbar', []);
        $inMenu = collect($navbar['nav_items'] ?? [])->contains(
            fn ($item) => ($item['href'] ?? '') === '/' . $page->slug
        );

        return view('admin.page-show', compact('page', 'inMenu'));
    }

    public function pagesBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:cms_pages,id'],
            'bulk_action' => ['required', 'in:publish,draft,delete'],
        ]);

        if ($validated['bulk_action'] === 'delete') {
            $count = CmsPage::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', "Deleted {$count} CMS page(s).");
        }

        $active = $validated['bulk_action'] === 'publish';
        $count = CmsPage::whereIn('id', $validated['ids'])->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} CMS page(s).");
    }

    public function faqs(): View
    {
        $faqs = Faq::orderBy('sort_order')->orderBy('id')->get();
        $shopFaq = $this->settings->getMerged('pages.shop')['faq'] ?? [];

        return view('admin.faqs', compact('faqs', 'shopFaq'));
    }

    public function faqStore(Request $request): RedirectResponse
    {
        if ($request->input('_action') === 'save_header') {
            $shop = $this->settings->getMerged('pages.shop');
            $shop['faq'] = [
                'enabled' => $request->boolean('faq_enabled'),
                'eyebrow' => trim((string) $request->input('faq_eyebrow', $shop['faq']['eyebrow'] ?? '')),
                'heading_1' => trim((string) $request->input('faq_heading_1', $shop['faq']['heading_1'] ?? '')),
                'heading_2' => trim((string) $request->input('faq_heading_2', $shop['faq']['heading_2'] ?? '')),
                'subtitle' => trim((string) $request->input('faq_subtitle', $shop['faq']['subtitle'] ?? '')),
            ];
            $this->settings->set('pages.shop', $shop, 'pages', false, true);

            return back()->with('success', 'FAQ section heading & visibility updated.');
        }

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $baseSlug = Str::slug(Str::limit($validated['question'], 60, '')) ?: 'faq';
        $slug = $baseSlug;
        $counter = 2;
        while (Faq::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        Faq::create([
            'slug' => $slug,
            'question' => trim($validated['question']),
            'answer' => trim($validated['answer']),
            'sort_order' => (int) ($validated['sort_order'] ?? (Faq::max('sort_order') + 1)),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'FAQ added successfully.');
    }

    public function faqUpdate(Request $request, int $id): RedirectResponse
    {
        $faq = Faq::findOrFail($id);
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $faq->update([
            'question' => trim($validated['question']),
            'answer' => trim($validated['answer']),
            'sort_order' => (int) ($validated['sort_order'] ?? $faq->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'FAQ updated successfully.');
    }

    public function faqDestroy(int $id): RedirectResponse
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();

        return back()->with('success', 'FAQ deleted.');
    }

    public function faqsBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:faqs,id'],
            'bulk_action' => ['required', 'in:activate,deactivate,delete'],
        ]);

        if ($validated['bulk_action'] === 'delete') {
            $count = Faq::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', "Deleted {$count} FAQ(s).");
        }

        $active = $validated['bulk_action'] === 'activate';
        $count = Faq::whereIn('id', $validated['ids'])->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} FAQ(s).");
    }

    public function customers(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));

        $customers = Order::query()
            ->select(
                'customer_phone',
                DB::raw('MAX(customer_first_name) as first_name'),
                DB::raw('MAX(customer_last_name) as last_name'),
                DB::raw('MAX(customer_email) as email'),
                DB::raw('MAX(shipping_district) as district'),
                DB::raw('COUNT(*) as orders_count'),
                DB::raw("SUM(CASE WHEN order_status != 'cancelled' THEN total_payable_bdt ELSE 0 END) as total_spent_bdt"),
                DB::raw('MAX(created_at) as last_order_at')
            )
            ->when($search !== '', function ($q) use ($search) {
                $q->where('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_first_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            })
            ->groupBy('customer_phone')
            ->orderByDesc('total_spent_bdt')
            ->paginate(25)
            ->withQueryString();

        $registeredCount = User::where('role', 'customer')->count();

        return view('admin.customers', compact('customers', 'registeredCount', 'search'));
    }

    public function reports(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $validated['from'] ?? now()->subDays(30)->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        $baseOrders = Order::query()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        $summary = [
            'gross_revenue' => (int) (clone $baseOrders)->where('order_status', '!=', 'cancelled')->sum('total_payable_bdt'),
            'paid_revenue' => (int) (clone $baseOrders)->where('payment_status', 'paid')->where('order_status', '!=', 'cancelled')->sum('total_payable_bdt'),
            'orders_count' => (clone $baseOrders)->count(),
            'delivered_count' => (clone $baseOrders)->where('order_status', 'delivered')->count(),
            'cancelled_count' => (clone $baseOrders)->where('order_status', 'cancelled')->count(),
        ];
        $summary['avg_order_value'] = $summary['orders_count'] > 0
            ? (int) round($summary['gross_revenue'] / max(1, $summary['orders_count'] - $summary['cancelled_count']))
            : 0;

        $statusBreakdown = (clone $baseOrders)
            ->select('order_status', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(total_payable_bdt) as total_bdt'))
            ->groupBy('order_status')
            ->get();

        $topProducts = OrderItem::query()
            ->whereHas('order', fn ($q) => $q->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->where('order_status', '!=', 'cancelled'))
            ->select('title_snapshot', DB::raw('SUM(quantity) as units_sold'), DB::raw('SUM(line_total_bdt) as revenue_bdt'))
            ->groupBy('title_snapshot')
            ->orderByDesc('revenue_bdt')
            ->take(10)
            ->get();

        return view('admin.reports', compact('from', 'to', 'summary', 'statusBreakdown', 'topProducts'));
    }

    public function exportOrdersCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = $validated['from'] ?? now()->subDays(30)->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        $orders = Order::whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->latest('id')
            ->get();

        $filename = "drymunch-orders-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Order Ref', 'Date', 'Customer Name', 'Phone', 'Zone', 'District', 'Subtotal BDT', 'Discount BDT', 'Shipping BDT', 'VAT BDT', 'Total Payable BDT', 'Payment Method', 'Payment Status', 'Order Status', 'Courier', 'Tracking Code']);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    HtmlSanitizer::neutralizeCsvCell($order->order_ref),
                    $order->created_at?->toDateTimeString(),
                    HtmlSanitizer::neutralizeCsvCell(trim("{$order->customer_first_name} {$order->customer_last_name}")),
                    HtmlSanitizer::neutralizeCsvCell($order->customer_phone),
                    HtmlSanitizer::neutralizeCsvCell($order->delivery_zone),
                    HtmlSanitizer::neutralizeCsvCell($order->shipping_district),
                    $order->subtotal_bdt,
                    $order->discount_bdt,
                    $order->shipping_fee_bdt,
                    (int) ($order->tax_bdt ?? 0),
                    $order->total_payable_bdt,
                    HtmlSanitizer::neutralizeCsvCell($order->payment_method),
                    HtmlSanitizer::neutralizeCsvCell($order->payment_status),
                    HtmlSanitizer::neutralizeCsvCell($order->order_status),
                    HtmlSanitizer::neutralizeCsvCell($order->courier_provider ?: ''),
                    HtmlSanitizer::neutralizeCsvCell($order->tracking_code ?: ''),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
