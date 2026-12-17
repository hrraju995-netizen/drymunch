@extends('admin.layout')

@section('title', 'Products & Stock — Dry Munch Admin')
@section('heading', 'Products & Inventory')
@section('subheading', 'Manage your freeze-dried catalog, pack variants, pricing, and stock levels')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Add New Product</a>
@endsection

@section('content')
<div class="grid grid-kpi">
    <div class="card kpi-card">
        <div class="kpi-label">Total Products</div>
        <div class="kpi-val">{{ $productStats['total'] }}</div>
        <div class="kpi-hint">Catalog items</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Active on Store</div>
        <div class="kpi-val">{{ $productStats['active'] }}</div>
        <div class="kpi-hint">Visible to shoppers</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Limited Harvest</div>
        <div class="kpi-val" style="color:#8B5E2B;">{{ $productStats['low_stock'] }}</div>
        <div class="kpi-hint">Stock &le; 25 units</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Out of Stock</div>
        <div class="kpi-val" style="color:{{ $productStats['out_of_stock'] > 0 ? '#B91C1C' : '#122911' }};">{{ $productStats['out_of_stock'] }}</div>
        <div class="kpi-hint">Needs restock</div>
    </div>
</div>

<div class="card" style="padding:14px 18px;">
    <form method="GET" action="{{ route('admin.products') }}" class="inline-form" style="justify-content:space-between;">
        <div class="inline-form" style="flex:1;">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search product name, slug, or batch..." style="max-width:280px;">
            <select name="category_id" style="max-width:210px;">
                <option value="">All Categories</option>
                @foreach ($rootCategories as $cat)
                    <option value="{{ $cat->id }}" @selected((int) $categoryFilter === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="stock" style="max-width:170px;">
                <option value="">All Stock States</option>
                <option value="In Stock" @selected($stockFilter === 'In Stock')>In Stock</option>
                <option value="Limited Harvest" @selected($stockFilter === 'Limited Harvest')>Limited Harvest</option>
                <option value="Out of Stock" @selected($stockFilter === 'Out of Stock')>Out of Stock</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if ($search !== '' || $categoryFilter || $stockFilter)
                <a href="{{ route('admin.products') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </div>
        <a href="{{ route('admin.products.create') }}" class="btn btn-amber btn-sm">+ New Product Studio</a>
    </form>
</div>

<div class="card" data-bulk-scope="products">
    <div class="card-header">
        <h2>Catalog ({{ $products->count() }} Items)</h2>
        <span class="help-text" style="margin:0;">Select products for bulk actions, or click <strong>View</strong> / <strong>Preview</strong> on any product.</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="products" aria-label="Select all products"></th>
                    <th>Product</th>
                    <th>Category &amp; Brand</th>
                    <th>Pack Variants &amp; Stock</th>
                    <th>Visibility</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $img = $product->resolvedImageUrl();
                        $storeUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/category/product/' . $product->slug;
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="products" value="{{ $product->id }}" aria-label="Select {{ $product->title }}"></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px;">
                                <a href="{{ route('admin.products.show', $product->id) }}">
                                    <img src="{{ $img }}" alt="{{ $product->title }}" style="width:52px;height:52px;border-radius:12px;object-fit:cover;border:1px solid #E5E0D5;background:#FAF9F5;flex-shrink:0;">
                                </a>
                                <div>
                                    <a href="{{ route('admin.products.show', $product->id) }}" style="font-size:14px;font-weight:800;color:#122911;">{{ $product->title }}</a>
                                    <div style="font-size:11.5px;color:#646B61;">/{{ $product->slug }}</div>
                                    <div style="margin-top:4px;">
                                        <span class="badge {{ $product->stock_status === 'Out of Stock' ? 'badge-red' : ($product->stock_status === 'Limited Harvest' ? 'badge-amber' : 'badge-green') }}">
                                            {{ $product->stock_status }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:700;color:#122911;">
                                {{ $product->category?->name ?: ucfirst($product->category_type) }}
                                @if ($product->subcategory)
                                    <span style="color:#646B61;font-weight:500;">→ {{ $product->subcategory->name }}</span>
                                @endif
                            </div>
                            @if ($product->brand)
                                <span class="badge badge-gray" style="margin-top:4px;">{{ $product->brand->name }}</span>
                            @endif
                            <div style="font-size:11px;color:#8B5E2B;margin-top:4px;">{{ ucfirst($product->region_id) }}</div>
                        </td>
                        <td>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;">
                                @foreach ($product->variants as $variant)
                                    <span style="display:inline-flex;align-items:center;gap:6px;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:8px;padding:4px 9px;font-size:12px;">
                                        <strong>{{ $variant->weight_label }}</strong>
                                        <span style="color:#122911;font-weight:700;">৳{{ number_format($variant->price_bdt) }}</span>
                                        <span style="color:{{ $variant->stock_qty <= 15 ? '#B91C1C' : '#646B61' }};">({{ $variant->stock_qty }})</span>
                                    </span>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-outline btn-sm" data-modal-open="quick-stock-{{ $product->id }}">Quick Price / Stock</button>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:4px;align-items:flex-start;">
                                <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">
                                    {{ $product->is_active ? 'Published' : 'Hidden' }}
                                </span>
                                @if ($product->is_featured)
                                    <span class="badge badge-amber">Featured</span>
                                @endif
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <a href="{{ route('admin.products.show', $product->id) }}" class="btn btn-outline btn-sm">View</a>
                                <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ $storeUrl }}" data-preview-title="Preview — {{ $product->title }}">👁 Preview</button>
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" data-confirm="Delete product {{ $product->title }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:30px;color:#646B61;">
                            No products match your filter. <a href="{{ route('admin.products.create') }}" style="color:#122911;font-weight:700;text-decoration:underline;">Create your first product →</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Sticky Bulk Products Bar --}}
