@extends('admin.layout')

@section('title', 'Logo, Favicon & Menu Builder — Dry Munch Admin')
@section('heading', 'Logo, Favicon, Menu & Footer Builder')
@section('subheading', 'Upload your Store Logo & Favicon, reorder navigation menus with 1 click, and customize Topbar & Footer')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}" data-preview-title="Header, Logo & Menu Live Preview">👁 Live Preview</button>
@endsection

@section('content')
@php
    $navItems = $navbar['nav_items'] ?? [];
    $legalLinks = $footer['legal_links'] ?? [];
    $logoUrl = $navbar['logo_url'] ?? '';
    $faviconUrl = $navbar['favicon_url'] ?? '';
    $menuCatalog = [
        'categories' => $categories->map(fn ($cat) => [
            'id' => $cat->id,
            'name' => $cat->name,
            'slug' => $cat->slug,
            'href' => '/category?cat=' . $cat->slug,
            'children' => $cat->children->map(fn ($sub) => [
                'id' => $sub->id,
                'name' => $sub->name,
                'slug' => $sub->slug,
                'href' => '/category?sub=' . $sub->slug,
            ])->values()->all(),
        ])->values()->all(),
        'subcategories' => $subcategories->map(fn ($sub) => [
            'id' => $sub->id,
            'name' => $sub->name,
            'slug' => $sub->slug,
            'parentName' => $sub->parent?->name ?? '',
            'href' => '/category?sub=' . $sub->slug,
        ])->values()->all(),
        'pages' => $cmsPages->map(fn ($p) => [
            'label' => \Illuminate\Support\Str::limit($p->title, 26, ''),
            'title' => $p->title,
            'href' => '/' . $p->slug,
        ])->values()->all(),
        'shortcuts' => [
            ['label' => 'Home', 'href' => '/'],
            ['label' => 'Shop Superfoods', 'href' => '/category'],
            ['label' => 'Track Order', 'href' => '/help-orders'],
        ],
        'manageCategoriesUrl' => route('admin.categories'),
    ];
@endphp

