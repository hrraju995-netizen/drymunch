<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CourierService;
use App\Services\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class AdminPanelController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $canOrders = $user ? $user->hasAdminPermission('orders.manage') : false;
        $canProducts = $user ? $user->hasAdminPermission('products.manage') : false;

        $stats = [
            'total_revenue' => $canOrders ? (int) Order::where('order_status', '!=', 'cancelled')->sum('total_payable_bdt') : 0,
            'paid_revenue' => $canOrders ? (int) Order::where('payment_status', 'paid')->where('order_status', '!=', 'cancelled')->sum('total_payable_bdt') : 0,
            'total_orders' => $canOrders ? Order::count() : 0,
            'pending_orders' => $canOrders ? Order::where('order_status', 'pending')->count() : 0,
            'total_customers' => ($user && $user->hasAdminPermission('customers.manage')) ? User::where('role', 'customer')->count() : 0,
            'active_products' => $canProducts ? Product::where('is_active', true)->count() : 0,
        ];

        $lowStockVariants = $canProducts
            ? ProductVariant::with('product:id,title,slug')
                ->where('stock_qty', '<=', 20)
                ->orderBy('stock_qty')
                ->get()
            : collect();

        $recentOrders = $canOrders ? Order::latest('id')->take(10)->get() : collect();

        return view('admin.dashboard', compact('stats', 'lowStockVariants', 'recentOrders', 'canOrders', 'canProducts'));
    }

    public function orders(Request $request): View
    {
        $query = Order::with(['items.product:id,title,slug,image_url'])->latest('id');

        if ($request->filled('order_status')) {
            $query->where('order_status', $request->input('order_status'));
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('order_ref', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%")
                    ->orWhere('customer_first_name', 'like', "%{$q}%");
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.orders', compact('orders'));
    }

    public function orderShow(int $id): View
    {
        $order = Order::with(['items.product:id,title,slug,image_url', 'payments'])->findOrFail($id);

        return view('admin.order-show', compact('order'));
    }

    public function ordersBulk(Request $request, CourierService $courier): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', 'in:dispatch_courier,update_status,update_payment,delete'],
            'courier_provider' => ['nullable', 'in:pathao,steadfast,redx,ecofleet'],
            'order_status' => ['nullable', 'in:pending,confirmed,packed,shipped,delivered,cancelled'],
            'payment_status' => ['nullable', 'in:unpaid,pending,paid,failed,refunded'],
        ]);

        $orders = Order::whereIn('id', $validated['ids'])->get();
        $action = $validated['bulk_action'];

        if ($action === 'dispatch_courier') {
            $provider = $validated['courier_provider'] ?? 'steadfast';
            $dispatched = 0;
            $errors = [];
            foreach ($orders as $order) {
                if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
                    continue;
                }
                try {
                    $dispatch = $courier->dispatch($order, $provider);
                    $order->update([
                        'courier_provider' => $dispatch['provider'],
                        'tracking_code' => $dispatch['tracking_code'],
                        'order_status' => 'shipped',
                    ]);
                    $dispatched++;
                } catch (Throwable $e) {
                    $errors[] = "{$order->order_ref}: {$e->getMessage()}";
                }
            }

            if ($dispatched === 0 && !empty($errors)) {
                return back()->with('error', $errors[0]);
            }

            return back()->with('success', "Dispatched {$dispatched} order(s) to " . ucfirst($provider) . '.');
        }

        if ($action === 'update_status') {
            $status = $validated['order_status'] ?? 'confirmed';
            DB::transaction(function () use ($validated, $status) {
                $lockedOrders = Order::whereIn('id', $validated['ids'])->lockForUpdate()->get();
                foreach ($lockedOrders as $ord) {
                    if ($status === 'cancelled' && $ord->order_status !== 'cancelled') {
                        $ord->restoreStock();
                    }
                    $ord->update(['order_status' => $status]);
                }
            });

            return back()->with('success', "Updated status to \"{$status}\" for " . count($validated['ids']) . ' order(s).');
        }

        if ($action === 'update_payment') {
            $pStatus = $validated['payment_status'] ?? 'paid';
            Order::whereIn('id', $validated['ids'])->update(['payment_status' => $pStatus]);

            return back()->with('success', "Updated payment status to \"{$pStatus}\" for " . count($validated['ids']) . ' order(s).');
        }

        $deleted = DB::transaction(function () use ($validated) {
            $lockedOrders = Order::whereIn('id', $validated['ids'])->lockForUpdate()->get();
            foreach ($lockedOrders as $ord) {
                if ($ord->order_status !== 'cancelled') {
                    $ord->restoreStock();
                }
                $ord->delete();
            }
            return $lockedOrders->count();
        });

        return back()->with('success', "Deleted {$deleted} order(s).");
    }

    public function orderUpdateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'order_status' => ['required', 'in:pending,confirmed,packed,shipped,delivered,cancelled'],
            'payment_status' => ['required', 'in:unpaid,pending,paid,failed,refunded'],
        ]);

        $order = DB::transaction(function () use ($id, $validated) {
            $order = Order::lockForUpdate()->findOrFail($id);
            if ($validated['order_status'] === 'cancelled' && $order->order_status !== 'cancelled') {
                $order->restoreStock();
            }
            $order->update($validated);
            return $order->fresh();
        });

        return back()->with('success', "Order {$order->order_ref} updated.");
    }

    public function orderDispatchCourier(Request $request, int $id, CourierService $courier): RedirectResponse
    {
        $order = Order::findOrFail($id);

        if (in_array($order->order_status, ['cancelled', 'delivered'], true)) {
            return back()->with('error', "Cannot dispatch a {$order->order_status} order.");
        }

        $validated = $request->validate([
            'provider' => ['required', 'in:pathao,steadfast,redx,ecofleet'],
        ]);

        try {
            $dispatch = $courier->dispatch($order, $validated['provider']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $order->update([
            'courier_provider' => $dispatch['provider'],
            'tracking_code' => $dispatch['tracking_code'],
            'order_status' => 'shipped',
        ]);

        return back()->with('success', "Dispatched via {$dispatch['provider']} (Tracking: {$dispatch['tracking_code']}).");
    }

    public function products(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $categoryFilter = $request->input('category_id');
        $stockFilter = $request->input('stock');

        $query = Product::with([
            'variants' => fn ($q) => $q->orderBy('weight_label'),
            'category:id,name',
            'subcategory:id,name',
            'brand:id,name',
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('batch_code', 'like', "%{$search}%");
                });
            })
            ->when($categoryFilter, fn ($q) => $q->where('category_id', (int) $categoryFilter))
            ->when($stockFilter, fn ($q) => $q->where('stock_status', $stockFilter))
            ->orderBy('popularity_index')
            ->orderBy('id');

        $products = $query->get();

        $productStats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'low_stock' => Product::where('stock_status', 'Limited Harvest')->count(),
            'out_of_stock' => Product::where('stock_status', 'Out of Stock')->count(),
        ];

        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $subCategories = Category::whereNotNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products', compact(
            'products',
            'productStats',
            'rootCategories',
            'subCategories',
            'brands',
            'search',
            'categoryFilter',
            'stockFilter'
        ));
    }

    public function productCreate(): View
    {
        $product = null;
        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $subCategories = Category::whereNotNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $sidebarCfg = app(\App\Services\SiteSettingService::class)->getMerged('pages.shop')['sidebar'] ?? [];

        return view('admin.product-form', compact('product', 'rootCategories', 'subCategories', 'brands', 'sidebarCfg'));
    }

    public function productStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'origin_tag' => ['nullable', 'string', 'max:100'],
            'sub_origin' => ['nullable', 'string', 'max:100'],
            'top_pill' => ['nullable', 'string', 'max:100'],
            'top_badge' => ['nullable', 'string', 'max:60'],
            'metrics_csv' => ['nullable', 'string', 'max:400'],
            'focus_ids' => ['nullable', 'array'],
            'focus_ids.*' => ['string', 'max:60'],
            'location_pill' => ['nullable', 'string', 'max:140'],
            'batch_code' => ['nullable', 'string', 'max:100'],
            'region_id' => ['nullable', 'string', 'max:60'],
            'category_type' => ['nullable', 'in:fruit,mango,pineapple,chips'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'short_description' => ['nullable', 'string'],
            'full_description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_sugar_free' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'og_image_url' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'gallery_items' => ['nullable', 'array', 'max:20'],
            'gallery_items.*.id' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.tabLabel' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.caption' => ['nullable', 'string', 'max:180'],
            'gallery_items.*.image' => ['nullable', 'string', 'max:500'],
            'gallery_items.*.file' => ['nullable', 'image', 'max:4096'],
            'gallery_files' => ['nullable', 'array', 'max:20'],
            'gallery_files.*' => ['image', 'max:4096'],
            'price_250g' => ['nullable', 'integer', 'min:1'],
            'stock_250g' => ['nullable', 'integer', 'min:0'],
            'price_500g' => ['nullable', 'integer', 'min:1'],
            'stock_500g' => ['nullable', 'integer', 'min:0'],
            'variants' => ['nullable', 'array'],
            'variants.*.weight_label' => ['required_with:variants', 'string', 'max:40'],
            'variants.*.title' => ['nullable', 'string', 'max:80'],
            'variants.*.subtitle' => ['nullable', 'string', 'max:80'],
            'variants.*.sku' => ['nullable', 'string', 'max:60'],
            'variants.*.price_bdt' => ['required_with:variants', 'integer', 'min:1'],
            'variants.*.compare_at_price_bdt' => ['nullable', 'integer', 'min:1'],
            'variants.*.stock_qty' => ['required_with:variants', 'integer', 'min:0'],
        ]);

        $baseSlug = Str::slug($validated['title']) ?: 'product';
        $slug = $baseSlug;
        $counter = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $imageUrl = HtmlSanitizer::sanitizeImageSrc(trim((string) ($validated['image_url'] ?? ''))) ?: '/images/products/product-1.png';
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $galleryItems = $this->resolveGalleryItemsFromRequest($request);

        $variantsInput = $this->resolveVariantRowsFromRequest($request, $validated);
        $totalStock = array_sum(array_column($variantsInput, 'stock_qty'));

        $originTag = strtoupper(trim((string) ($validated['origin_tag'] ?? '')) ?: 'PURE BENGAL HARVEST');
        $regionId = trim((string) ($validated['region_id'] ?? '')) ?: 'rajshahi';
        $categoryType = trim((string) ($validated['category_type'] ?? '')) ?: 'fruit';
        $fullDesc = HtmlSanitizer::sanitize(trim((string) ($validated['full_description'] ?? '')));
        $shortDesc = trim((string) ($validated['short_description'] ?? ''));
        if ($shortDesc === '') {
            $shortDesc = $fullDesc !== ''
                ? Str::limit(strip_tags($fullDesc), 220)
                : "{$validated['title']} — 100% pure sub-zero freeze-dried harvest with zero added sugar.";
        }
        if ($fullDesc === '') {
            $fullDesc = $shortDesc;
        }

        // Deduplicate variant weight labels & SKUs to avoid unique constraint 500s
        $seenWeights = [];
        $dedupedVariants = [];
        foreach ($variantsInput as $row) {
            $wKey = strtolower($row['weight_label']);
            if (isset($seenWeights[$wKey])) {
                return back()->withInput()->withErrors(['variants' => "Duplicate variant weight \"{$row['weight_label']}\"."]);
            }
            $seenWeights[$wKey] = true;
            if (!empty($row['sku']) && ProductVariant::where('sku', $row['sku'])->exists()) {
                return back()->withInput()->withErrors(['variants' => "SKU \"{$row['sku']}\" already exists."]);
            }
            $dedupedVariants[] = $row;
        }
        $variantsInput = $dedupedVariants;

        $createdProduct = DB::transaction(function () use ($request, $validated, $slug, $imageUrl, $galleryItems, $variantsInput, $totalStock, $originTag, $regionId, $categoryType, $shortDesc, $fullDesc) {
            $product = Product::create([
                'slug' => $slug,
                'title' => $validated['title'],
                'origin_tag' => $originTag,
                'sub_origin' => ($validated['sub_origin'] ?? null) ?: $originTag,
                'top_pill' => trim((string) ($validated['top_pill'] ?? '')) ?: $originTag,
                'top_badge' => trim((string) ($validated['top_badge'] ?? '')) ?: null,
                'location_pill' => ($validated['location_pill'] ?? null) ?: ucfirst($regionId) . ' Harvest',
                'region_id' => $regionId,
                'category_type' => $categoryType,
                'category_id' => !empty($validated['category_id']) ? (int) $validated['category_id'] : null,
                'subcategory_id' => !empty($validated['subcategory_id']) ? (int) $validated['subcategory_id'] : null,
                'brand_id' => !empty($validated['brand_id']) ? (int) $validated['brand_id'] : null,
                'batch_code' => trim((string) ($validated['batch_code'] ?? '')) ?: ('ORCHARD BATCH #' . date('Y') . '-VMD'),
                'gallery_badge' => 'Vacuum Microwave Crisp Tech',
                'short_description' => $shortDesc,
                'full_description' => $fullDesc,
                'tags' => ['0% Sugar Added', 'Freeze-Dried'],
                'metrics' => !empty($validated['metrics_csv'])
                    ? array_values(array_filter(array_map('trim', explode(',', $validated['metrics_csv']))))
                    : ['0% Added Sugar', '98% Nutrient Lock'],
                'focus_ids' => !empty($validated['focus_ids']) ? array_values($validated['focus_ids']) : ['immunity'],
                'stock_status' => $totalStock <= 0 ? 'Out of Stock' : ($totalStock <= 25 ? 'Limited Harvest' : 'In Stock'),
                'is_sugar_free' => $request->has('is_sugar_free') ? $request->boolean('is_sugar_free') : true,
                'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : true,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'popularity_index' => (int) Product::max('popularity_index') + 1,
                'image_url' => $imageUrl,
                'gallery_items' => $galleryItems,
                'seo_title' => $validated['seo_title'] ?? null,
                'seo_description' => $validated['seo_description'] ?? null,
                'meta_keywords' => $validated['meta_keywords'] ?? null,
                'og_image_url' => $validated['og_image_url'] ?? null,
            ]);

            foreach ($variantsInput as $row) {
                $grams = max(1, (int) preg_replace('/\D+/', '', $row['weight_label']) ?: 250);
                if (str_contains(strtolower($row['weight_label']), 'kg') && $grams <= 10) {
                    $grams *= 1000;
                }
                $product->variants()->create([
                    'weight_label' => $row['weight_label'],
                    'title' => $row['title'] ?: ($row['weight_label'] . ' Pouch'),
                    'subtitle' => $row['subtitle'] ?: 'Resealable Foil Pack',
                    'sku' => $row['sku'] ?: (strtoupper(Str::random(6)) . '-' . strtoupper(preg_replace('/\s+/', '', $row['weight_label']))),
                    'price_bdt' => $row['price_bdt'],
                    'compare_at_price_bdt' => $row['compare_at_price_bdt'],
                    'per_gram' => round($row['price_bdt'] / $grams, 2),
                    'stock_qty' => $row['stock_qty'],
                    'is_active' => true,
                ]);
            }

            return $product;
        });

        return redirect()
            ->route('admin.products.show', $createdProduct->id)
            ->with('success', "Product \"{$validated['title']}\" created! View details or preview live below.");
    }

    public function productShow(int $id): View
    {
        $product = Product::with([
            'variants' => fn ($q) => $q->orderBy('weight_label'),
            'category:id,name,slug',
            'subcategory:id,name,slug',
            'brand:id,name,slug',
            'reviews' => fn ($q) => $q->latest('id')->take(10),
        ])->findOrFail($id);

        return view('admin.product-show', compact('product'));
    }

    public function productsBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:products,id'],
            'bulk_action' => ['required', 'in:delete,activate,deactivate,feature,unfeature'],
        ]);

        $ids = $validated['ids'];
        $action = $validated['bulk_action'];

        if ($action === 'delete') {
            $count = Product::whereIn('id', $ids)->delete();

            return back()->with('success', "Deleted {$count} product(s).");
        }

        $updates = match ($action) {
            'activate' => ['is_active' => true],
            'deactivate' => ['is_active' => false],
            'feature' => ['is_featured' => true],
            'unfeature' => ['is_featured' => false],
        };

        $count = Product::whereIn('id', $ids)->update($updates);

        return back()->with('success', "Updated {$count} product(s).");
    }

    public function productEdit(int $id): View
    {
        $product = Product::with('variants')->findOrFail($id);
        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $subCategories = Category::whereNotNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $sidebarCfg = app(\App\Services\SiteSettingService::class)->getMerged('pages.shop')['sidebar'] ?? [];

        return view('admin.product-form', compact('product', 'rootCategories', 'subCategories', 'brands', 'sidebarCfg'));
    }

    public function productFullUpdate(Request $request, int $id): RedirectResponse
    {
        $product = Product::with('variants')->findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'origin_tag' => ['nullable', 'string', 'max:100'],
            'sub_origin' => ['nullable', 'string', 'max:100'],
            'top_pill' => ['nullable', 'string', 'max:100'],
            'top_badge' => ['nullable', 'string', 'max:60'],
            'metrics_csv' => ['nullable', 'string', 'max:400'],
            'focus_ids' => ['nullable', 'array'],
            'focus_ids.*' => ['string', 'max:60'],
            'location_pill' => ['nullable', 'string', 'max:140'],
            'batch_code' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'region_id' => ['nullable', 'string', 'max:60'],
            'category_type' => ['nullable', 'in:fruit,mango,pineapple,chips'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_sugar_free' => ['nullable', 'boolean'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'gallery_items' => ['nullable', 'array', 'max:20'],
            'gallery_items.*.id' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.tabLabel' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.caption' => ['nullable', 'string', 'max:180'],
            'gallery_items.*.image' => ['nullable', 'string', 'max:500'],
            'gallery_items.*.file' => ['nullable', 'image', 'max:4096'],
            'gallery_files' => ['nullable', 'array', 'max:20'],
            'gallery_files.*' => ['image', 'max:4096'],
            'short_description' => ['nullable', 'string'],
            'full_description' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'og_image_url' => ['nullable', 'string', 'max:500'],
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.weight_label' => ['required_with:variants', 'string', 'max:40'],
            'variants.*.title' => ['nullable', 'string', 'max:80'],
            'variants.*.subtitle' => ['nullable', 'string', 'max:80'],
            'variants.*.sku' => ['nullable', 'string', 'max:60'],
            'variants.*.price_bdt' => ['required_with:variants', 'integer', 'min:1'],
            'variants.*.compare_at_price_bdt' => ['nullable', 'integer', 'min:1'],
            'variants.*.stock_qty' => ['required_with:variants', 'integer', 'min:0'],
        ]);

        $imageUrl = HtmlSanitizer::sanitizeImageSrc(trim((string) ($validated['image_url'] ?? ''))) ?: $product->image_url;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('products', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $shouldUpdateGallery = $request->boolean('gallery_submitted')
            || $request->has('gallery_items')
            || $request->hasFile('gallery_files')
            || $request->hasFile('gallery_items');
        $galleryItems = $shouldUpdateGallery
            ? $this->resolveGalleryItemsFromRequest($request)
            : $product->gallery_items;

        $originTag = strtoupper(trim((string) ($validated['origin_tag'] ?? '')) ?: $product->origin_tag ?: 'PURE BENGAL HARVEST');
        $fullDesc = HtmlSanitizer::sanitize(trim((string) ($validated['full_description'] ?? '')) ?: $product->full_description);
        $shortDesc = trim((string) ($validated['short_description'] ?? '')) ?: $product->short_description;
        if ($shortDesc === '') {
            $shortDesc = Str::limit(strip_tags((string) $fullDesc), 220);
        }

        if (!empty($validated['variants']) && is_array($validated['variants'])) {
            $seenWeights = [];
            foreach ($validated['variants'] as $row) {
                $w = trim((string) ($row['weight_label'] ?? ''));
                if ($w === '') {
                    continue;
                }
                if (isset($seenWeights[strtolower($w)])) {
                    return back()->withInput()->withErrors(['variants' => "Duplicate variant weight \"{$w}\"."]);
                }
                $seenWeights[strtolower($w)] = true;
            }
        }

        DB::transaction(function () use ($request, $product, $validated, $imageUrl, $galleryItems, $originTag, $shortDesc, $fullDesc) {
            $product->update([
                'title' => $validated['title'],
                'origin_tag' => $originTag,
                'sub_origin' => $request->has('sub_origin') ? (trim((string) ($validated['sub_origin'] ?? '')) ?: $product->sub_origin) : $product->sub_origin,
                'top_pill' => $request->has('top_pill') ? (trim((string) ($validated['top_pill'] ?? '')) ?: $product->top_pill) : $product->top_pill,
                'top_badge' => $request->has('top_badge') ? (trim((string) ($validated['top_badge'] ?? '')) ?: null) : $product->top_badge,
                'metrics' => $request->has('metrics_csv')
                    ? array_values(array_filter(array_map('trim', explode(',', (string) ($validated['metrics_csv'] ?? '')))))
                    : $product->metrics,
                'focus_ids' => $request->has('focus_ids')
                    ? array_values($validated['focus_ids'] ?? [])
                    : $product->focus_ids,
                'location_pill' => ($validated['location_pill'] ?? null) ?: $product->location_pill,
                'batch_code' => ($validated['batch_code'] ?? null) ?: $product->batch_code,
                'category_id' => !empty($validated['category_id']) ? (int) $validated['category_id'] : null,
                'subcategory_id' => !empty($validated['subcategory_id']) ? (int) $validated['subcategory_id'] : null,
                'brand_id' => !empty($validated['brand_id']) ? (int) $validated['brand_id'] : null,
                'region_id' => ($validated['region_id'] ?? null) ?: $product->region_id,
                'category_type' => ($validated['category_type'] ?? null) ?: $product->category_type,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $product->is_active,
                'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : $product->is_featured,
                'is_sugar_free' => $request->has('is_sugar_free') ? $request->boolean('is_sugar_free') : $product->is_sugar_free,
                'image_url' => $imageUrl,
                'gallery_items' => $galleryItems,
                'short_description' => $shortDesc,
                'full_description' => $fullDesc ?: $shortDesc,
                'seo_title' => $validated['seo_title'] ?? null,
                'seo_description' => $validated['seo_description'] ?? null,
                'meta_keywords' => $validated['meta_keywords'] ?? null,
                'og_image_url' => $validated['og_image_url'] ?? null,
            ]);

            if (!empty($validated['variants']) && is_array($validated['variants'])) {
                $keptIds = [];
                foreach ($validated['variants'] as $row) {
                    $weight = trim((string) $row['weight_label']);
                    if ($weight === '') {
                        continue;
                    }
                    $grams = max(1, (int) preg_replace('/\D+/', '', $weight) ?: 250);
                    if (str_contains(strtolower($weight), 'kg') && $grams <= 10) {
                        $grams *= 1000;
                    }

                    $payload = [
                        'weight_label' => $weight,
                        'title' => trim((string) ($row['title'] ?? '')) ?: "{$weight} Pouch",
                        'subtitle' => trim((string) ($row['subtitle'] ?? '')) ?: 'Resealable Foil Pack',
                        'sku' => trim((string) ($row['sku'] ?? '')) ?: (strtoupper(Str::random(6)) . '-' . strtoupper(preg_replace('/\s+/', '', $weight))),
                        'price_bdt' => (int) $row['price_bdt'],
                        'compare_at_price_bdt' => !empty($row['compare_at_price_bdt']) ? (int) $row['compare_at_price_bdt'] : null,
                        'per_gram' => round(((int) $row['price_bdt']) / $grams, 2),
                        'stock_qty' => (int) $row['stock_qty'],
                        'is_active' => true,
                    ];

                    $variantId = !empty($row['id']) ? (int) $row['id'] : null;
                    $existing = $variantId ? $product->variants()->where('id', $variantId)->first() : null;
                    if ($existing) {
                        $existing->update($payload);
                        $keptIds[] = $existing->id;
                    } else {
                        $created = $product->variants()->create($payload);
                        $keptIds[] = $created->id;
                    }
                }

                if (!empty($keptIds)) {
                    $product->variants()->whereNotIn('id', $keptIds)->delete();
                }

                $totalStock = $product->variants()->where('is_active', true)->sum('stock_qty');
                $product->update([
                    'stock_status' => $totalStock <= 0 ? 'Out of Stock' : ($totalStock <= 25 ? 'Limited Harvest' : 'In Stock'),
                ]);
            }
        });

        return redirect()->route('admin.products')->with('success', "Product \"{$product->title}\" updated.");
    }

    private function resolveGalleryItemsFromRequest(Request $request): array
    {
        $inputRows = is_array($request->input('gallery_items')) ? $request->input('gallery_items') : [];
        $fileRows = is_array($request->file('gallery_items')) ? $request->file('gallery_items') : [];

        $keys = array_unique(array_merge(array_keys($inputRows), array_keys($fileRows)));
        $resolved = [];
        $usedIds = [];

        $appendItem = function (string $image, string $tabLabel, string $caption, string $rawId = '') use (&$resolved, &$usedIds) {
            if (count($resolved) >= 20 || $image === '') {
                return;
            }
            $n = count($resolved) + 1;
            $label = trim($tabLabel) !== '' ? trim($tabLabel) : 'View ' . $n;
            $baseId = trim($rawId) !== '' ? Str::slug($rawId) : Str::slug($label);
            if ($baseId === '') {
                $baseId = 'view-' . $n;
            }
            $id = $baseId;
            $suffix = 2;
            while (isset($usedIds[$id])) {
                $id = "{$baseId}-{$suffix}";
                $suffix++;
            }
            $usedIds[$id] = true;

            $resolved[] = [
                'id' => $id,
                'tabLabel' => $label,
                'caption' => trim($caption),
                'image' => $image,
            ];
        };

        foreach ($keys as $idx) {
            $row = is_array($inputRows[$idx] ?? null) ? $inputRows[$idx] : [];
            $img = '';
            if ($request->hasFile("gallery_items.{$idx}.file")) {
                $uploaded = $request->file("gallery_items.{$idx}.file");
                $path = $uploaded->store('products/gallery', 'public');
                $img = asset('storage/' . $path);
            } else {
                $img = HtmlSanitizer::sanitizeImageSrc(trim((string) ($row['image'] ?? '')));
            }

            if ($img === '') {
                continue;
            }

            $appendItem(
                $img,
                (string) ($row['tabLabel'] ?? ''),
                (string) ($row['caption'] ?? ''),
                (string) ($row['id'] ?? '')
            );
        }

        if ($request->hasFile('gallery_files')) {
            $bulkFiles = $request->file('gallery_files');
            if (is_array($bulkFiles)) {
                foreach ($bulkFiles as $file) {
                    if (!$file || !$file->isValid()) {
                        continue;
                    }
                    if (count($resolved) >= 20) {
                        break;
                    }
                    $path = $file->store('products/gallery', 'public');
                    $nextNum = count($resolved) + 1;
                    $appendItem(asset('storage/' . $path), 'View ' . $nextNum, '');
                }
            }
        }

        return $resolved;
    }

    private function resolveVariantRowsFromRequest(Request $request, array $validated): array
    {
        if (!empty($validated['variants']) && is_array($validated['variants'])) {
            $rows = [];
            foreach ($validated['variants'] as $row) {
                $weight = trim((string) ($row['weight_label'] ?? ''));
                if ($weight === '') {
                    continue;
                }
                $rows[] = [
                    'weight_label' => $weight,
                    'title' => trim((string) ($row['title'] ?? '')),
                    'subtitle' => trim((string) ($row['subtitle'] ?? '')),
                    'sku' => trim((string) ($row['sku'] ?? '')),
                    'price_bdt' => (int) $row['price_bdt'],
                    'compare_at_price_bdt' => !empty($row['compare_at_price_bdt']) ? (int) $row['compare_at_price_bdt'] : null,
                    'stock_qty' => (int) $row['stock_qty'],
                ];
            }
            if (!empty($rows)) {
                return $rows;
            }
        }

        $rows = [];
        if ($request->filled('price_250g')) {
            $rows[] = [
                'weight_label' => '250g',
                'title' => '250g Pouch',
                'subtitle' => 'Personal Snacking',
                'sku' => '',
                'price_bdt' => (int) $validated['price_250g'],
                'compare_at_price_bdt' => null,
                'stock_qty' => (int) ($validated['stock_250g'] ?? 50),
            ];
        }
        if ($request->filled('price_500g')) {
            $rows[] = [
                'weight_label' => '500g',
                'title' => '500g Pantry',
                'subtitle' => 'Family Pack',
                'sku' => '',
                'price_bdt' => (int) $validated['price_500g'],
                'compare_at_price_bdt' => null,
                'stock_qty' => (int) ($validated['stock_500g'] ?? 30),
            ];
        }

        if (empty($rows)) {
            $rows[] = [
                'weight_label' => '250g',
                'title' => '250g Pouch',
                'subtitle' => 'Standard Pack',
                'sku' => '',
                'price_bdt' => 480,
                'compare_at_price_bdt' => null,
                'stock_qty' => 50,
            ];
        }

        return $rows;
    }

    public function productDestroy(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $title = $product->title;
        $product->delete();

        return back()->with('success', "Product \"{$title}\" deleted.");
    }

    public function productToggle(Request $request, int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'batch_code' => ['nullable', 'string', 'max:100'],
        ]);

        $product->update($validated);

        return back()->with('success', "Updated {$product->title}.");
    }

    public function variantUpdate(Request $request, int $variantId): RedirectResponse
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);

        $validated = $request->validate([
            'price_bdt' => ['required', 'integer', 'min:1'],
            'stock_qty' => ['required', 'integer', 'min:0'],
        ]);

        $grams = max(1, (int) preg_replace('/\D+/', '', $variant->weight_label) ?: 250);
        if (str_contains(strtolower($variant->weight_label), 'kg') && $grams <= 10) {
            $grams *= 1000;
        }

        $variant->update([
            'price_bdt' => $validated['price_bdt'],
            'per_gram' => round($validated['price_bdt'] / $grams, 2),
            'stock_qty' => $validated['stock_qty'],
        ]);

        $totalStock = $variant->product->variants()->where('is_active', true)->sum('stock_qty');
        $variant->product->update([
            'stock_status' => $totalStock <= 0 ? 'Out of Stock' : ($totalStock <= 25 ? 'Limited Harvest' : 'In Stock'),
        ]);

        return back()->with('success', "Updated {$variant->product->title} ({$variant->weight_label}) price/stock.");
    }

    public function vouchers(): View
    {
        $vouchers = Voucher::latest('id')->get();

        return view('admin.vouchers', compact('vouchers'));
    }

    public function voucherStore(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'description' => ['nullable', 'string', 'max:200'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => [
                'required',
                'integer',
                'min:1',
                ...($request->input('discount_type') === 'percent' ? ['max:100'] : []),
            ],
            'min_order_bdt' => ['nullable', 'integer', 'min:0'],
            'max_discount_bdt' => ['nullable', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['min_order_bdt'] = (int) ($validated['min_order_bdt'] ?? 0);
        $validated['max_discount_bdt'] = $validated['max_discount_bdt'] ?? null;
        $validated['usage_limit'] = $validated['usage_limit'] ?? null;
        $validated['expires_at'] = $validated['expires_at'] ?? null;
        $validated['is_active'] = true;

        Voucher::create($validated);

        return back()->with('success', "Voucher {$validated['code']} created.");
    }

    public function voucherUpdate(Request $request, int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $request->merge(['code' => strtoupper(trim((string) $request->input('code', $voucher->code)))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::unique('vouchers', 'code')->ignore($voucher->id)],
            'description' => ['nullable', 'string', 'max:200'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => [
                'required',
                'integer',
                'min:1',
                ...($request->input('discount_type') === 'percent' ? ['max:100'] : []),
            ],
            'min_order_bdt' => ['nullable', 'integer', 'min:0'],
            'max_discount_bdt' => ['nullable', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'code' => strtoupper(trim($validated['code'])),
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => (int) $validated['discount_value'],
            'min_order_bdt' => (int) ($validated['min_order_bdt'] ?? 0),
            'max_discount_bdt' => $validated['max_discount_bdt'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
        ];

        if ($request->has('is_active')) {
            $payload['is_active'] = $request->boolean('is_active');
        }

        $voucher->update($payload);

        return back()->with('success', "Voucher {$voucher->code} updated.");
    }

    public function voucherToggle(int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->update(['is_active' => !$voucher->is_active]);

        return back()->with('success', "Voucher {$voucher->code} status toggled.");
    }

    public function voucherDestroy(int $id): RedirectResponse
    {
        $voucher = Voucher::findOrFail($id);
        $code = $voucher->code;
        $voucher->delete();

        return back()->with('success', "Voucher {$code} deleted.");
    }

    public function vouchersBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:vouchers,id'],
            'bulk_action' => ['required', 'in:enable,disable,delete'],
        ]);

        if ($validated['bulk_action'] === 'delete') {
            $count = Voucher::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', "Deleted {$count} voucher(s).");
        }

        $active = $validated['bulk_action'] === 'enable';
        $count = Voucher::whereIn('id', $validated['ids'])->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} voucher(s).");
    }

    public function reviews(): View
    {
        $reviews = Review::with('product:id,title,slug')->latest('id')->paginate(20);

        return view('admin.reviews', compact('reviews'));
    }

    public function reviewUpdate(Request $request, int $id): RedirectResponse
    {
        $review = Review::with('product')->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        $review->update([
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->recalcProductRating($review->product);

        return back()->with('success', 'Review moderation updated.');
    }

    public function reviewDestroy(int $id): RedirectResponse
    {
        $review = Review::with('product')->findOrFail($id);
        $product = $review->product;
        $review->delete();

        $this->recalcProductRating($product);

        return back()->with('success', 'Review deleted.');
    }

    public function reviewsBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:reviews,id'],
            'bulk_action' => ['required', 'in:approve,reject,feature,unfeature,delete'],
        ]);

        $reviews = Review::with('product')->whereIn('id', $validated['ids'])->get();
        $products = $reviews->pluck('product')->filter()->unique('id');
        $action = $validated['bulk_action'];

        if ($action === 'delete') {
            Review::whereIn('id', $validated['ids'])->delete();
            $msg = 'Deleted ' . $reviews->count() . ' review(s).';
        } else {
            $updates = match ($action) {
                'approve' => ['status' => 'approved'],
                'reject' => ['status' => 'rejected'],
                'feature' => ['is_featured' => true],
                'unfeature' => ['is_featured' => false],
            };
            Review::whereIn('id', $validated['ids'])->update($updates);
            $msg = 'Updated ' . $reviews->count() . ' review(s).';
        }

        foreach ($products as $product) {
            $this->recalcProductRating($product);
        }

        return back()->with('success', $msg);
    }

    private function recalcProductRating(?Product $product): void
    {
        if (!$product) {
            return;
        }

        $approved = $product->reviews()->where('status', 'approved');
        $count = $approved->count();
        $product->update([
            'review_count' => $count,
            'rating_avg' => $count > 0 ? round((float) $approved->avg('rating'), 2) : 4.90,
        ]);
    }
}