<div class="dm-bulk-bar" data-bulk-bar="products">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="products">0</span> product(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.products.bulk') }}">
            @csrf
            <div data-bulk-inputs="products"></div>
            <input type="hidden" name="bulk_action" value="activate">
            <button type="submit" class="btn btn-outline btn-sm">✓ Publish</button>
        </form>
        <form method="POST" action="{{ route('admin.products.bulk') }}">
            @csrf
            <div data-bulk-inputs="products"></div>
            <input type="hidden" name="bulk_action" value="deactivate">
            <button type="submit" class="btn btn-outline btn-sm">Hide</button>
        </form>
        <form method="POST" action="{{ route('admin.products.bulk') }}">
            @csrf
            <div data-bulk-inputs="products"></div>
            <input type="hidden" name="bulk_action" value="feature">
            <button type="submit" class="btn btn-amber btn-sm">★ Feature</button>
        </form>
        <form method="POST" action="{{ route('admin.products.bulk') }}" data-confirm="Permanently delete all selected products?">
            @csrf
            <div data-bulk-inputs="products"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>

@foreach ($products as $product)
    <div id="quick-stock-{{ $product->id }}" class="dm-modal-backdrop">
        <div class="dm-modal">
            <div class="dm-modal-head">
                <h3>Quick Stock &amp; Visibility — {{ $product->title }}</h3>
                <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
            </div>

            <div style="margin-bottom:16px;">
                <label class="field">Pack Variant Prices &amp; Stock</label>
                @foreach ($product->variants as $variant)
                    <form method="POST" action="{{ route('admin.variants.update', $variant->id) }}" class="inline-form" style="padding:10px;border:1px solid #EFECE3;border-radius:10px;background:#FAF9F5;margin-bottom:8px;">
                        @csrf
                        @method('PATCH')
                        <span style="min-width:64px;font-weight:800;color:#122911;">{{ $variant->weight_label }}</span>
                        <div style="flex:1;min-width:110px;">
                            <small style="display:block;font-size:10px;color:#646B61;">Price (BDT)</small>
                            <input type="number" name="price_bdt" value="{{ $variant->price_bdt }}" min="1" required>
                        </div>
                        <div style="flex:1;min-width:100px;">
                            <small style="display:block;font-size:10px;color:#646B61;">Stock Qty</small>
                            <input type="number" name="stock_qty" value="{{ $variant->stock_qty }}" min="0" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:14px;">Save</button>
                    </form>
                @endforeach
            </div>

            <form method="POST" action="{{ route('admin.products.update', $product->id) }}" style="padding-top:12px;border-top:1px solid #EFECE3;">
                @csrf
                @method('PATCH')
                <input type="hidden" name="batch_code" value="{{ $product->batch_code }}">
                <div class="form-row">
                    <div>
                        <label class="field">Store Visibility</label>
                        <select name="is_active">
                            <option value="1" @selected($product->is_active)>Active (Visible)</option>
                            <option value="0" @selected(!$product->is_active)>Hidden</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Homepage Showcase</label>
                        <select name="is_featured">
                            <option value="1" @selected($product->is_featured)>Featured</option>
                            <option value="0" @selected(!$product->is_featured)>Standard</option>
                        </select>
                    </div>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-outline btn-sm">Open Full Studio →</a>
                    <button type="submit" class="btn btn-amber btn-sm">Update Visibility</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
