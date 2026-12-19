@extends('admin.layout')

@section('title', 'Shop & All Pages CMS — Dry Munch Admin')
@section('heading', 'Shop & All Pages CMS')
@section('subheading', 'Control Shop grid columns & product count, Left Sidebar filters, and every text across Product, Cart, Checkout, Tracking, Login & Signup pages')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') }}/category" data-preview-title="Live Shop Page Preview">👁 Preview Shop</button>
@endsection

@section('content')
@php
    $activeTab = request('tab', 'shop');
    $sb = $shop['sidebar'] ?? [];
    $mb = $shop['mid_banner'] ?? [];
    $pl = $shop['pledge'] ?? [];
    $fq = $shop['faq'] ?? [];
@endphp

<form method="POST" action="{{ route('admin.appearance.storefront.save') }}">
    @csrf
    <input type="hidden" name="_tab" id="dmActiveTabInput" value="{{ $activeTab }}">

    <div data-tab-group>
        <div class="dm-tabs" style="margin-bottom:18px;">
            <button type="button" class="dm-tab-btn {{ $activeTab === 'shop' ? 'active' : '' }}" data-tab-btn="shop" onclick="document.getElementById('dmActiveTabInput').value='shop'">1. Shop Grid &amp; Copy</button>
            <button type="button" class="dm-tab-btn {{ $activeTab === 'sidebar' ? 'active' : '' }}" data-tab-btn="sidebar" onclick="document.getElementById('dmActiveTabInput').value='sidebar'">2. Shop Left Sidebar</button>
            <button type="button" class="dm-tab-btn {{ $activeTab === 'product_detail' ? 'active' : '' }}" data-tab-btn="product_detail" onclick="document.getElementById('dmActiveTabInput').value='product_detail'">3. Product Detail Page</button>
            <button type="button" class="dm-tab-btn {{ $activeTab === 'cart' ? 'active' : '' }}" data-tab-btn="cart" onclick="document.getElementById('dmActiveTabInput').value='cart'">4. Cart Page</button>
            <button type="button" class="dm-tab-btn {{ $activeTab === 'checkout' ? 'active' : '' }}" data-tab-btn="checkout" onclick="document.getElementById('dmActiveTabInput').value='checkout'">5. Checkout Page</button>
            <button type="button" class="dm-tab-btn {{ $activeTab === 'other' ? 'active' : '' }}" data-tab-btn="other" onclick="document.getElementById('dmActiveTabInput').value='other'">6. Track / Login / Signup</button>
        </div>

        {{-- TAB 1: SHOP GRID & COPY --}}
        <div class="dm-tab-panel {{ $activeTab === 'shop' ? 'active' : '' }}" data-tab-panel="shop">
            <div class="card" style="border:2px solid #122911;background:#FBFDFB;">
                <div class="card-header">
                    <h2>Shop Product Grid &amp; Count Control</h2>
                    <span class="badge badge-green">Live Control</span>
                </div>
                <p class="help-text" style="margin-bottom:14px;">Set how many products appear per row (2, 3, or 4) and the exact number of products displayed per page.</p>
                <div class="form-row">
                    <div>
                        <label class="field">Products Per Row (Desktop)</label>
                        <select name="shop[desktop_columns]">
                            <option value="2" @selected((int)($shop['desktop_columns'] ?? 3) === 2)>2 Products / Row (Large)</option>
                            <option value="3" @selected((int)($shop['desktop_columns'] ?? 3) === 3)>3 Products / Row (Balanced)</option>
                            <option value="4" @selected((int)($shop['desktop_columns'] ?? 3) === 4)>4 Products / Row (Compact)</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Products Per Row (Mobile)</label>
                        <select name="shop[mobile_columns]">
                            <option value="1" @selected((int)($shop['mobile_columns'] ?? 2) === 1)>1 Product / Row</option>
                            <option value="2" @selected((int)($shop['mobile_columns'] ?? 2) === 2)>2 Products / Row</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Products Count Per Page (e.g. 3, 4, 6, 8, 12)</label>
                        <input type="number" name="shop[products_per_page]" value="{{ (int)($shop['products_per_page'] ?? 6) }}" min="1" max="100" required>
                    </div>
                    <div>
                        <label class="field">Display / Pagination Mode</label>
                        <select name="shop[pagination_mode]">
                            <option value="load_more" @selected(($shop['pagination_mode'] ?? 'load_more') === 'load_more')>Load More Button</option>
                            <option value="pagination" @selected(($shop['pagination_mode'] ?? '') === 'pagination')>Page Numbers (1, 2, 3...)</option>
                            <option value="fixed" @selected(($shop['pagination_mode'] ?? '') === 'fixed')>Fixed Limit (No Load More)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" style="margin-bottom:0;align-items:center;">
                    <div>
                        <label class="field">Default Selected Weight</label>
                        <input type="text" name="shop[default_weight]" value="{{ $shop['default_weight'] ?? '250g' }}">
                    </div>
                    <label class="dm-toggle" style="padding-top:18px;">
                        <input type="hidden" name="shop[default_in_stock_only]" value="0">
                        <input type="checkbox" name="shop[default_in_stock_only]" value="1" @checked(!empty($shop['default_in_stock_only']))>
                        <span class="dm-toggle-track"></span>
                        <span>Default "In Stock Only" ON</span>
                    </label>
                    <label class="dm-toggle" style="padding-top:18px;">
                        <input type="hidden" name="shop[default_no_sugar_only]" value="0">
                        <input type="checkbox" name="shop[default_no_sugar_only]" value="1" @checked(!empty($shop['default_no_sugar_only']))>
                        <span class="dm-toggle-track"></span>
                        <span>Default "0% Sugar Only" ON</span>
                    </label>
                </div>
            </div>

            <div class="card">
                <h2>Shop Page Header &amp; Badges</h2>
                <div class="form-row">
                    <div>
                        <label class="field">Desktop Heading / Eyebrow</label>
                        <input type="text" name="shop[eyebrow]" value="{{ $shop['eyebrow'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Mobile Title</label>
                        <input type="text" name="shop[mobile_title]" value="{{ $shop['mobile_title'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Mobile Subtitle</label>
                        <input type="text" name="shop[mobile_subtitle]" value="{{ $shop['mobile_subtitle'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Mobile Batch Label</label>
                        <input type="text" name="shop[batch_label]" value="{{ $shop['batch_label'] ?? 'BATCH' }}">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="field">Desktop Description</label>
                    <textarea name="shop[description]" rows="2">{{ $shop['description'] ?? '' }}</textarea>
                </div>
                <label class="field">Certification Badges (Right Side)</label>
                @foreach (($shop['badges'] ?? []) as $i => $badge)
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="shop_badge_title[]" value="{{ $badge['title'] ?? '' }}" placeholder="Badge Title">
                        <input type="text" name="shop_badge_sub[]" value="{{ $badge['subtitle'] ?? '' }}" placeholder="Badge Subtitle">
                        <select name="shop_badge_tone[]">
                            <option value="amber" @selected(($badge['tone'] ?? '') === 'amber')>Amber</option>
                            <option value="green" @selected(($badge['tone'] ?? 'green') === 'green')>Green</option>
                        </select>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <h2>Toolbar, Pills &amp; Product Card Labels</h2>
                <div style="margin-bottom:12px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[quick_pills_enabled]" value="0">
                        <input type="checkbox" name="shop[quick_pills_enabled]" value="1" @checked(!empty($shop['quick_pills_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Mobile Quick Pills (All / Mango / Pineapple / Chips)</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">All Pill</label><input type="text" name="shop[all_pill_label]" value="{{ $shop['all_pill_label'] ?? '' }}"></div>
                    <div><label class="field">Mango Pill</label><input type="text" name="shop[mango_pill_label]" value="{{ $shop['mango_pill_label'] ?? '' }}"></div>
                    <div><label class="field">Pineapple Pill</label><input type="text" name="shop[pineapple_pill_label]" value="{{ $shop['pineapple_pill_label'] ?? '' }}"></div>
                    <div><label class="field">Chips Pill</label><input type="text" name="shop[chips_pill_label]" value="{{ $shop['chips_pill_label'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">"Showing" Label</label><input type="text" name="shop[showing_label]" value="{{ $shop['showing_label'] ?? 'Showing' }}"></div>
                    <div><label class="field">"Harvest Items" Label</label><input type="text" name="shop[items_label]" value="{{ $shop['items_label'] ?? 'Harvest Items' }}"></div>
                    <div><label class="field">Search Placeholder</label><input type="text" name="shop[search_placeholder]" value="{{ $shop['search_placeholder'] ?? '' }}"></div>
                    <div><label class="field">Sort Label</label><input type="text" name="shop[sort_label]" value="{{ $shop['sort_label'] ?? 'Sort:' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">In Stock Pill</label><input type="text" name="shop[in_stock_label]" value="{{ $shop['in_stock_label'] ?? 'In Stock' }}"></div>
                    <div><label class="field">0% Sugar Pill</label><input type="text" name="shop[no_sugar_label]" value="{{ $shop['no_sugar_label'] ?? '0% Sugar' }}"></div>
                    <div><label class="field">All Categories Button</label><input type="text" name="shop[all_categories_label]" value="{{ $shop['all_categories_label'] ?? 'All Categories' }}"></div>
                    <div><label class="field">All Brands Option</label><input type="text" name="shop[all_brands_label]" value="{{ $shop['all_brands_label'] ?? 'All Brands' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">Load More Button</label><input type="text" name="shop[load_more_label]" value="{{ $shop['load_more_label'] ?? '' }}"></div>
                    <div><label class="field">Card "Select Portion"</label><input type="text" name="shop[select_portion_label]" value="{{ $shop['select_portion_label'] ?? 'Select Portion:' }}"></div>
                    <div><label class="field">Card "Total Price"</label><input type="text" name="shop[total_price_label]" value="{{ $shop['total_price_label'] ?? 'Total Price:' }}"></div>
                    <div><label class="field">Card "Add" Button</label><input type="text" name="shop[add_button_label]" value="{{ $shop['add_button_label'] ?? 'Add' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Card "Out of Stock"</label><input type="text" name="shop[out_of_stock_label]" value="{{ $shop['out_of_stock_label'] ?? 'Out of Stock' }}"></div>
                    <div><label class="field">Empty Filter Heading</label><input type="text" name="shop[empty_heading]" value="{{ $shop['empty_heading'] ?? '' }}"></div>
                    <div><label class="field">Empty Filter Description</label><input type="text" name="shop[empty_description]" value="{{ $shop['empty_description'] ?? '' }}"></div>
                    <div><label class="field">Reset Filters Button</label><input type="text" name="shop[reset_filters_label]" value="{{ $shop['reset_filters_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Mid-Page Advantage Banner</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[mid_banner][enabled]" value="0">
                        <input type="checkbox" name="shop[mid_banner][enabled]" value="1" @checked(!empty($mb['enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Banner</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Show After Rows</label><input type="number" name="shop[mid_banner][after_rows]" value="{{ (int)($mb['after_rows'] ?? 1) }}" min="1" max="10"></div>
                    <div><label class="field">Top Pill</label><input type="text" name="shop[mid_banner][pill]" value="{{ $mb['pill'] ?? '' }}"></div>
                    <div><label class="field">Highlights (comma separated)</label><input type="text" name="shop[mid_banner][highlights_csv]" value="{{ implode(', ', $mb['highlights'] ?? []) }}"></div>
                </div>
                <div style="margin-bottom:10px;"><label class="field">Heading</label><input type="text" name="shop[mid_banner][heading]" value="{{ $mb['heading'] ?? '' }}"></div>
                <div style="margin-bottom:12px;"><label class="field">Description</label><textarea name="shop[mid_banner][description]" rows="2">{{ $mb['description'] ?? '' }}</textarea></div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Card Label</label><input type="text" name="shop[mid_banner][conc_label]" value="{{ $mb['conc_label'] ?? '' }}"></div>
                    <div><label class="field">Raw Weight</label><input type="text" name="shop[mid_banner][raw_weight]" value="{{ $mb['raw_weight'] ?? '' }}"></div>
                    <div><label class="field">Raw Caption</label><input type="text" name="shop[mid_banner][raw_caption]" value="{{ $mb['raw_caption'] ?? '' }}"></div>
                    <div><label class="field">Dried Weight</label><input type="text" name="shop[mid_banner][dried_weight]" value="{{ $mb['dried_weight'] ?? '' }}"></div>
                    <div><label class="field">Dried Caption</label><input type="text" name="shop[mid_banner][dried_caption]" value="{{ $mb['dried_caption'] ?? '' }}"></div>
                    <div><label class="field">Footer Note</label><input type="text" name="shop[mid_banner][footer_note]" value="{{ $mb['footer_note'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Mobile Harvest Pledge Card</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[pledge][enabled]" value="0">
                        <input type="checkbox" name="shop[pledge][enabled]" value="1" @checked(!empty($pl['enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Pledge</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Title</label><input type="text" name="shop[pledge][title]" value="{{ $pl['title'] ?? '' }}"></div>
                    <div><label class="field">Subtitle</label><input type="text" name="shop[pledge][subtitle]" value="{{ $pl['subtitle'] ?? '' }}"></div>
                </div>
                @foreach (($pl['items'] ?? []) as $pItem)
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="pledge_title[]" value="{{ $pItem['title'] ?? '' }}" placeholder="Item Title">
                        <input type="text" name="pledge_sub[]" value="{{ $pItem['sub'] ?? '' }}" placeholder="Item Subtitle">
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Shop Page FAQ Section Heading</h2>
                    <a href="{{ route('admin.faqs') }}" class="btn btn-outline btn-sm">Manage FAQ Questions →</a>
                </div>
                <div style="margin-bottom:10px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[faq][enabled]" value="0">
                        <input type="checkbox" name="shop[faq][enabled]" value="1" @checked(!empty($fq['enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show FAQs on Shop Page</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Eyebrow</label><input type="text" name="shop[faq][eyebrow]" value="{{ $fq['eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Heading Line 1</label><input type="text" name="shop[faq][heading_1]" value="{{ $fq['heading_1'] ?? '' }}"></div>
                    <div><label class="field">Heading Line 2</label><input type="text" name="shop[faq][heading_2]" value="{{ $fq['heading_2'] ?? '' }}"></div>
                </div>
                <div><label class="field">Subtitle</label><textarea name="shop[faq][subtitle]" rows="2">{{ $fq['subtitle'] ?? '' }}</textarea></div>
            </div>
        </div>

        {{-- TAB 2: SHOP LEFT SIDEBAR --}}
        <div class="dm-tab-panel {{ $activeTab === 'sidebar' ? 'active' : '' }}" data-tab-panel="sidebar">
            <div class="card">
                <div class="card-header">
                    <h2>Left Filter Sidebar Master Control</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[sidebar][enabled]" value="0">
                        <input type="checkbox" name="shop[sidebar][enabled]" value="1" @checked(!empty($sb['enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Left Sidebar (Hide = Full-Width Grid)</span>
                    </label>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Sidebar Title</label><input type="text" name="shop[sidebar][title]" value="{{ $sb['title'] ?? 'Refine Harvest' }}"></div>
                    <div><label class="field">Reset Button Label</label><input type="text" name="shop[sidebar][reset_label]" value="{{ $sb['reset_label'] ?? 'Reset All' }}"></div>
                    <div><label class="field">Mobile Drawer Title</label><input type="text" name="shop[sidebar][mobile_drawer_title]" value="{{ $sb['mobile_drawer_title'] ?? 'Filter & Refine' }}"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Package Size Filter</h2>
                    <div class="inline-form">
                        <label class="dm-toggle">
                            <input type="hidden" name="shop[sidebar][package_enabled]" value="0">
                            <input type="checkbox" name="shop[sidebar][package_enabled]" value="1" @checked(!empty($sb['package_enabled']))>
                            <span class="dm-toggle-track"></span>
                            <span>Enabled</span>
                        </label>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addSbPkgRow()">+ Add Size</button>
                    </div>
                </div>
                <div style="margin-bottom:12px;max-width:340px;">
                    <label class="field">Section Title</label>
                    <input type="text" name="shop[sidebar][package_title]" value="{{ $sb['package_title'] ?? 'Package Size' }}">
                </div>
                <div id="sbPkgList" style="display:flex;flex-direction:column;gap:8px;">
                    @foreach (($sb['package_sizes'] ?? []) as $pkg)
                        <div class="sb-row" style="display:grid;grid-template-columns:120px 1fr 120px auto;gap:8px;align-items:center;">
                            <input type="text" name="sb_pkg_id[]" value="{{ $pkg['id'] ?? '' }}" placeholder="250g">
                            <input type="text" name="sb_pkg_label[]" value="{{ $pkg['label'] ?? '' }}" placeholder="250g Essential Pouch">
                            <input type="text" name="sb_pkg_badge[]" value="{{ $pkg['badge'] ?? '' }}" placeholder="250g">
                            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Health &amp; Bioactive Focus Filter</h2>
                    <div class="inline-form">
                        <label class="dm-toggle">
                            <input type="hidden" name="shop[sidebar][focus_enabled]" value="0">
                            <input type="checkbox" name="shop[sidebar][focus_enabled]" value="1" @checked(!empty($sb['focus_enabled']))>
                            <span class="dm-toggle-track"></span>
                            <span>Enabled</span>
                        </label>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addSbFocusRow()">+ Add Focus</button>
                    </div>
                </div>
                <div style="margin-bottom:12px;max-width:340px;">
                    <label class="field">Section Title</label>
                    <input type="text" name="shop[sidebar][focus_title]" value="{{ $sb['focus_title'] ?? 'Health & Bioactive Focus' }}">
                </div>
                <div id="sbFocusList" style="display:flex;flex-direction:column;gap:8px;">
                    @foreach (($sb['health_focus'] ?? []) as $item)
                        <div class="sb-row" style="display:grid;grid-template-columns:130px 1fr 1fr auto;gap:8px;align-items:center;">
                            <input type="text" name="sb_focus_id[]" value="{{ $item['id'] ?? '' }}" placeholder="immunity">
                            <input type="text" name="sb_focus_label[]" value="{{ $item['label'] ?? '' }}" placeholder="Immunity & Vitamin C">
                            <input type="text" name="sb_focus_sub[]" value="{{ $item['sub'] ?? '' }}" placeholder="Antioxidant & Cellular Defense">
                            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Price Range Filter</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[sidebar][price_enabled]" value="0">
                        <input type="checkbox" name="shop[sidebar][price_enabled]" value="1" @checked(!empty($sb['price_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Enabled</span>
                    </label>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Section Title</label><input type="text" name="shop[sidebar][price_title]" value="{{ $sb['price_title'] ?? 'Price Range' }}"></div>
                    <div><label class="field">Minimum Price (৳)</label><input type="number" name="shop[sidebar][price_min]" value="{{ (int)($sb['price_min'] ?? 300) }}" min="0"></div>
                    <div><label class="field">Slider Step (৳)</label><input type="number" name="shop[sidebar][price_step]" value="{{ (int)($sb['price_step'] ?? 20) }}" min="1"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Orchard Harvest Region Filter</h2>
                    <div class="inline-form">
                        <label class="dm-toggle">
                            <input type="hidden" name="shop[sidebar][regions_enabled]" value="0">
                            <input type="checkbox" name="shop[sidebar][regions_enabled]" value="1" @checked(!empty($sb['regions_enabled']))>
                            <span class="dm-toggle-track"></span>
                            <span>Enabled</span>
                        </label>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addSbRegionRow()">+ Add Region</button>
                    </div>
                </div>
                <div style="margin-bottom:12px;max-width:340px;">
                    <label class="field">Section Title</label>
                    <input type="text" name="shop[sidebar][regions_title]" value="{{ $sb['regions_title'] ?? 'Orchard Harvest Region' }}">
                </div>
                <div id="sbRegionList" style="display:flex;flex-direction:column;gap:8px;">
                    @foreach (($sb['regions'] ?? []) as $reg)
                        <div class="sb-row" style="display:grid;grid-template-columns:130px 1fr 1fr auto;gap:8px;align-items:center;">
                            <input type="text" name="sb_region_id[]" value="{{ $reg['id'] ?? '' }}" placeholder="rajshahi">
                            <input type="text" name="sb_region_label[]" value="{{ $reg['label'] ?? '' }}" placeholder="Rajshahi Mango Orchards">
                            <input type="text" name="sb_region_sub[]" value="{{ $reg['sub'] ?? '' }}" placeholder="Amrapali & Fazli">
                            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Bottom Dark Purity Card</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="shop[sidebar][lab_enabled]" value="0">
                        <input type="checkbox" name="shop[sidebar][lab_enabled]" value="1" @checked(!empty($sb['lab_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Enabled</span>
                    </label>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Card Title</label><input type="text" name="shop[sidebar][lab_title]" value="{{ $sb['lab_title'] ?? 'Lab-Tested Purity' }}"></div>
                    <div><label class="field">Description</label><textarea name="shop[sidebar][lab_description]" rows="2">{{ $sb['lab_description'] ?? '' }}</textarea></div>
                </div>
            </div>
        </div>

        {{-- TAB 3: PRODUCT DETAIL PAGE --}}
        <div class="dm-tab-panel {{ $activeTab === 'product_detail' ? 'active' : '' }}" data-tab-panel="product_detail">
            <div class="card">
                <h2>Product Hero Labels &amp; CTAs</h2>
                <div class="form-row">
                    <div><label class="field">VAT Note</label><input type="text" name="product_detail[vat_note]" value="{{ $productDetail['vat_note'] ?? '' }}"></div>
                    <div><label class="field">Pack Note</label><input type="text" name="product_detail[pack_note]" value="{{ $productDetail['pack_note'] ?? '' }}"></div>
                    <div><label class="field">Default Gallery Badge</label><input type="text" name="product_detail[gallery_badge_default]" value="{{ $productDetail['gallery_badge_default'] ?? '' }}"></div>
                    <div><label class="field">Review Count Suffix</label><input type="text" name="product_detail[verified_reviews_suffix]" value="{{ $productDetail['verified_reviews_suffix'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:14px;">
                    <div><label class="field">Add to Cart Button</label><input type="text" name="product_detail[add_to_cart_label]" value="{{ $productDetail['add_to_cart_label'] ?? '' }}"></div>
                    <div><label class="field">Instant Order Button</label><input type="text" name="product_detail[buy_now_label]" value="{{ $productDetail['buy_now_label'] ?? '' }}"></div>
                    <div><label class="field">Mobile Sticky Eyebrow</label><input type="text" name="product_detail[mobile_instant_eyebrow]" value="{{ $productDetail['mobile_instant_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Mobile Sticky Sub</label><input type="text" name="product_detail[mobile_instant_sub]" value="{{ $productDetail['mobile_instant_sub'] ?? '' }}"></div>
                </div>
                <label class="field">3 Guarantee Badges</label>
                @foreach (($productDetail['guarantees'] ?? []) as $g)
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="pd_guarantee_title[]" value="{{ $g['title'] ?? '' }}" placeholder="Title">
                        <input type="text" name="pd_guarantee_sub[]" value="{{ $g['subtitle'] ?? '' }}" placeholder="Mobile Subtitle">
                        <input type="text" name="pd_guarantee_dsub[]" value="{{ $g['desktopSubtitle'] ?? '' }}" placeholder="Desktop Subtitle">
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Nutrition &amp; Retention Section</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="product_detail[nutrition_enabled]" value="0">
                        <input type="checkbox" name="product_detail[nutrition_enabled]" value="1" @checked(!empty($productDetail['nutrition_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Section</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Eyebrow</label><input type="text" name="product_detail[nutrition_eyebrow]" value="{{ $productDetail['nutrition_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Heading</label><input type="text" name="product_detail[nutrition_heading]" value="{{ $productDetail['nutrition_heading'] ?? '' }}"></div>
                </div>
                <div style="margin-bottom:10px;"><label class="field">Lead Paragraph</label><textarea name="product_detail[nutrition_lead]" rows="2">{{ $productDetail['nutrition_lead'] ?? '' }}</textarea></div>
                <div class="form-row">
                    <div><label class="field">Retention Card Title</label><input type="text" name="product_detail[retention_title]" value="{{ $productDetail['retention_title'] ?? '' }}"></div>
                    <div><label class="field">Retention Subtitle</label><input type="text" name="product_detail[retention_sub]" value="{{ $productDetail['retention_sub'] ?? '' }}"></div>
                    <div><label class="field">Lab Note</label><input type="text" name="product_detail[retention_lab_note]" value="{{ $productDetail['retention_lab_note'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Nutrition Facts Title</label><input type="text" name="product_detail[nutrition_facts_title]" value="{{ $productDetail['nutrition_facts_title'] ?? '' }}"></div>
                    <div><label class="field">Nutrition Badge</label><input type="text" name="product_detail[nutrition_badge]" value="{{ $productDetail['nutrition_badge'] ?? '' }}"></div>
                    <div><label class="field">Default Serving Meta</label><input type="text" name="product_detail[nutrition_meta_default]" value="{{ $productDetail['nutrition_meta_default'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Related Products &amp; Reviews Sections</h2>
                <div class="form-row">
                    <label class="dm-toggle"><input type="hidden" name="product_detail[related_enabled]" value="0"><input type="checkbox" name="product_detail[related_enabled]" value="1" @checked(!empty($productDetail['related_enabled']))><span class="dm-toggle-track"></span><span>Show Related Products</span></label>
                    <label class="dm-toggle"><input type="hidden" name="product_detail[reviews_enabled]" value="0"><input type="checkbox" name="product_detail[reviews_enabled]" value="1" @checked(!empty($productDetail['reviews_enabled']))><span class="dm-toggle-track"></span><span>Show Customer Reviews</span></label>
                </div>
                <div class="form-row">
                    <div><label class="field">Related Eyebrow</label><input type="text" name="product_detail[related_eyebrow]" value="{{ $productDetail['related_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Related Heading</label><input type="text" name="product_detail[related_heading]" value="{{ $productDetail['related_heading'] ?? '' }}"></div>
                    <div><label class="field">Related Subtitle</label><input type="text" name="product_detail[related_sub]" value="{{ $productDetail['related_sub'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Reviews Eyebrow</label><input type="text" name="product_detail[reviews_eyebrow]" value="{{ $productDetail['reviews_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Reviews Heading</label><input type="text" name="product_detail[reviews_heading]" value="{{ $productDetail['reviews_heading'] ?? '' }}"></div>
                    <div><label class="field">Write Review Button</label><input type="text" name="product_detail[write_review_label]" value="{{ $productDetail['write_review_label'] ?? '' }}"></div>
                </div>
            </div>
        </div>

        {{-- TAB 4: CART PAGE --}}
        <div class="dm-tab-panel {{ $activeTab === 'cart' ? 'active' : '' }}" data-tab-panel="cart">
            <div class="card">
                <h2>Cart Header &amp; Empty State</h2>
                <div class="form-row">
                    <div><label class="field">Page Heading</label><input type="text" name="cart[title]" value="{{ $cart['title'] ?? '' }}"></div>
                    <div><label class="field">Top Right Badge Text</label><input type="text" name="cart[top_badge_text]" value="{{ $cart['top_badge_text'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Empty Cart Title</label><input type="text" name="cart[empty_title]" value="{{ $cart['empty_title'] ?? '' }}"></div>
                    <div><label class="field">Empty Cart Subtitle</label><input type="text" name="cart[empty_subtitle]" value="{{ $cart['empty_subtitle'] ?? '' }}"></div>
                    <div><label class="field">Empty CTA Button</label><input type="text" name="cart[empty_cta_label]" value="{{ $cart['empty_cta_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Free Delivery Booster &amp; Voucher Card</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="cart[booster_enabled]" value="0">
                        <input type="checkbox" name="cart[booster_enabled]" value="1" @checked(!empty($cart['booster_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Booster</span>
                    </label>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Booster Product</label>
                        <select name="cart[booster_product_slug]">
                            @foreach ($products as $prod)
                                <option value="{{ $prod->slug }}" @selected(($cart['booster_product_slug'] ?? '') === $prod->slug)>{{ $prod->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label class="field">Booster Title</label><input type="text" name="cart[booster_product_title]" value="{{ $cart['booster_product_title'] ?? '' }}"></div>
                    <div><label class="field">Weight</label><input type="text" name="cart[booster_product_weight]" value="{{ $cart['booster_product_weight'] ?? '250g' }}"></div>
                    <div><label class="field">Price (৳)</label><input type="number" name="cart[booster_product_price]" value="{{ (int)($cart['booster_product_price'] ?? 450) }}" min="1"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">Booster Pill</label><input type="text" name="cart[booster_pill]" value="{{ $cart['booster_pill'] ?? '' }}"></div>
                    <div><label class="field">Unlocked Pill</label><input type="text" name="cart[booster_unlocked_pill]" value="{{ $cart['booster_unlocked_pill'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Voucher Title</label><input type="text" name="cart[voucher_title]" value="{{ $cart['voucher_title'] ?? '' }}"></div>
                    <div><label class="field">Voucher Subtitle</label><input type="text" name="cart[voucher_subtitle]" value="{{ $cart['voucher_subtitle'] ?? '' }}"></div>
                    <div><label class="field">Placeholder</label><input type="text" name="cart[voucher_placeholder]" value="{{ $cart['voucher_placeholder'] ?? '' }}"></div>
                    <div><label class="field">Apply Button</label><input type="text" name="cart[voucher_apply_label]" value="{{ $cart['voucher_apply_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Order Summary Labels</h2>
                <div class="form-row">
                    <div><label class="field">Summary Title</label><input type="text" name="cart[summary_title]" value="{{ $cart['summary_title'] ?? '' }}"></div>
                    <div><label class="field">Subtotal Label</label><input type="text" name="cart[subtotal_label]" value="{{ $cart['subtotal_label'] ?? '' }}"></div>
                    <div><label class="field">Air-Seal Label</label><input type="text" name="cart[air_seal_label]" value="{{ $cart['air_seal_label'] ?? '' }}"></div>
                    <div><label class="field">Air-Seal Badge</label><input type="text" name="cart[air_seal_badge]" value="{{ $cart['air_seal_badge'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Delivery Label</label><input type="text" name="cart[delivery_label]" value="{{ $cart['delivery_label'] ?? '' }}"></div>
                    <div><label class="field">Delivery Badge</label><input type="text" name="cart[delivery_calc_badge]" value="{{ $cart['delivery_calc_badge'] ?? '' }}"></div>
                    <div><label class="field">Total Label</label><input type="text" name="cart[estimated_total_label]" value="{{ $cart['estimated_total_label'] ?? '' }}"></div>
                    <div><label class="field">Checkout CTA</label><input type="text" name="cart[checkout_cta_label]" value="{{ $cart['checkout_cta_label'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-top:10px;margin-bottom:0;">
                    <div><label class="field">Total Helper Note</label><input type="text" name="cart[estimated_total_note]" value="{{ $cart['estimated_total_note'] ?? '' }}"></div>
                    <div><label class="field">OTP Note</label><input type="text" name="cart[otp_note]" value="{{ $cart['otp_note'] ?? '' }}"></div>
                    <div><label class="field">SSL Badge Text</label><input type="text" name="cart[ssl_badge_text]" value="{{ $cart['ssl_badge_text'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Traceable Harvest Journey (3 Cards)</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="cart[journey_enabled]" value="0">
                        <input type="checkbox" name="cart[journey_enabled]" value="1" @checked(!empty($cart['journey_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Enabled</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Title</label><input type="text" name="cart[journey_title]" value="{{ $cart['journey_title'] ?? '' }}"></div>
                    <div><label class="field">Right Badge</label><input type="text" name="cart[journey_badge]" value="{{ $cart['journey_badge'] ?? '' }}"></div>
                </div>
                @foreach (($cart['journey_cards'] ?? []) as $jc)
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="cart_journey_icon[]" value="{{ $jc['icon'] ?? '' }}" placeholder="Icon" style="max-width:75px;">
                        <input type="text" name="cart_journey_title[]" value="{{ $jc['title'] ?? '' }}" placeholder="Title">
                        <input type="text" name="cart_journey_desc[]" value="{{ $jc['description'] ?? '' }}" placeholder="Desktop description">
                        <input type="text" name="cart_journey_msub[]" value="{{ $jc['mobileSubtitle'] ?? '' }}" placeholder="Mobile subtitle">
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Why Families Choose Dry Munch (3 Cards)</h2>
                    <label class="dm-toggle">
                        <input type="hidden" name="cart[why_enabled]" value="0">
                        <input type="checkbox" name="cart[why_enabled]" value="1" @checked(!empty($cart['why_enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Enabled</span>
                    </label>
                </div>
                <div class="form-row">
                    <div><label class="field">Eyebrow</label><input type="text" name="cart[why_eyebrow]" value="{{ $cart['why_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Heading</label><input type="text" name="cart[why_heading]" value="{{ $cart['why_heading'] ?? '' }}"></div>
                    <div><label class="field">Mobile Heading</label><input type="text" name="cart[why_mobile_heading]" value="{{ $cart['why_mobile_heading'] ?? '' }}"></div>
                </div>
                <div style="margin-bottom:12px;"><label class="field">Subtitle</label><textarea name="cart[why_subtitle]" rows="2">{{ $cart['why_subtitle'] ?? '' }}</textarea></div>
                @foreach (($cart['why_cards'] ?? []) as $wc)
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="cart_why_icon[]" value="{{ $wc['icon'] ?? '' }}" placeholder="Icon" style="max-width:75px;">
                        <input type="text" name="cart_why_title[]" value="{{ $wc['title'] ?? '' }}" placeholder="Card Title">
                        <input type="text" name="cart_why_desc[]" value="{{ $wc['description'] ?? '' }}" placeholder="Description">
                        <input type="text" name="cart_why_cta[]" value="{{ $wc['ctaLabel'] ?? '' }}" placeholder="Optional Link Label">
                        <input type="text" name="cart_why_href[]" value="{{ $wc['ctaHref'] ?? '' }}" placeholder="/nutrition-science">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TAB 5: CHECKOUT PAGE --}}
        <div class="dm-tab-panel {{ $activeTab === 'checkout' ? 'active' : '' }}" data-tab-panel="checkout">
            <div class="card">
                <h2>Checkout Header &amp; Steps</h2>
                <div class="form-row">
                    <div><label class="field">Step 1</label><input type="text" name="checkout[step1_label]" value="{{ $checkout['step1_label'] ?? '' }}"></div>
                    <div><label class="field">Step 2</label><input type="text" name="checkout[step2_label]" value="{{ $checkout['step2_label'] ?? '' }}"></div>
                    <div><label class="field">Step 3</label><input type="text" name="checkout[step3_label]" value="{{ $checkout['step3_label'] ?? '' }}"></div>
                    <div><label class="field">Step 4</label><input type="text" name="checkout[step4_label]" value="{{ $checkout['step4_label'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Eyebrow</label><input type="text" name="checkout[eyebrow]" value="{{ $checkout['eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Heading</label><input type="text" name="checkout[heading]" value="{{ $checkout['heading'] ?? '' }}"></div>
                    <div><label class="field">Subtitle</label><input type="text" name="checkout[subtitle]" value="{{ $checkout['subtitle'] ?? '' }}"></div>
                    <div><label class="field">Dispatch Pill</label><input type="text" name="checkout[dispatch_pill]" value="{{ $checkout['dispatch_pill'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Contact, OTP &amp; Address Form Labels</h2>
                <div class="form-row">
                    <div><label class="field">Contact Title</label><input type="text" name="checkout[contact_title]" value="{{ $checkout['contact_title'] ?? '' }}"></div>
                    <div><label class="field">Contact Subtitle</label><input type="text" name="checkout[contact_subtitle]" value="{{ $checkout['contact_subtitle'] ?? '' }}"></div>
                    <div><label class="field">OTP Box Title</label><input type="text" name="checkout[otp_box_title]" value="{{ $checkout['otp_box_title'] ?? '' }}"></div>
                    <div><label class="field">OTP Box Subtitle</label><input type="text" name="checkout[otp_box_subtitle]" value="{{ $checkout['otp_box_subtitle'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">Email Label</label><input type="text" name="checkout[email_label]" value="{{ $checkout['email_label'] ?? '' }}"></div>
                    <div><label class="field">Email Help</label><input type="text" name="checkout[email_help]" value="{{ $checkout['email_help'] ?? '' }}"></div>
                    <div><label class="field">Address Title</label><input type="text" name="checkout[address_title]" value="{{ $checkout['address_title'] ?? '' }}"></div>
                    <div><label class="field">Address Subtitle</label><input type="text" name="checkout[address_subtitle]" value="{{ $checkout['address_subtitle'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Street Label</label><input type="text" name="checkout[street_label]" value="{{ $checkout['street_label'] ?? '' }}"></div>
                    <div><label class="field">Street Placeholder</label><input type="text" name="checkout[street_placeholder]" value="{{ $checkout['street_placeholder'] ?? '' }}"></div>
                    <div><label class="field">District Label</label><input type="text" name="checkout[district_label]" value="{{ $checkout['district_label'] ?? '' }}"></div>
                    <div><label class="field">Thana Label</label><input type="text" name="checkout[thana_label]" value="{{ $checkout['thana_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Delivery Zones &amp; Payment Options Copy</h2>
                <div class="form-row">
                    <div><label class="field">Delivery Title</label><input type="text" name="checkout[delivery_title]" value="{{ $checkout['delivery_title'] ?? '' }}"></div>
                    <div><label class="field">Delivery Subtitle</label><input type="text" name="checkout[delivery_subtitle]" value="{{ $checkout['delivery_subtitle'] ?? '' }}"></div>
                    <div><label class="field">Delivery Badge</label><input type="text" name="checkout[delivery_badge]" value="{{ $checkout['delivery_badge'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">Dhaka Title</label><input type="text" name="checkout[dhaka_title]" value="{{ $checkout['dhaka_title'] ?? '' }}"></div>
                    <div><label class="field">Dhaka Description</label><input type="text" name="checkout[dhaka_desc]" value="{{ $checkout['dhaka_desc'] ?? '' }}"></div>
                    <div><label class="field">Outside Dhaka Title</label><input type="text" name="checkout[outside_title]" value="{{ $checkout['outside_title'] ?? '' }}"></div>
                    <div><label class="field">Outside Dhaka Desc</label><input type="text" name="checkout[outside_desc]" value="{{ $checkout['outside_desc'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">COD Title</label><input type="text" name="checkout[cod_title]" value="{{ $checkout['cod_title'] ?? '' }}"></div>
                    <div><label class="field">COD Badge</label><input type="text" name="checkout[cod_badge]" value="{{ $checkout['cod_badge'] ?? '' }}"></div>
                    <div><label class="field">COD Desc</label><input type="text" name="checkout[cod_desc]" value="{{ $checkout['cod_desc'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <div><label class="field">bKash Title</label><input type="text" name="checkout[bkash_title]" value="{{ $checkout['bkash_title'] ?? '' }}"></div>
                    <div><label class="field">bKash Badge</label><input type="text" name="checkout[bkash_badge]" value="{{ $checkout['bkash_badge'] ?? '' }}"></div>
                    <div><label class="field">bKash Desc</label><input type="text" name="checkout[bkash_desc]" value="{{ $checkout['bkash_desc'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Nagad Title</label><input type="text" name="checkout[nagad_title]" value="{{ $checkout['nagad_title'] ?? '' }}"></div>
                    <div><label class="field">Nagad Desc</label><input type="text" name="checkout[nagad_desc]" value="{{ $checkout['nagad_desc'] ?? '' }}"></div>
                    <div><label class="field">Card Title</label><input type="text" name="checkout[card_title]" value="{{ $checkout['card_title'] ?? '' }}"></div>
                    <div><label class="field">Card Desc</label><input type="text" name="checkout[card_desc]" value="{{ $checkout['card_desc'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Checkout Summary, Help Box &amp; Receipt</h2>
                <div class="form-row">
                    <div><label class="field">Rider Note Title</label><input type="text" name="checkout[rider_note_title]" value="{{ $checkout['rider_note_title'] ?? '' }}"></div>
                    <div><label class="field">Basket Title</label><input type="text" name="checkout[basket_title]" value="{{ $checkout['basket_title'] ?? '' }}"></div>
                    <div><label class="field">Edit Cart Label</label><input type="text" name="checkout[edit_cart_label]" value="{{ $checkout['edit_cart_label'] ?? '' }}"></div>
                    <div><label class="field">Place Order CTA</label><input type="text" name="checkout[place_order_label]" value="{{ $checkout['place_order_label'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <label class="dm-toggle"><input type="hidden" name="checkout[vacuum_box_enabled]" value="0"><input type="checkbox" name="checkout[vacuum_box_enabled]" value="1" @checked(!empty($checkout['vacuum_box_enabled']))><span class="dm-toggle-track"></span><span>Show Dark Vacuum Box</span></label>
                    <div><label class="field">Vacuum Box Eyebrow</label><input type="text" name="checkout[vacuum_box_eyebrow]" value="{{ $checkout['vacuum_box_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Vacuum Box Text</label><input type="text" name="checkout[vacuum_box_text]" value="{{ $checkout['vacuum_box_text'] ?? '' }}"></div>
                </div>
                <div class="form-row">
                    <label class="dm-toggle"><input type="hidden" name="checkout[help_box_enabled]" value="0"><input type="checkbox" name="checkout[help_box_enabled]" value="1" @checked(!empty($checkout['help_box_enabled']))><span class="dm-toggle-track"></span><span>Show Instant Help Box</span></label>
                    <div><label class="field">Help Box Title</label><input type="text" name="checkout[help_box_title]" value="{{ $checkout['help_box_title'] ?? '' }}"></div>
                    <div><label class="field">Help Box Text</label><input type="text" name="checkout[help_box_text]" value="{{ $checkout['help_box_text'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Guarantee Note</label><input type="text" name="checkout[guarantee_note]" value="{{ $checkout['guarantee_note'] ?? '' }}"></div>
                    <div><label class="field">Thank You Prefix</label><input type="text" name="checkout[thank_you_heading_prefix]" value="{{ $checkout['thank_you_heading_prefix'] ?? 'Thank You' }}"></div>
                    <div><label class="field">Badge (Paid)</label><input type="text" name="checkout[thank_you_badge_paid]" value="{{ $checkout['thank_you_badge_paid'] ?? '' }}"></div>
                    <div><label class="field">Badge (Unpaid)</label><input type="text" name="checkout[thank_you_badge_unpaid]" value="{{ $checkout['thank_you_badge_unpaid'] ?? '' }}"></div>
                </div>
            </div>
        </div>

        {{-- TAB 6: TRACK / LOGIN / SIGNUP / CMS --}}
        <div class="dm-tab-panel {{ $activeTab === 'other' ? 'active' : '' }}" data-tab-panel="other">
            <div class="card">
                <h2>Order Tracking Page (/help-orders)</h2>
                <div class="form-row">
                    <div><label class="field">Eyebrow</label><input type="text" name="other[track_eyebrow]" value="{{ $other['track_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Heading</label><input type="text" name="other[track_heading]" value="{{ $other['track_heading'] ?? '' }}"></div>
                    <div><label class="field">Track Button</label><input type="text" name="other[track_btn_label]" value="{{ $other['track_btn_label'] ?? '' }}"></div>
                </div>
                <div style="margin-bottom:10px;"><label class="field">Subtitle</label><textarea name="other[track_subtitle]" rows="2">{{ $other['track_subtitle'] ?? '' }}</textarea></div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Order Ref Label</label><input type="text" name="other[order_ref_label]" value="{{ $other['order_ref_label'] ?? '' }}"></div>
                    <div><label class="field">Phone Label</label><input type="text" name="other[phone_label]" value="{{ $other['phone_label'] ?? '' }}"></div>
                    <div><label class="field">Help Banner Title</label><input type="text" name="other[help_banner_title]" value="{{ $other['help_banner_title'] ?? '' }}"></div>
                    <div><label class="field">Continue Shopping CTA</label><input type="text" name="other[continue_shopping_label]" value="{{ $other['continue_shopping_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>Login Page (/login) &amp; Signup Page (/signup)</h2>
                <div class="form-row">
                    <div><label class="field">Login Eyebrow</label><input type="text" name="other[login_eyebrow]" value="{{ $other['login_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Login Heading</label><input type="text" name="other[login_heading]" value="{{ $other['login_heading'] ?? '' }}"></div>
                    <div><label class="field">Login Subtitle</label><input type="text" name="other[login_subtitle]" value="{{ $other['login_subtitle'] ?? '' }}"></div>
                    <div><label class="field">Login Button</label><input type="text" name="other[login_btn_label]" value="{{ $other['login_btn_label'] ?? '' }}"></div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Signup Eyebrow</label><input type="text" name="other[signup_eyebrow]" value="{{ $other['signup_eyebrow'] ?? '' }}"></div>
                    <div><label class="field">Signup Heading</label><input type="text" name="other[signup_heading]" value="{{ $other['signup_heading'] ?? '' }}"></div>
                    <div><label class="field">Signup Subtitle</label><input type="text" name="other[signup_subtitle]" value="{{ $other['signup_subtitle'] ?? '' }}"></div>
                    <div><label class="field">Signup Button</label><input type="text" name="other[signup_btn_label]" value="{{ $other['signup_btn_label'] ?? '' }}"></div>
                </div>
            </div>

            <div class="card">
                <h2>CMS Pages Bottom Buttons (/our-story, /nutrition-science, etc.)</h2>
                <p class="help-text" style="margin-bottom:10px;">Edit individual CMS page titles and content inside <a href="{{ route('admin.pages') }}" style="font-weight:700;text-decoration:underline;color:#122911;">Page Builder</a>.</p>
                <div style="margin-bottom:10px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="other[cms_show_bottom_ctas]" value="0">
                        <input type="checkbox" name="other[cms_show_bottom_ctas]" value="1" @checked(!empty($other['cms_show_bottom_ctas']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Bottom CTA Buttons on CMS Pages</span>
                    </label>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div><label class="field">Primary Button Label</label><input type="text" name="other[cms_primary_cta_label]" value="{{ $other['cms_primary_cta_label'] ?? '' }}"></div>
                    <div><label class="field">Primary Button Link</label><input type="text" name="other[cms_primary_cta_href]" value="{{ $other['cms_primary_cta_href'] ?? '/category' }}"></div>
                    <div><label class="field">Secondary Button Label</label><input type="text" name="other[cms_secondary_cta_label]" value="{{ $other['cms_secondary_cta_label'] ?? '' }}"></div>
                    <div><label class="field">Secondary Button Link</label><input type="text" name="other[cms_secondary_cta_href]" value="{{ $other['cms_secondary_cta_href'] ?? '/help-orders' }}"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;position:sticky;bottom:14px;z-index:20;box-shadow:0 10px 28px rgba(18,41,17,0.12);">
        <span style="font-size:13px;color:#646B61;">Changes publish live to the Next.js storefront immediately after saving.</span>
        <button type="submit" class="btn btn-primary btn-lg">Save All Storefront Page Settings</button>
    </div>
</form>

@push('scripts')
<script>
function addSbPkgRow() {
    const el = document.createElement('div');
    el.className = 'sb-row';
    el.style.cssText = 'display:grid;grid-template-columns:120px 1fr 120px auto;gap:8px;align-items:center;';
    el.innerHTML = `<input type="text" name="sb_pkg_id[]" placeholder="1kg"><input type="text" name="sb_pkg_label[]" placeholder="1kg Bulk Jar"><input type="text" name="sb_pkg_badge[]" placeholder="1kg"><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>`;
    document.getElementById('sbPkgList').appendChild(el);
}
function addSbFocusRow() {
    const el = document.createElement('div');
    el.className = 'sb-row';
    el.style.cssText = 'display:grid;grid-template-columns:130px 1fr 1fr auto;gap:8px;align-items:center;';
    el.innerHTML = `<input type="text" name="sb_focus_id[]" placeholder="kids"><input type="text" name="sb_focus_label[]" placeholder="Kids Healthy Snack"><input type="text" name="sb_focus_sub[]" placeholder="0% Sugar & Soft Crunch"><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>`;
    document.getElementById('sbFocusList').appendChild(el);
}
function addSbRegionRow() {
    const el = document.createElement('div');
    el.className = 'sb-row';
    el.style.cssText = 'display:grid;grid-template-columns:130px 1fr 1fr auto;gap:8px;align-items:center;';
    el.innerHTML = `<input type="text" name="sb_region_id[]" placeholder="barishal"><input type="text" name="sb_region_label[]" placeholder="Barishal Orchards"><input type="text" name="sb_region_sub[]" placeholder="Guava & Coconut"><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.sb-row').remove()">✕</button>`;
    document.getElementById('sbRegionList').appendChild(el);
}
</script>
@endpush
@endsection