<form method="POST" action="{{ route('admin.appearance.header_footer.save') }}" enctype="multipart/form-data">
    @csrf

    <div data-tab-group>
        <div class="dm-tabs">
            <button type="button" class="dm-tab-btn active" data-tab-btn="branding">1. Logo &amp; Favicon</button>
            <button type="button" class="dm-tab-btn" data-tab-btn="menus">2. Menu Builder</button>
            <button type="button" class="dm-tab-btn" data-tab-btn="topbar">3. Top Announcement Bar</button>
            <button type="button" class="dm-tab-btn" data-tab-btn="footer">4. Footer &amp; Contact</button>
        </div>

        {{-- TAB 1: Logo & Favicon --}}
        <div class="dm-tab-panel active" data-tab-panel="branding">
            <div class="grid grid-2">
                <div class="card">
                    <div class="card-header">
                        <h2>Store Brand Logo</h2>
                        <span class="badge badge-green">Header &amp; Invoices</span>
                    </div>

                    <div class="dm-dropzone" style="margin-bottom:12px;">
                        <div class="dm-dropzone-preview" style="width:92px;height:56px;">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="Brand Logo" style="object-fit:contain;padding:4px;">
                            @else
                                <span>Default</span>
                            @endif
                        </div>
                        <div class="dm-dropzone-meta">
                            <strong>Upload Custom Brand Logo</strong>
                            <span data-file-label>Transparent PNG or SVG recommended (max 3MB)</span>
                        </div>
                        <input type="file" name="logo_file" accept="image/*">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="field">Or Paste Logo Image URL</label>
                        <input type="text" name="navbar[logo_url]" value="{{ $logoUrl }}" placeholder="Leave blank for default Dry Munch logo">
                    </div>

                    <label class="dm-toggle" style="margin-bottom:14px;">
                        <input type="checkbox" name="remove_logo" value="1">
                        <span class="dm-toggle-track"></span>
                        <span>Reset to original Dry Munch logo</span>
                    </label>

                    <div class="form-row" style="margin-bottom:0;">
                        <div>
                            <label class="field">Brand Name</label>
                            <input type="text" name="navbar[brand_name]" value="{{ $navbar['brand_name'] ?? 'Dry Munch' }}">
                        </div>
                        <div>
                            <label class="field">Brand Subtitle</label>
                            <input type="text" name="navbar[brand_subtitle]" value="{{ $navbar['brand_subtitle'] ?? 'PURE BENGAL HARVEST' }}">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Browser Favicon</h2>
                        <span class="badge badge-amber">Browser Tab Icon</span>
                    </div>

                    <div style="background:#EAE8E0;border-radius:12px;padding:10px 12px 0;margin-bottom:14px;">
                        <div style="display:inline-flex;align-items:center;gap:8px;background:#FFF;padding:7px 14px;border-radius:10px 10px 0 0;font-size:12px;font-weight:700;color:#122911;">
                            @if ($faviconUrl)
                                <img src="{{ $faviconUrl }}" alt="Favicon" style="width:16px;height:16px;object-fit:contain;">
                            @else
                                <span style="width:16px;height:16px;border-radius:4px;background:#122911;color:#F5A623;display:inline-flex;align-items:center;justify-content:center;font-size:9px;font-weight:800;">D</span>
                            @endif
                            <span>{{ $navbar['brand_name'] ?? 'Dry Munch' }} — Online Store</span>
                        </div>
                    </div>

                    <div class="dm-dropzone" style="margin-bottom:12px;">
                        <div class="dm-dropzone-preview" style="width:56px;height:56px;">
                            @if ($faviconUrl)
                                <img src="{{ $faviconUrl }}" alt="Favicon" style="object-fit:contain;padding:6px;">
                            @else
                                <span>ICO/PNG</span>
                            @endif
                        </div>
                        <div class="dm-dropzone-meta">
                            <strong>Upload Browser Favicon</strong>
                            <span data-file-label>32×32 or 64×64 PNG, ICO, SVG, or WebP (max 1MB)</span>
                        </div>
                        <input type="file" name="favicon_file" accept=".png,.ico,.svg,.webp,.jpg,.jpeg,image/*">
                    </div>

                    <div style="margin-bottom:12px;">
                        <label class="field">Or Paste Favicon URL</label>
                        <input type="text" name="navbar[favicon_url]" value="{{ $faviconUrl }}" placeholder="https://... or /storage/branding/...">
                    </div>

                    <label class="dm-toggle">
                        <input type="checkbox" name="remove_favicon" value="1">
                        <span class="dm-toggle-track"></span>
                        <span>Reset to default favicon</span>
                    </label>
                </div>
            </div>

            <div class="card">
                <h2>Navbar Search, Labels &amp; Mobile Bottom Bar</h2>
                <div class="form-row">
                    <div>
                        <label class="field">Search Bar Placeholder</label>
                        <input type="text" name="navbar[search_placeholder]" value="{{ $navbar['search_placeholder'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Guarantee Badge Text</label>
                        <input type="text" name="navbar[guarantee_badge]" value="{{ $navbar['guarantee_badge'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Help &amp; Orders Label</label>
                        <input type="text" name="navbar[help_orders_label]" value="{{ $navbar['help_orders_label'] ?? 'Help & Orders' }}">
                    </div>
                    <div>
                        <label class="field">Help Hours Text</label>
                        <input type="text" name="navbar[help_orders_hours]" value="{{ $navbar['help_orders_hours'] ?? '9 AM - 10 PM' }}">
                    </div>
                    <div>
                        <label class="field">Cart Label</label>
                        <input type="text" name="navbar[cart_label]" value="{{ $navbar['cart_label'] ?? 'Cart' }}">
                    </div>
                </div>
                <div style="padding-top:12px;border-top:1px solid #EFECE3;">
                    <label class="field">Mobile Bottom Navigation Labels &amp; Links (5 Tabs)</label>
                    @foreach (($navbar['bottom_nav'] ?? []) as $bItem)
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                            <input type="hidden" name="bottom_nav_id[]" value="{{ $bItem['id'] ?? '' }}">
                            <input type="text" name="bottom_nav_label[]" value="{{ $bItem['label'] ?? '' }}" placeholder="Tab Label">
                            <input type="text" name="bottom_nav_href[]" value="{{ $bItem['href'] ?? '/' }}" placeholder="/path">
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- TAB 2: Interactive Menu Builder --}}
        <div class="dm-tab-panel" data-tab-panel="menus">
            <div class="grid-studio">
                <div class="card">
                    <div class="card-header">
                        <h2>Main Header Navigation Menu</h2>
                        <div class="inline-form" style="gap:8px;">
                            <span class="badge badge-amber">Dropdown Submenus Supported</span>
                            <span class="badge badge-green">Live Reorder</span>
                        </div>
                    </div>

                    <div id="menuPreviewBar" style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 12px;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:12px;margin-bottom:14px;"></div>

                    <div id="headerMenuList" style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;">
                        @foreach ($navItems as $i => $item)
                            @php
                                $itemChildren = is_array($item['children'] ?? null) ? $item['children'] : [];
                            @endphp
                            <div class="menu-item-row" style="border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;padding:10px;">
                                <div class="menu-parent-bar" style="display:grid;grid-template-columns:auto 1fr 1fr auto auto;gap:8px;align-items:center;">
                                    <div class="inline-form" style="gap:4px;">
                                        <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, -1)" title="Move up">↑</button>
                                        <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, 1)" title="Move down">↓</button>
                                    </div>
                                    <input type="text" data-role="nav-label" name="nav_items[{{ $i }}][label]" value="{{ $item['label'] ?? '' }}" placeholder="Menu Label" oninput="refreshMenuTargetsAndPreview()">
                                    <input type="text" data-role="nav-href" name="nav_items[{{ $i }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/path or #" oninput="refreshMenuTargetsAndPreview()">
                                    <button type="button" data-role="submenu-toggle-btn" class="btn btn-outline btn-sm" onclick="toggleSubmenuPicker(this)" title="Pick dropdown submenu items in 1 click">{{ count($itemChildren) > 0 ? '+ Submenu (' . count($itemChildren) . ')' : '+ Submenu' }}</button>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeMenuRow(this)" title="Remove menu item">✕</button>
                                </div>
                                <div class="submenu-picker" style="display:none;margin-top:8px;padding:10px 12px;border:1px solid #EFE2CE;border-radius:10px;background:#FDF8EE;"></div>
                                <div class="submenu-list" style="margin-top:8px;margin-left:24px;padding-left:12px;border-left:3px solid #E5A93D;display:{{ !empty($itemChildren) ? 'flex' : 'none' }};flex-direction:column;gap:6px;">
                                    @foreach ($itemChildren as $j => $child)
                                        <div class="submenu-item-row" style="display:grid;grid-template-columns:auto auto 1fr 1fr auto;gap:6px;align-items:center;padding:6px 8px;border:1px solid #EFE2CE;border-radius:9px;background:#FFF;">
                                            <span style="color:#8B5E2B;font-weight:800;font-size:13px;" title="Dropdown child">↳</span>
                                            <div class="inline-form" style="gap:3px;">
                                                <button type="button" class="btn btn-outline btn-sm" style="padding:4px 7px;" onclick="moveSubmenuRow(this, -1)" title="Move up">↑</button>
                                                <button type="button" class="btn btn-outline btn-sm" style="padding:4px 7px;" onclick="moveSubmenuRow(this, 1)" title="Move down">↓</button>
                                            </div>
                                            <input type="text" data-role="sub-label" name="nav_items[{{ $i }}][children][{{ $j }}][label]" value="{{ $child['label'] ?? '' }}" placeholder="Submenu Label" oninput="refreshMenuTargetsAndPreview()">
                                            <input type="text" data-role="sub-href" name="nav_items[{{ $i }}][children][{{ $j }}][href]" value="{{ $child['href'] ?? '' }}" placeholder="/path" oninput="refreshMenuTargetsAndPreview()">
                                            <button type="button" class="btn btn-danger btn-sm" onclick="removeSubmenuRow(this)" title="Remove submenu item">✕</button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div style="padding-top:16px;border-top:1px solid #EFECE3;">
                        <div class="card-header" style="border:none;padding-bottom:6px;margin-bottom:6px;">
                            <h2 style="font-size:14px;">Footer Legal &amp; Policy Links</h2>
                            <button type="button" class="btn btn-outline btn-sm" onclick="addFooterLinkRow('','')">+ Add Footer Link</button>
                        </div>
                        <div id="footerLinksList" style="display:flex;flex-direction:column;gap:8px;">
                            @foreach ($legalLinks as $link)
                                <div class="footer-link-row" style="display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:center;">
                                    <input type="text" name="legal_label[]" value="{{ $link['label'] ?? '' }}" placeholder="Link Label">
                                    <input type="text" name="legal_href[]" value="{{ $link['href'] ?? '' }}" placeholder="/route">
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.footer-link-row').remove()">✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <div class="card">
                        <h2>Quick Add to Menu</h2>
                        <p class="help-text" style="margin-bottom:10px;">Choose where new links should be inserted — top-level or inside any parent dropdown submenu.</p>

                        <div style="margin-bottom:14px;padding:10px;border:1px solid #EFE2CE;border-radius:10px;background:#FDF6EB;">
                            <label class="field" for="menuAddTarget" style="color:#8B5E2B;margin-bottom:6px;">Target Menu Position</label>
                            <select id="menuAddTarget">
                                <option value="">Top-Level Main Menu</option>
                            </select>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label class="field">Store Shortcuts</label>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                <button type="button" class="btn btn-outline btn-sm" onclick="addHeaderMenuItem('Home', '/')">+ Home</button>
                                <button type="button" class="btn btn-outline btn-sm" onclick="addHeaderMenuItem('Shop Superfoods', '/category')">+ Shop All</button>
                                <button type="button" class="btn btn-outline btn-sm" onclick="addHeaderMenuItem('Track Order', '/help-orders')">+ Track Order</button>
                            </div>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label class="field">Categories (Top-Level)</label>
                            @if ($categories->isNotEmpty())
                                <div style="display:flex;flex-direction:column;gap:6px;max-height:200px;overflow-y:auto;">
                                    @foreach ($categories as $cat)
                                        @php
                                            $catSubsPayload = $cat->children->map(fn ($sub) => [
                                                'label' => $sub->name,
                                                'href' => '/category?sub=' . $sub->slug,
                                            ])->values()->toArray();
                                        @endphp
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;padding:7px 10px;border:1px solid #ECE8DF;border-radius:9px;background:#FAF9F5;font-size:12.5px;">
                                            <span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>{{ $cat->name }}</strong> <small style="color:#646B61;">/category?cat={{ $cat->slug }}</small></span>
                                            <div class="inline-form" style="gap:4px;flex-shrink:0;">
                                                <button type="button" class="btn btn-outline btn-sm" onclick="addHeaderMenuItem({{ json_encode($cat->name) }}, {{ json_encode('/category?cat=' . $cat->slug) }})">+ Add</button>
                                                @if ($cat->children->isNotEmpty())
                                                    <button type="button" class="btn btn-amber btn-sm" title="Add category with all active sub-categories as dropdown" onclick="addCategoryWithSubs({{ json_encode($cat->name) }}, {{ json_encode('/category?cat=' . $cat->slug) }}, {{ json_encode($catSubsPayload) }})">+ With Subs</button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="help-text" style="margin:0;">No active top-level categories yet. <a href="{{ route('admin.categories') }}" style="color:#122911;font-weight:700;text-decoration:underline;">Create Categories</a></p>
                            @endif
                        </div>

                        <div style="margin-bottom:14px;">
                            <label class="field">Sub-Categories</label>
                            @if ($subcategories->isNotEmpty())
                                <div style="display:flex;flex-direction:column;gap:6px;max-height:190px;overflow-y:auto;">
                                    @foreach ($subcategories as $sub)
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 10px;border:1px solid #EFE2CE;border-radius:9px;background:#FDF6EB;font-size:12.5px;">
                                            <span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                                <strong>{{ $sub->name }}</strong>
                                                <small style="color:#8B5E2B;font-weight:700;">↳ {{ $sub->parent->name ?? 'Parent' }}</small>
                                                <small style="color:#646B61;display:block;">/category?sub={{ $sub->slug }}</small>
                                            </span>
                                            <button type="button" class="btn btn-outline btn-sm" style="flex-shrink:0;" onclick="addHeaderMenuItem({{ json_encode($sub->name) }}, {{ json_encode('/category?sub=' . $sub->slug) }})">+ Add</button>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="help-text" style="margin:0;">No active sub-categories yet. <a href="{{ route('admin.categories') }}" style="color:#122911;font-weight:700;text-decoration:underline;">Manage Categories &amp; Sub-Categories</a></p>
                            @endif
                        </div>

                        <div style="margin-bottom:14px;">
                            <label class="field">Published CMS Pages</label>
                            <div style="display:flex;flex-direction:column;gap:6px;max-height:190px;overflow-y:auto;">
                                @foreach ($cmsPages as $p)
                                    <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 10px;border:1px solid #ECE8DF;border-radius:9px;background:#FAF9F5;font-size:12.5px;">
                                        <span><strong>{{ $p->title }}</strong> <small style="color:#646B61;">/{{ $p->slug }}</small></span>
                                        <button type="button" class="btn btn-outline btn-sm" onclick="addHeaderMenuItem({{ json_encode(\Illuminate\Support\Str::limit($p->title, 26, '')) }}, {{ json_encode('/' . $p->slug) }})">+ Add</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div style="padding-top:12px;border-top:1px solid #EFECE3;">
                            <label class="field">Add Custom Link</label>
                            <input id="customMenuLabel" type="text" placeholder="Label (e.g. Wholesale)" style="margin-bottom:8px;">
                            <input id="customMenuHref" type="text" placeholder="URL (e.g. /wholesale or # for dropdown parent)" style="margin-bottom:8px;">
                            <button type="button" class="btn btn-amber btn-sm" style="width:100%;" onclick="addCustomMenuItem()">+ Add Custom Link to Menu</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: Top Announcement Bar --}}
        <div class="dm-tab-panel" data-tab-panel="topbar">
            <div class="card">
                <h2>Top Announcement Strip</h2>
                <div style="margin-bottom:16px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="topbar[enabled]" value="0">
                        <input type="checkbox" name="topbar[enabled]" value="1" @checked(!empty($topbar['enabled']))>
                        <span class="dm-toggle-track"></span>
                        <span>Show Top Announcement Bar across Storefront</span>
                    </label>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Hotline Label</label>
                        <input type="text" name="topbar[hotline_label]" value="{{ $topbar['hotline_label'] ?? 'Order Hotline:' }}">
                    </div>
                    <div>
                        <label class="field">Hotline Phone</label>
                        <input type="text" name="topbar[hotline_phone]" value="{{ $topbar['hotline_phone'] ?? '+880 1711-234567' }}">
                    </div>
                </div>
                <div>
                    <label class="field">Promo Banner Text</label>
                    <input type="text" name="topbar[promo_text]" value="{{ $topbar['promo_text'] ?? '' }}">
                </div>
            </div>
        </div>

        {{-- TAB 4: Footer & Contact Info --}}
        <div class="dm-tab-panel" data-tab-panel="footer">
            <div class="card">
                <h2>Footer Company Details &amp; Dispatch Info</h2>
                <div style="margin-bottom:12px;">
                    <label class="field">Brand Story Blurb</label>
                    <textarea name="footer[brand_description]" rows="2">{{ $footer['brand_description'] ?? '' }}</textarea>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Office Name</label>
                        <input type="text" name="footer[office_name]" value="{{ $footer['office_name'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Address Line 1</label>
                        <input type="text" name="footer[address_line_1]" value="{{ $footer['address_line_1'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Address Line 2</label>
                        <input type="text" name="footer[address_line_2]" value="{{ $footer['address_line_2'] ?? '' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Support Email</label>
                        <input type="email" name="footer[email]" value="{{ $footer['email'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Support Phone</label>
                        <input type="text" name="footer[phone]" value="{{ $footer['phone'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Copyright Line</label>
                        <input type="text" name="footer[copyright]" value="{{ $footer['copyright'] ?? '' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Dhaka Dispatch Title</label>
                        <input type="text" name="footer[dispatch_dhaka_title]" value="{{ $footer['dispatch_dhaka_title'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Dhaka Dispatch Text</label>
                        <input type="text" name="footer[dispatch_dhaka_text]" value="{{ $footer['dispatch_dhaka_text'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Nationwide Dispatch Title</label>
                        <input type="text" name="footer[dispatch_outside_title]" value="{{ $footer['dispatch_outside_title'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Nationwide Dispatch Text</label>
                        <input type="text" name="footer[dispatch_outside_text]" value="{{ $footer['dispatch_outside_text'] ?? '' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Column 2 Heading</label>
                        <input type="text" name="footer[col2_heading]" value="{{ $footer['col2_heading'] ?? '8 Signature Fruits' }}">
                    </div>
                    <div>
                        <label class="field">Dispatch Heading</label>
                        <input type="text" name="footer[dispatch_heading]" value="{{ $footer['dispatch_heading'] ?? 'Dispatch & Delivery' }}">
                    </div>
                    <div>
                        <label class="field">Office Heading</label>
                        <input type="text" name="footer[office_heading]" value="{{ $footer['office_heading'] ?? 'Corporate Office' }}">
                    </div>
                    <div>
                        <label class="field">Payment Bar Heading</label>
                        <input type="text" name="footer[payment_heading]" value="{{ $footer['payment_heading'] ?? 'Accepted Payment Methods in Bangladesh:' }}">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="field">Dispatch Note (below delivery cards)</label>
                    <input type="text" name="footer[dispatch_note]" value="{{ $footer['dispatch_note'] ?? '' }}">
                </div>
                <div style="margin-bottom:14px;padding-top:12px;border-top:1px solid #EFECE3;">
                    <div class="card-header" style="border:none;padding-bottom:6px;margin-bottom:6px;">
                        <h2 style="font-size:14px;">Footer Column 2 Quick Links</h2>
                        <button type="button" class="btn btn-outline btn-sm" onclick="addQuickLinkRow('','')">+ Add Quick Link</button>
                    </div>
                    <div id="footerQuickLinksList" style="display:flex;flex-direction:column;gap:8px;">
                        @foreach (($footer['quick_links'] ?? []) as $qLink)
                            <div class="quick-link-row" style="display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:center;">
                                <input type="text" name="quick_label[]" value="{{ $qLink['label'] ?? '' }}" placeholder="Product / Link Label">
                                <input type="text" name="quick_href[]" value="{{ $qLink['href'] ?? '' }}" placeholder="/category/product/...">
                                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.quick-link-row').remove()">✕</button>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="form-row" style="margin-bottom:0;">
                    <div>
                        <label class="field">Trust Badges (comma separated)</label>
                        <input type="text" name="footer[badges_csv]" value="{{ implode(', ', $footer['badges'] ?? []) }}">
                    </div>
                    <div>
                        <label class="field">Payment Badges (comma separated)</label>
                        <input type="text" name="footer[payment_methods_csv]" value="{{ implode(', ', $footer['payment_methods'] ?? []) }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;position:sticky;bottom:14px;z-index:20;box-shadow:0 10px 28px rgba(18,41,17,0.12);">
        <span style="font-size:13px;color:#646B61;">Changes publish live to the Next.js storefront immediately after saving.</span>
        <button type="submit" class="btn btn-primary btn-lg">Save Logo, Favicon, Menu &amp; Footer</button>
    </div>
