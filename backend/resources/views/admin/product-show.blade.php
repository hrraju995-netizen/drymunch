@extends('admin.layout')

@php
    $storeUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/category/product/' . $product->slug;
    $imgUrl = $product->resolvedImageUrl();
@endphp

@section('title', "{$product->title} — Product View")
@section('heading', $product->title)
@section('subheading', "Product SKU Overview, Pack Variants, Live Storefront Preview & SEO")

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ $storeUrl }}" data-preview-title="Storefront Preview — {{ $product->title }}">👁 Live Storefront Preview</button>
    <a href="{{ $storeUrl }}" target="_blank" rel="noreferrer" class="btn btn-outline">↗ Open on Store</a>
    <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-primary">✎ Edit Product</a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-outline">+ Add Another</a>
    <a href="{{ route('admin.products') }}" class="btn btn-outline">← All Products</a>
@endsection

@section('content')
<div class="grid-studio">
    <div>
        <div class="card">
            <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start;">
                <img src="{{ $imgUrl }}" alt="{{ $product->title }}" style="width:170px;height:170px;border-radius:16px;object-fit:cover;border:1px solid #E5E0D5;background:#FAF9F5;flex-shrink:0;">
                <div style="flex:1;min-width:220px;">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                        <span class="badge {{ $product->is_active ? 'badge-green' : 'badge-gray' }}">{{ $product->is_active ? 'Published' : 'Hidden' }}</span>
                        <span class="badge {{ $product->stock_status === 'Out of Stock' ? 'badge-red' : ($product->stock_status === 'Limited Harvest' ? 'badge-amber' : 'badge-green') }}">{{ $product->stock_status }}</span>
                        @if ($product->is_featured)
                            <span class="badge badge-amber">Featured on Homepage</span>
                        @endif
                        @if ($product->is_sugar_free)
                            <span class="badge badge-green">0% Added Sugar</span>
                        @endif
                    </div>

                    <h2 style="font-size:20px;margin-bottom:4px;">{{ $product->title }}</h2>
                    <div style="font-size:12.5px;color:#646B61;margin-bottom:10px;">
                        Store URL: <code>/category/product/{{ $product->slug }}</code> • Rating: <strong>{{ $product->rating_avg }} ★</strong> ({{ $product->review_count }} reviews)
                    </div>

                    <p style="font-size:13.5px;color:#181C17;line-height:1.65;">{{ $product->short_description }}</p>
                </div>
            </div>

            @if ($product->full_description && $product->full_description !== $product->short_description)
                <div style="margin-top:18px;padding-top:16px;border-top:1px solid #EFECE3;">
                    <h2 style="font-size:14px;margin-bottom:8px;">Full Description</h2>
                    <div style="font-size:13.5px;color:#4E544C;line-height:1.7;">{!! \App\Services\HtmlSanitizer::sanitize($product->full_description) !!}</div>
                </div>
            @endif

            @php
                $showGallery = $product->storefrontGalleryItems();
            @endphp
            @if (!empty($showGallery))
                <div style="margin-top:18px;padding-top:16px;border-top:1px solid #EFECE3;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <h2 style="font-size:14px;margin:0;">Product Gallery ({{ count($showGallery) }})</h2>
                        <a href="{{ route('admin.products.edit', $product->id) }}" style="font-size:12px;font-weight:700;color:#8B5E2B;">Manage Gallery →</a>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;">
                        @foreach ($showGallery as $gItem)
                            <div style="width:92px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;overflow:hidden;">
                                <img src="{{ \App\Models\Product::resolveAdminPreviewUrl($gItem['image'] ?? '') }}" alt="{{ $gItem['tabLabel'] ?? 'Gallery photo' }}" style="width:92px;height:72px;object-fit:cover;display:block;background:#FFF;">
                                <div style="padding:4px 6px;font-size:10.5px;font-weight:700;color:#122911;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $gItem['tabLabel'] ?? 'View' }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Pack Variants &amp; Live Inventory ({{ $product->variants->count() }})</h2>
                <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-outline btn-sm">Add / Remove Pack Sizes →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Pack Size</th>
                            <th>Title &amp; SKU</th>
                            <th>Sale Price (BDT)</th>
                            <th>Stock Qty</th>
                            <th style="text-align:right;">Quick Save</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($product->variants as $variant)
                            <tr>
                                <td><strong>{{ $variant->weight_label }}</strong></td>
                                <td>
                                    <div>{{ $variant->title }}</div>
                                    <small style="color:#646B61;"><code>{{ $variant->sku }}</code> • ৳{{ $variant->per_gram }}/g</small>
                                </td>
                                <td colspan="3">
                                    <form method="POST" action="{{ route('admin.variants.update', $variant->id) }}" class="inline-form" style="justify-content:space-between;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number" name="price_bdt" value="{{ $variant->price_bdt }}" min="1" style="width:110px;" required>
                                        <input type="number" name="stock_qty" value="{{ $variant->stock_qty }}" min="0" style="width:95px;" required>
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Taxonomy &amp; Origin Details</h2>
            <div style="display:flex;flex-direction:column;gap:9px;font-size:13px;">
                <div><strong>Category:</strong> {{ $product->category?->name ?: 'Unassigned' }}</div>
                <div><strong>Sub-Category:</strong> {{ $product->subcategory?->name ?: 'None' }}</div>
                <div><strong>Brand:</strong> {{ $product->brand?->name ?: 'Unassigned' }}</div>
                <div><strong>Region:</strong> {{ ucfirst($product->region_id) }}</div>
                <div><strong>Origin Tag:</strong> <span class="badge badge-gray">{{ $product->origin_tag }}</span></div>
                <div><strong>Batch Code:</strong> <code>{{ $product->batch_code }}</code></div>
            </div>
        </div>

        <div class="card">
            <h2>Google Search Preview (SEO)</h2>
            <div style="background:#FAF9F5;border:1px solid #E5E0D5;border-radius:12px;padding:12px 14px;">
                <div style="font-size:11px;color:#1D4722;">drymunch.com › category › product › {{ $product->slug }}</div>
                <div style="font-size:14.5px;font-weight:700;color:#1A0DAB;margin:3px 0;">{{ $product->seo_title ?: $product->title }}</div>
                <div style="font-size:12px;color:#4D5156;">{{ \Illuminate\Support\Str::limit($product->seo_description ?: $product->short_description, 155) }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Danger Zone</h2>
            </div>
            <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" data-confirm="Permanently delete {{ $product->title }}?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" style="width:100%;">🗑 Delete This Product</button>
            </form>
        </div>
    </div>
</div>
@endsection
