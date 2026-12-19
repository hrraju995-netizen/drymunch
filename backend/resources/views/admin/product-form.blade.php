@extends('admin.layout')

@php
    $isEdit = (bool) $product;
    $pageTitle = $isEdit ? "Edit {$product->title}" : 'Add New Product';
    $actionUrl = $isEdit ? route('admin.products.full.update', $product->id) : route('admin.products.store');
    $existingImg = $product?->image_url ?: '';
    $previewImg = $existingImg;
    if ($previewImg && str_starts_with($previewImg, '/images/')) {
        $previewImg = rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') . $previewImg;
    }
    $initialVariants = $isEdit && $product->variants->isNotEmpty()
        ? $product->variants->map(fn ($v) => [
            'id' => $v->id,
            'weight_label' => $v->weight_label,
            'title' => $v->title,
            'subtitle' => $v->subtitle,
            'price_bdt' => $v->price_bdt,
            'compare_at_price_bdt' => $v->compare_at_price_bdt,
            'stock_qty' => $v->stock_qty,
        ])->values()->toArray()
        : [
            ['id' => '', 'weight_label' => '250g', 'title' => '250g Pouch', 'subtitle' => 'Personal Snacking', 'price_bdt' => 480, 'compare_at_price_bdt' => '', 'stock_qty' => 100],
            ['id' => '', 'weight_label' => '500g', 'title' => '500g Family Pack', 'subtitle' => 'Save ৳40', 'price_bdt' => 920, 'compare_at_price_bdt' => '', 'stock_qty' => 60],
        ];
    $sbRegions = $sidebarCfg['regions'] ?? [];
    $sbFocus = $sidebarCfg['health_focus'] ?? [];
    $selectedFocus = old('focus_ids', $product?->focus_ids ?? ['immunity']);
@endphp

@section('title', "{$pageTitle} — Dry Munch Admin")
@section('heading', $isEdit ? "Edit Product: {$product->title}" : 'Product Studio — Add New Product')
@section('subheading', 'Simple, fast product publishing with drag-and-drop media and dynamic pack sizes')

@section('actions')
    @if ($isEdit)
        @php
            $storeUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/category/product/' . $product->slug;
        @endphp
        <button type="button" class="btn btn-amber" data-preview-url="{{ $storeUrl }}" data-preview-title="Preview — {{ $product->title }}">👁 Live Preview</button>
        <a href="{{ route('admin.products.show', $product->id) }}" class="btn btn-outline">View Details</a>
    @endif
    <a href="{{ route('admin.products') }}" class="btn btn-outline">← Back to Products</a>
@endsection