</form>

@push('scripts')
<script>
const menuCatalog = @json($menuCatalog);

function escapeMenuAttr(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function escapeMenuHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function detectParentCategory(parentRow) {
    if (!parentRow || !Array.isArray(menuCatalog?.categories)) return null;
    const rawHref = (parentRow.querySelector('input[data-role="nav-href"]')?.value || '').trim();
    const rawLabel = (parentRow.querySelector('input[data-role="nav-label"]')?.value || '').trim().toLowerCase();

    if (rawHref.startsWith('/category')) {
        const qIdx = rawHref.indexOf('?');
        if (qIdx >= 0) {
            const params = new URLSearchParams(rawHref.slice(qIdx + 1));
            const catSlug = (params.get('cat') || params.get('category') || '').trim().toLowerCase();
            if (catSlug) {
                const bySlug = menuCatalog.categories.find((c) => String(c.slug).toLowerCase() === catSlug);
                if (bySlug) return bySlug;
            }
        }
    }

    if (rawLabel) {
        const byName = menuCatalog.categories.find((c) => String(c.name).trim().toLowerCase() === rawLabel);
        if (byName) return byName;
    }

    return null;
}

function getRowChildHrefs(parentRow) {
    const map = new Map();
    if (!parentRow) return map;
    parentRow.querySelectorAll('.submenu-item-row').forEach((r) => {
        const href = (r.querySelector('input[data-role="sub-href"]')?.value || '').trim();
        if (href) map.set(href, r);
    });
    return map;
}

function makePickerPill(label, href, isAdded, parentRow, extraSub = '') {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.style.cssText = isAdded
        ? 'display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:8px;border:1px solid #122911;background:#122911;color:#FFF;font-size:12px;font-weight:700;cursor:pointer;transition:all 0.12s;'
        : 'display:inline-flex;align-items:center;gap:4px;padding:5px 10px;border-radius:8px;border:1px solid #DDD5C5;background:#FFF;color:#122911;font-size:12px;font-weight:600;cursor:pointer;transition:all 0.12s;';
    btn.innerHTML = `${isAdded ? '✓' : '+'} ${escapeMenuHtml(label)}${extraSub ? ` <small style="opacity:0.7;font-weight:500;">${escapeMenuHtml(extraSub)}</small>` : ''}`;
    btn.title = isAdded ? 'Already added — click to remove from submenu' : `Click to add "${label}" (${href})`;
    btn.addEventListener('click', () => {
        toggleChildItemOnParent(parentRow, label, href);
    });
    return btn;
}

function toggleChildItemOnParent(parentRow, label, href) {
    if (!parentRow) return;
    const targetHref = String(href ?? '').trim();
    const existingMap = getRowChildHrefs(parentRow);
    if (targetHref && existingMap.has(targetHref)) {
        const existingRow = existingMap.get(targetHref);
        const subList = existingRow.closest('.submenu-list');
        existingRow.remove();
        if (subList && subList.querySelectorAll('.submenu-item-row').length === 0) {
            subList.style.display = 'none';
        }
        reindexMenuInputs();
        refreshMenuTargetsAndPreview();
        return;
    }
    appendChildToParentRow(parentRow, label, href, false);
}

function addAllChildrenToParent(parentRow, catId) {
    const cat = (menuCatalog?.categories || []).find((c) => Number(c.id) === Number(catId));
    if (!cat || !Array.isArray(cat.children)) return;
    const existingMap = getRowChildHrefs(parentRow);
    cat.children.forEach((sub) => {
        if (!existingMap.has(sub.href)) {
            appendChildToParentRow(parentRow, sub.name, sub.href, false);
        }
    });
    renderSubmenuPicker(parentRow);
}

function buildPickerSection(title, items, existingMap, parentRow, subKey = '') {
    const wrap = document.createElement('div');
    wrap.style.marginTop = '8px';
    const lbl = document.createElement('div');
    lbl.style.cssText = 'font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#646B61;margin-bottom:5px;';
    lbl.textContent = title;
    wrap.appendChild(lbl);

    const pillRow = document.createElement('div');
    pillRow.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;';
    items.forEach((it) => {
        const displayLabel = it.name || it.label || '';
        const extra = subKey && it[subKey] ? `(${it[subKey]})` : '';
        pillRow.appendChild(makePickerPill(displayLabel, it.href, existingMap.has(it.href), parentRow, extra));
    });
    wrap.appendChild(pillRow);
    return wrap;
}

function renderSubmenuPicker(parentRow) {
    const picker = parentRow?.querySelector('.submenu-picker');
    if (!picker) return;
    const keepMoreOpen = Boolean(picker.querySelector('details[data-picker-more]')?.open);

    picker.innerHTML = '';
    const existingMap = getRowChildHrefs(parentRow);
    const matchedCat = detectParentCategory(parentRow);
    const hasMatchedChildren = Boolean(matchedCat && Array.isArray(matchedCat.children) && matchedCat.children.length > 0);

    // Header
    const head = document.createElement('div');
    head.style.cssText = 'display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;';

    const titleEl = document.createElement('div');
    titleEl.style.cssText = 'font-size:12.5px;font-weight:800;color:#122911;';
    if (matchedCat) {
        titleEl.textContent = `Child Sub-Categories of "${matchedCat.name}"`;
    } else {
        titleEl.textContent = 'Click any item below to add/remove as dropdown submenu';
    }
    head.appendChild(titleEl);

    const actions = document.createElement('div');
    actions.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;align-items:center;';

    if (hasMatchedChildren && matchedCat.children.length >= 2) {
        const addAllBtn = document.createElement('button');
        addAllBtn.type = 'button';
        addAllBtn.className = 'btn btn-amber btn-sm';
        addAllBtn.textContent = '+ Add All Children';
        addAllBtn.addEventListener('click', () => addAllChildrenToParent(parentRow, matchedCat.id));
        actions.appendChild(addAllBtn);
    }

    const customBtn = document.createElement('button');
    customBtn.type = 'button';
    customBtn.className = 'btn btn-outline btn-sm';
    customBtn.textContent = '+ Blank Custom Link';
    customBtn.addEventListener('click', () => appendChildToParentRow(parentRow, '', '', true));
    actions.appendChild(customBtn);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn btn-outline btn-sm';
    closeBtn.style.padding = '4px 8px';
    closeBtn.textContent = 'Close ✕';
    closeBtn.addEventListener('click', () => {
        picker.style.display = 'none';
    });
    actions.appendChild(closeBtn);

    head.appendChild(actions);
    picker.appendChild(head);

    // Section A: Smart parent-category children
    if (matchedCat) {
        if (hasMatchedChildren) {
            const subPillRow = document.createElement('div');
            subPillRow.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;margin-bottom:6px;';
            matchedCat.children.forEach((sub) => {
                subPillRow.appendChild(makePickerPill(sub.name, sub.href, existingMap.has(sub.href), parentRow));
            });
            picker.appendChild(subPillRow);
            const hint = document.createElement('div');
            hint.style.cssText = 'font-size:11px;color:#8B5E2B;margin-bottom:4px;';
            hint.textContent = 'Tip: Click a pill to add it right below, or click a green ✓ pill to remove it.';
            picker.appendChild(hint);
        } else {
            const emptyNote = document.createElement('div');
            emptyNote.style.cssText = 'font-size:12px;color:#8B5E2B;background:#FFF;border:1px dashed #E5A93D;border-radius:8px;padding:7px 10px;margin-bottom:6px;';
            emptyNote.innerHTML = `No child sub-categories under "<strong>${escapeMenuHtml(matchedCat.name)}</strong>" yet. <a href="${escapeMenuAttr(menuCatalog.manageCategoriesUrl || '/admin/categories')}" style="color:#122911;font-weight:800;text-decoration:underline;">Create Sub-Categories →</a>`;
            picker.appendChild(emptyNote);
        }
    }

    // Section B: All other items (collapsed under <details> if Section A matched children)
    const buildMoreContent = () => {
        const box = document.createElement('div');
        const otherSubs = (menuCatalog?.subcategories || []).filter(
            (s) => !hasMatchedChildren || !matchedCat.children.some((mc) => mc.href === s.href)
        );
        if (otherSubs.length > 0) {
            box.appendChild(buildPickerSection('Sub-Categories', otherSubs, existingMap, parentRow, 'parentName'));
        }
        if ((menuCatalog?.categories || []).length > 0) {
            box.appendChild(buildPickerSection('Top-Level Categories', menuCatalog.categories, existingMap, parentRow));
        }
        const pagesAndShortcuts = [
            ...(menuCatalog?.shortcuts || []),
            ...(menuCatalog?.pages || []),
        ];
        if (pagesAndShortcuts.length > 0) {
            box.appendChild(buildPickerSection('CMS Pages & Shortcuts', pagesAndShortcuts, existingMap, parentRow));
        }
        return box;
    };

    if (hasMatchedChildren) {
        const details = document.createElement('details');
        details.setAttribute('data-picker-more', '1');
        details.open = keepMoreOpen;
        details.style.cssText = 'margin-top:6px;padding-top:6px;border-top:1px solid #EFE2CE;';
        const summary = document.createElement('summary');
        summary.style.cssText = 'cursor:pointer;font-size:11.5px;font-weight:700;color:#646B61;user-select:none;';
        summary.textContent = 'More options: Other Sub-Categories, Categories & Pages';
        details.appendChild(summary);
        details.appendChild(buildMoreContent());
        picker.appendChild(details);
    } else {
        picker.appendChild(buildMoreContent());
    }
}

function toggleSubmenuPicker(btn) {
    const parentRow = btn.closest('.menu-item-row');
    const picker = parentRow?.querySelector('.submenu-picker');
    if (!parentRow || !picker) return;
    const willOpen = picker.style.display === 'none' || picker.style.display === '';

    document.querySelectorAll('#headerMenuList .submenu-picker').forEach((p) => {
        if (p !== picker) p.style.display = 'none';
    });

    if (willOpen) {
        picker.style.display = 'block';
        renderSubmenuPicker(parentRow);
        const allRows = Array.from(document.querySelectorAll('#headerMenuList .menu-item-row'));
        const idx = allRows.indexOf(parentRow);
        const targetSelect = document.getElementById('menuAddTarget');
        if (targetSelect && idx >= 0) {
            targetSelect.value = String(idx);
        }
    } else {
        picker.style.display = 'none';
    }
}

function updateParentSubmenuBadges() {
    document.querySelectorAll('#headerMenuList .menu-item-row').forEach((row) => {
        const btn = row.querySelector('button[data-role="submenu-toggle-btn"]');
        const count = row.querySelectorAll('.submenu-item-row').length;
        if (btn) {
            btn.textContent = count > 0 ? `+ Submenu (${count})` : '+ Submenu';
        }
        const picker = row.querySelector('.submenu-picker');
        if (picker && picker.style.display !== 'none') {
            renderSubmenuPicker(row);
        }
    });
}

function flashExistingRow(el, focusSelector) {
    const prevBorder = el.style.borderColor;
    const prevBg = el.style.background;
    el.style.borderColor = '#E5A93D';
    el.style.background = '#FDF6EB';
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    el.querySelector(focusSelector)?.focus();
    setTimeout(() => {
        el.style.borderColor = prevBorder || '#E5E0D5';
        el.style.background = prevBg || '#FAF9F5';
    }, 1200);
}

function createSubmenuRowEl(label, href) {
    const row = document.createElement('div');
    row.className = 'submenu-item-row';
    row.style.cssText = 'display:grid;grid-template-columns:auto auto 1fr 1fr auto;gap:6px;align-items:center;padding:6px 8px;border:1px solid #EFE2CE;border-radius:9px;background:#FFF;';
    row.innerHTML = `
        <span style="color:#8B5E2B;font-weight:800;font-size:13px;" title="Dropdown child">↳</span>
        <div class="inline-form" style="gap:3px;">
            <button type="button" class="btn btn-outline btn-sm" style="padding:4px 7px;" onclick="moveSubmenuRow(this, -1)" title="Move up">↑</button>
            <button type="button" class="btn btn-outline btn-sm" style="padding:4px 7px;" onclick="moveSubmenuRow(this, 1)" title="Move down">↓</button>
        </div>
        <input type="text" data-role="sub-label" value="${escapeMenuAttr(label)}" placeholder="Submenu Label" oninput="refreshMenuTargetsAndPreview()">
        <input type="text" data-role="sub-href" value="${escapeMenuAttr(href)}" placeholder="/path" oninput="refreshMenuTargetsAndPreview()">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeSubmenuRow(this)" title="Remove submenu item">✕</button>
    `;
    return row;
}

function createParentMenuRowEl(label, href, children = []) {
    const row = document.createElement('div');
    row.className = 'menu-item-row';
    row.style.cssText = 'border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;padding:10px;';
    row.innerHTML = `
        <div class="menu-parent-bar" style="display:grid;grid-template-columns:auto 1fr 1fr auto auto;gap:8px;align-items:center;">
            <div class="inline-form" style="gap:4px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, -1)" title="Move up">↑</button>
                <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, 1)" title="Move down">↓</button>
            </div>
            <input type="text" data-role="nav-label" value="${escapeMenuAttr(label)}" placeholder="Menu Label" oninput="refreshMenuTargetsAndPreview()">
            <input type="text" data-role="nav-href" value="${escapeMenuAttr(href)}" placeholder="/path or #" oninput="refreshMenuTargetsAndPreview()">
            <button type="button" data-role="submenu-toggle-btn" class="btn btn-outline btn-sm" onclick="toggleSubmenuPicker(this)" title="Pick dropdown submenu items in 1 click">+ Submenu</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeMenuRow(this)" title="Remove menu item">✕</button>
        </div>
        <div class="submenu-picker" style="display:none;margin-top:8px;padding:10px 12px;border:1px solid #EFE2CE;border-radius:10px;background:#FDF8EE;"></div>
        <div class="submenu-list" style="margin-top:8px;margin-left:24px;padding-left:12px;border-left:3px solid #E5A93D;display:none;flex-direction:column;gap:6px;"></div>
    `;
    if (Array.isArray(children) && children.length > 0) {
        const subList = row.querySelector('.submenu-list');
        subList.style.display = 'flex';
        children.forEach((c) => {
            subList.appendChild(createSubmenuRowEl(c.label || '', c.href || ''));
        });
    }
    return row;
}

function appendChildToParentRow(parentRow, label, href, focusOnAdd = false) {
    if (!parentRow) return;
    const subList = parentRow.querySelector('.submenu-list');
    if (!subList) return;
    const targetHref = String(href ?? '').trim();
    if (targetHref !== '') {
        const existingChild = Array.from(subList.querySelectorAll('.submenu-item-row')).find((r) => {
            const input = r.querySelector('input[data-role="sub-href"]');
            return input && input.value.trim() === targetHref;
        });
        if (existingChild) {
            flashExistingRow(existingChild, 'input[data-role="sub-label"]');
            return;
        }
    }
    subList.style.display = 'flex';
    const childRow = createSubmenuRowEl(label, href);
    subList.appendChild(childRow);
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
    if (focusOnAdd) {
        childRow.querySelector('input[data-role="sub-label"]')?.focus();
    }
}

function addSubmenuItem(btn, label, href) {
    const parentRow = btn.closest('.menu-item-row');
    appendChildToParentRow(parentRow, label, href, true);
}

function addHeaderMenuItem(label, href, forceTopLevel = false) {
    const list = document.getElementById('headerMenuList');
    const targetSelect = document.getElementById('menuAddTarget');
    const targetVal = !forceTopLevel && targetSelect ? targetSelect.value : '';

    if (targetVal !== '') {
        const parentRows = Array.from(list.querySelectorAll('.menu-item-row'));
        const parentIdx = parseInt(targetVal, 10);
        if (!Number.isNaN(parentIdx) && parentRows[parentIdx]) {
            appendChildToParentRow(parentRows[parentIdx], label, href, false);
            return parentRows[parentIdx];
        }
    }

    const targetHref = String(href ?? '').trim();
    if (targetHref !== '' && targetHref !== '#') {
        const existingRow = Array.from(list.querySelectorAll('.menu-item-row')).find((r) => {
            const input = r.querySelector('input[data-role="nav-href"]');
            return input && input.value.trim() === targetHref;
        });
        if (existingRow) {
            flashExistingRow(existingRow, 'input[data-role="nav-label"]');
            return existingRow;
        }
    }

    const row = createParentMenuRowEl(label, href);
    list.appendChild(row);
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
    return row;
}

function addCategoryWithSubs(label, href, subs) {
    const list = document.getElementById('headerMenuList');
    const targetHref = String(href ?? '').trim();
    let parentRow = Array.from(list.querySelectorAll('.menu-item-row')).find((r) => {
        const input = r.querySelector('input[data-role="nav-href"]');
        return input && input.value.trim() === targetHref;
    });
    if (!parentRow) {
        parentRow = addHeaderMenuItem(label, href, true);
    }
    if (Array.isArray(subs)) {
        subs.forEach((s) => appendChildToParentRow(parentRow, s.label || '', s.href || '', false));
    }
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
    parentRow?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function addCustomMenuItem() {
    const lbl = document.getElementById('customMenuLabel');
    const href = document.getElementById('customMenuHref');
    if (!lbl.value.trim() || !href.value.trim()) {
        alert('Enter both a Menu Label and a URL.');
        return;
    }
    addHeaderMenuItem(lbl.value.trim(), href.value.trim());
    lbl.value = '';
    href.value = '';
}

function moveMenuRow(btn, dir) {
    const row = btn.closest('.menu-item-row');
    const list = document.getElementById('headerMenuList');
    if (!row || !list) return;
    if (dir < 0 && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling);
    } else if (dir > 0 && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row);
    }
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
}