@section('content')
<form method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="grid-studio">
        {{-- Left Column: Title, Description, Media, Pack Variants --}}
        <div>
            <div class="card">
                <div class="card-header">
                    <h2>1. Product Basics</h2>
                    <span class="badge badge-green">Required</span>
                </div>

                <div style="margin-bottom:14px;">
                    <label class="field" for="prodTitle">Product Name *</label>
                    <input id="prodTitle" type="text" name="title" value="{{ old('title', $product?->title) }}" placeholder="e.g. Chapai Langra Mango Crisps" required>
                    <div class="help-text">URL Slug Preview: <code id="slugPreview">{{ $product?->slug ?: 'chapai-langra-mango-crisps' }}</code></div>
                </div>

                <div style="margin-bottom:14px;">
                    <label class="field" for="shortDesc">Short Summary (shown on product cards)</label>
                    <textarea id="shortDesc" name="short_description" rows="2" placeholder="Sweet freeze-dried Rajshahi mango slices with zero added sugar...">{{ old('short_description', $product?->short_description) }}</textarea>
                </div>

                <div>
                    <label class="field">Full Product Description (optional)</label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="insertTag('fullDesc','<strong>','</strong>')"><strong>B</strong></button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="insertTag('fullDesc','<em>','</em>')"><em>I</em></button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="insertTag('fullDesc','<h3>','</h3>')">Heading</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="insertTag('fullDesc','<ul>\n  <li>','</li>\n</ul>')">• Bullet List</button>
                    </div>
                    <textarea id="fullDesc" name="full_description" rows="4" placeholder="Write detailed tasting notes, nutrition highlights, and storage instructions...">{{ old('full_description', $product?->full_description) }}</textarea>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>2. Product Image</h2>
                    <span class="badge badge-gray">Drag &amp; Drop</span>
                </div>

                <div class="dm-dropzone" style="margin-bottom:12px;">
                    <div class="dm-dropzone-preview" style="width:84px;height:84px;">
                        @if ($previewImg)
                            <img src="{{ $previewImg }}" alt="Product preview">
                        @else
                            <span>Image</span>
                        @endif
                    </div>
                    <div class="dm-dropzone-meta">
                        <strong>Drop product photo here or click to browse</strong>
                        <span data-file-label>Recommended: Square JPG/PNG/WebP up to 4MB</span>
                    </div>
                    <input type="file" name="image_file" accept="image/*">
                </div>

                <div>
                    <label class="field">Or Paste Image URL (optional)</label>
                    <input type="text" name="image_url" value="{{ old('image_url', $existingImg) }}" placeholder="/images/products/product-1.png or https://...">
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>3. Pack Sizes, Pricing &amp; Stock</h2>
                    <div class="inline-form">
                        <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow('100g', '100g Trial Pack', 240, 80)">+ 100g</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow('250g', '250g Pouch', 480, 100)">+ 250g</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow('500g', '500g Family Pack', 920, 60)">+ 500g</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow('1kg', '1kg Bulk Jar', 1750, 30)">+ 1kg</button>
                        <button type="button" class="btn btn-amber btn-sm" onclick="addVariantRow('', '', 350, 50)">+ Custom Size</button>
                    </div>
                </div>

                <div id="variantsContainer" style="display:flex;flex-direction:column;gap:10px;"></div>
                <div class="help-text" style="margin-top:8px;">Add as many pack sizes as you want. Per-gram price is calculated automatically!</div>
            </div>
        </div>

        {{-- Right Column: Publish, Category/Brand, Optional Origin & SEO --}}
        <div>
            <div class="card">
                <h2>Publish &amp; Badges</h2>
                <div style="display:flex;flex-direction:column;gap:13px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product ? $product->is_active : true))>
                        <span class="dm-toggle-track"></span>
                        <span>Published (Visible on Store)</span>
                    </label>

                    <label class="dm-toggle">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product ? $product->is_featured : true))>
                        <span class="dm-toggle-track"></span>
                        <span>Featured on Homepage</span>
                    </label>

                    <label class="dm-toggle">
                        <input type="hidden" name="is_sugar_free" value="0">
                        <input type="checkbox" name="is_sugar_free" value="1" @checked(old('is_sugar_free', $product ? $product->is_sugar_free : true))>
                        <span class="dm-toggle-track"></span>
                        <span>100% Sugar-Free Badge</span>
                    </label>
                </div>

                <div style="margin-top:18px;padding-top:14px;border-top:1px solid #F3F0E8;display:flex;gap:10px;">
                    <button type="submit" class="btn btn-primary btn-lg" style="flex:1;">
                        {{ $isEdit ? 'Save Product Changes' : 'Publish Product Now' }}
                    </button>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Category &amp; Brand</h2>
                    <a href="{{ route('admin.categories') }}" style="font-size:11.5px;font-weight:700;color:#8B5E2B;">+ Manage</a>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="field">Main Category</label>
                    <select id="categorySelect" name="category_id">
                        <option value="">— Select Category —</option>
                        @foreach ($rootCategories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $product?->category_id) === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="field">Sub-Category</label>
                    <select id="subCategorySelect" name="subcategory_id">
                        <option value="">— Optional Sub-Category —</option>
                        @foreach ($subCategories as $sub)
                            <option value="{{ $sub->id }}" data-parent="{{ $sub->parent_id }}" @selected((int) old('subcategory_id', $product?->subcategory_id) === $sub->id)>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field">Brand / Orchard Line</label>
                    <select name="brand_id">
                        <option value="">— Select Brand —</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product?->brand_id) === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <details class="dm-collapse">
                <summary>
                    <span>Harvest Origin &amp; Batch (Optional)</span>
                    <span class="badge badge-gray">Auto-Filled</span>
                </summary>
                <div class="dm-collapse-body">
                    <p class="help-text" style="margin-bottom:12px;">Leave blank if not needed — smart defaults apply automatically.</p>
                    <div style="margin-bottom:10px;">
                        <label class="field">Region</label>
                        <select name="region_id">
                            @php
                                $regionOpts = !empty($sbRegions)
                                    ? collect($sbRegions)->pluck('label', 'id')->toArray()
                                    : ['rajshahi' => 'Rajshahi', 'srimangal' => 'Srimangal', 'modhupur' => 'Modhupur', 'panchagarh' => 'Panchagarh', 'dinajpur' => 'Dinajpur', 'rangamati' => 'Rangamati', 'barishal' => 'Barishal', 'bogura' => 'Bogura'];
                            @endphp
                            @foreach ($regionOpts as $regKey => $regLbl)
                                <option value="{{ $regKey }}" @selected(old('region_id', $product?->region_id ?: 'rajshahi') === $regKey)>{{ $regLbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Top Card Pill (e.g. VITAMIN A &amp; CAROTENOIDS)</label>
                        <input type="text" name="top_pill" value="{{ old('top_pill', $product?->top_pill) }}" placeholder="Auto from Origin Tag">
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Top Badge (e.g. Best Seller / Limited Batch)</label>
                        <input type="text" name="top_badge" value="{{ old('top_badge', $product?->top_badge) }}" placeholder="Optional">
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Origin Tag</label>
                        <input type="text" name="origin_tag" value="{{ old('origin_tag', $product?->origin_tag) }}" placeholder="Auto: PURE BENGAL HARVEST">
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Sub-Origin Line</label>
                        <input type="text" name="sub_origin" value="{{ old('sub_origin', $product?->sub_origin) }}" placeholder="e.g. Rajshahi Heritage">
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Card Nutrient Pills (comma separated)</label>
                        <input type="text" name="metrics_csv" value="{{ old('metrics_csv', implode(', ', $product?->metrics ?? [])) }}" placeholder="Vitamin C 98mg, 0% Added Sugar">
                    </div>
                    @if (!empty($sbFocus))
                        <div style="margin-bottom:10px;">
                            <label class="field">Health Focus Filter Tags</label>
                            <div style="display:flex;flex-direction:column;gap:6px;">
                                @foreach ($sbFocus as $fItem)
                                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                                        <input type="checkbox" name="focus_ids[]" value="{{ $fItem['id'] }}" @checked(in_array($fItem['id'], (array) $selectedFocus, true)) style="width:auto;">
                                        <span>{{ $fItem['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div style="margin-bottom:10px;">
                        <label class="field">Quick Filter Type</label>
                        <select name="category_type">
                            @foreach (['fruit' => 'Fruit', 'mango' => 'Mango', 'pineapple' => 'Pineapple', 'chips' => 'Chips / Crisps'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('category_type', $product?->category_type ?: 'fruit') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Location Pill</label>
                        <input type="text" name="location_pill" value="{{ old('location_pill', $product?->location_pill) }}" placeholder="e.g. Amrapali, Rajshahi">
                    </div>
                    <div>
                        <label class="field">Batch Code</label>
                        <input type="text" name="batch_code" value="{{ old('batch_code', $product?->batch_code) }}" placeholder="Auto: ORCHARD BATCH #{{ date('Y') }}-VMD">
                    </div>
                </div>
            </details>

            <details class="dm-collapse">
                <summary>
                    <span>Google SEO Preview (Optional)</span>
                    <span class="badge badge-blue">SEO</span>
                </summary>
                <div class="dm-collapse-body">
                    <div style="background:#FAF9F5;border:1px solid #E5E0D5;border-radius:10px;padding:10px 12px;margin-bottom:12px;">
                        <div style="font-size:11px;color:#1D4722;">drymunch.com › category › product</div>
                        <div id="seoPreviewTitle" style="font-size:14px;font-weight:700;color:#1A0DAB;margin:2px 0;">{{ $product?->seo_title ?: ($product?->title ?: 'Product Title | Dry Munch') }}</div>
                        <div id="seoPreviewDesc" style="font-size:12px;color:#4D5156;">{{ $product?->seo_description ?: ($product?->short_description ?: 'Order pure sub-zero freeze-dried Bangladeshi superfoods...') }}</div>
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">SEO Title</label>
                        <input id="seoTitleInput" type="text" name="seo_title" value="{{ old('seo_title', $product?->seo_title) }}" placeholder="Defaults to Product Title">
                    </div>
                    <div style="margin-bottom:10px;">
                        <label class="field">Meta Keywords</label>
                        <input type="text" name="meta_keywords" value="{{ old('meta_keywords', $product?->meta_keywords) }}" placeholder="freeze dried mango, sugar free snack">
                    </div>
                    <div>
                        <label class="field">Meta Description</label>
                        <textarea id="seoDescInput" name="seo_description" rows="2" placeholder="Defaults to Short Summary">{{ old('seo_description', $product?->seo_description) }}</textarea>
                    </div>
                </div>
            </details>
        </div>
    </div>
</form>

@push('scripts')
<script>
const initialVariants = @json($initialVariants);
let variantIdx = 0;

function renderVariantRow(v) {
    const idx = variantIdx++;
    const div = document.createElement('div');
    div.className = 'variant-row';
    div.style.cssText = 'display:grid;grid-template-columns:0.8fr 1fr 1fr 0.85fr 0.85fr 0.7fr auto;gap:8px;align-items:end;padding:12px;border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;';
    div.innerHTML = `
        <input type="hidden" name="variants[${idx}][id]" value="${v.id || ''}">
        <div>
            <label class="field" style="font-size:11px;">Pack Size *</label>
            <input type="text" name="variants[${idx}][weight_label]" value="${escapeAttr(v.weight_label)}" placeholder="250g" required>
        </div>
        <div>
            <label class="field" style="font-size:11px;">Label</label>
            <input type="text" name="variants[${idx}][title]" value="${escapeAttr(v.title)}" placeholder="250g Pouch">
        </div>
        <div>
            <label class="field" style="font-size:11px;">Subtitle</label>
            <input type="text" name="variants[${idx}][subtitle]" value="${escapeAttr(v.subtitle)}" placeholder="Save ৳40">
        </div>
        <div>
            <label class="field" style="font-size:11px;">Sale Price (৳) *</label>
            <input type="number" name="variants[${idx}][price_bdt]" value="${v.price_bdt || ''}" min="1" required>
        </div>
        <div>
            <label class="field" style="font-size:11px;">Regular (৳)</label>
            <input type="number" name="variants[${idx}][compare_at_price_bdt]" value="${v.compare_at_price_bdt || ''}" min="1" placeholder="Optional">
        </div>
        <div>
            <label class="field" style="font-size:11px;">Stock *</label>
            <input type="number" name="variants[${idx}][stock_qty]" value="${v.stock_qty ?? 50}" min="0" required>
        </div>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeVariantRow(this)" title="Remove pack">✕</button>
    `;
    document.getElementById('variantsContainer').appendChild(div);
}

function escapeAttr(val) {
    return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function addVariantRow(weight, title, price, stock) {
    renderVariantRow({ weight_label: weight, title: title, price_bdt: price, compare_at_price_bdt: '', stock_qty: stock });
}

function removeVariantRow(btn) {
    const container = document.getElementById('variantsContainer');
    if (container.querySelectorAll('.variant-row').length <= 1) {
        alert('At least one pack variant is required.');
        return;
    }
    btn.closest('.variant-row').remove();
}

function insertTag(elId, openTag, closeTag) {
    const el = document.getElementById(elId);
    if (!el) return;
    const start = el.selectionStart || 0;
    const end = el.selectionEnd || 0;
    const selected = el.value.substring(start, end) || 'Text';
    el.value = el.value.substring(0, start) + openTag + selected + closeTag + el.value.substring(end);
    el.focus();
}

document.addEventListener('DOMContentLoaded', () => {
    initialVariants.forEach(renderVariantRow);

    const titleInput = document.getElementById('prodTitle');
    const slugPreview = document.getElementById('slugPreview');
    const seoTitleInput = document.getElementById('seoTitleInput');
    const seoDescInput = document.getElementById('seoDescInput');
    const shortDesc = document.getElementById('shortDesc');
    const seoPreviewTitle = document.getElementById('seoPreviewTitle');
    const seoPreviewDesc = document.getElementById('seoPreviewDesc');

    function syncPreviews() {
        const titleVal = titleInput?.value?.trim() || 'Product Title';
        if (slugPreview && !@json($isEdit)) {
            slugPreview.textContent = titleVal.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'product-slug';
        }
        if (seoPreviewTitle) {
            seoPreviewTitle.textContent = (seoTitleInput?.value?.trim()) || `${titleVal} | Dry Munch`;
        }
        if (seoPreviewDesc) {
            seoPreviewDesc.textContent = (seoDescInput?.value?.trim()) || (shortDesc?.value?.trim()) || 'Order pure sub-zero freeze-dried Bangladeshi superfoods...';
        }
    }

    [titleInput, seoTitleInput, seoDescInput, shortDesc].forEach(el => el?.addEventListener('input', syncPreviews));

    const catSelect = document.getElementById('categorySelect');
    const subSelect = document.getElementById('subCategorySelect');
    function filterSubs() {
        if (!catSelect || !subSelect) return;
        const pid = catSelect.value;
        Array.from(subSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !pid || opt.getAttribute('data-parent') === pid;
            opt.hidden = !match;
            if (!match && opt.selected) opt.selected = false;
        });
    }
    catSelect?.addEventListener('change', filterSubs);
    filterSubs();
});
</script>
@endpush
@endsection