function moveSubmenuRow(btn, dir) {
    const row = btn.closest('.submenu-item-row');
    const list = row?.closest('.submenu-list');
    if (!row || !list) return;
    if (dir < 0 && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling);
    } else if (dir > 0 && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row);
    }
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
}

function removeMenuRow(btn) {
    btn.closest('.menu-item-row')?.remove();
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
}

function removeSubmenuRow(btn) {
    const row = btn.closest('.submenu-item-row');
    const subList = row?.closest('.submenu-list');
    row?.remove();
    if (subList && subList.querySelectorAll('.submenu-item-row').length === 0) {
        subList.style.display = 'none';
    }
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
}

function reindexMenuInputs() {
    const rows = document.querySelectorAll('#headerMenuList .menu-item-row');
    rows.forEach((row, i) => {
        const pLabel = row.querySelector('input[data-role="nav-label"]');
        const pHref = row.querySelector('input[data-role="nav-href"]');
        if (pLabel) pLabel.name = `nav_items[${i}][label]`;
        if (pHref) pHref.name = `nav_items[${i}][href]`;

        const subRows = row.querySelectorAll('.submenu-item-row');
        subRows.forEach((subRow, j) => {
            const cLabel = subRow.querySelector('input[data-role="sub-label"]');
            const cHref = subRow.querySelector('input[data-role="sub-href"]');
            if (cLabel) cLabel.name = `nav_items[${i}][children][${j}][label]`;
            if (cHref) cHref.name = `nav_items[${i}][children][${j}][href]`;
        });
    });
}

function addFooterLinkRow(label, href) {
    const list = document.getElementById('footerLinksList');
    const row = document.createElement('div');
    row.className = 'footer-link-row';
    row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:center;';
    row.innerHTML = `
        <input type="text" name="legal_label[]" value="${escapeMenuAttr(label)}" placeholder="Link Label">
        <input type="text" name="legal_href[]" value="${escapeMenuAttr(href)}" placeholder="/route">
        <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.footer-link-row').remove()">✕</button>
    `;
    list.appendChild(row);
}

function addQuickLinkRow(label, href) {
    const list = document.getElementById('footerQuickLinksList');
    const row = document.createElement('div');
    row.className = 'quick-link-row';
    row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr auto;gap:8px;align-items:center;';
    row.innerHTML = `
        <input type="text" name="quick_label[]" value="${escapeMenuAttr(label)}" placeholder="Product / Link Label">
        <input type="text" name="quick_href[]" value="${escapeMenuAttr(href)}" placeholder="/category/product/...">
        <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.quick-link-row').remove()">✕</button>
    `;
    list.appendChild(row);
}

function refreshMenuTargetsAndPreview() {
    const rows = Array.from(document.querySelectorAll('#headerMenuList .menu-item-row'));
    const targetSelect = document.getElementById('menuAddTarget');
    if (targetSelect) {
        const prevVal = targetSelect.value;
        targetSelect.innerHTML = '<option value="">Top-Level Main Menu</option>';
        rows.forEach((r, idx) => {
            const label = r.querySelector('input[data-role="nav-label"]')?.value?.trim() || `Item #${idx + 1}`;
            const opt = document.createElement('option');
            opt.value = String(idx);
            opt.textContent = `Dropdown under: ${label}`;
            targetSelect.appendChild(opt);
        });
        if (prevVal !== '' && Number(prevVal) < rows.length) {
            targetSelect.value = prevVal;
        }
    }

    const preview = document.getElementById('menuPreviewBar');
    if (!preview) return;
    preview.innerHTML = '';
    rows.forEach((r, idx) => {
        const label = r.querySelector('input[data-role="nav-label"]')?.value?.trim();
        if (!label) return;
        const childLabels = Array.from(r.querySelectorAll('.submenu-item-row input[data-role="sub-label"]'))
            .map((inp) => inp.value.trim())
            .filter(Boolean);
        const pill = document.createElement('span');
        pill.style.cssText = idx === 0
            ? 'display:inline-flex;align-items:center;gap:4px;padding:5px 12px;border-radius:8px;background:#122911;color:#FFF;font-size:12px;font-weight:700;'
            : 'display:inline-flex;align-items:center;gap:4px;padding:5px 12px;border-radius:8px;background:#FFF;border:1px solid #E5E0D5;color:#122911;font-size:12px;font-weight:600;';
        pill.textContent = childLabels.length > 0 ? `${label} ▾ (${childLabels.length})` : label;
        if (childLabels.length > 0) {
            pill.title = `Dropdown: ${childLabels.join(', ')}`;
        }
        preview.appendChild(pill);
    });

    updateParentSubmenuBadges();
}

document.addEventListener('DOMContentLoaded', () => {
    reindexMenuInputs();
    refreshMenuTargetsAndPreview();
    document.querySelector('form[action*="header-footer"]')?.addEventListener('submit', reindexMenuInputs);
});
</script>
@endpush
@endsection
