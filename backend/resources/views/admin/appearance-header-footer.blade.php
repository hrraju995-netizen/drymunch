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
                        <span class="badge badge-green">Live Reorder</span>
                    </div>

                    <div id="menuPreviewBar" style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 12px;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:12px;margin-bottom:14px;"></div>

                    <div id="headerMenuList" style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
                        @foreach ($navItems as $item)
                            <div class="menu-item-row" style="display:grid;grid-template-columns:auto 1fr 1fr auto;gap:8px;align-items:center;padding:8px 10px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;">
                                <div class="inline-form" style="gap:4px;">
                                    <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, -1)" title="Move up">↑</button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, 1)" title="Move down">↓</button>
                                </div>
                                <input type="text" name="nav_label[]" value="{{ $item['label'] ?? '' }}" placeholder="Menu Label" oninput="refreshMenuPreview()">
                                <input type="text" name="nav_href[]" value="{{ $item['href'] ?? '' }}" placeholder="/path" oninput="refreshMenuPreview()">
                                <button type="button" class="btn btn-danger btn-sm" onclick="removeMenuRow(this)">✕</button>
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
                        <p class="help-text" style="margin-bottom:12px;">Click <strong>+ Add</strong> next to any store shortcut, category, sub-category, CMS page, or custom link.</p>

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
                                <div style="display:flex;flex-direction:column;gap:6px;max-height:170px;overflow-y:auto;">
                                    @foreach ($categories as $cat)
                                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 10px;border:1px solid #ECE8DF;border-radius:9px;background:#FAF9F5;font-size:12.5px;">
                                            <span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>{{ $cat->name }}</strong> <small style="color:#646B61;">/category?cat={{ $cat->slug }}</small></span>
                                            <button type="button" class="btn btn-outline btn-sm" style="flex-shrink:0;" onclick="addHeaderMenuItem({{ json_encode($cat->name) }}, {{ json_encode('/category?cat=' . $cat->slug) }})">+ Add</button>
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
                            <input id="customMenuHref" type="text" placeholder="URL (e.g. /wholesale or https://...)" style="margin-bottom:8px;">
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
function escapeMenuAttr(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
}

function addHeaderMenuItem(label, href) {
    const list = document.getElementById('headerMenuList');
    const targetHref = String(href ?? '').trim();
    const existingRow = Array.from(list.querySelectorAll('.menu-item-row')).find((r) => {
        const input = r.querySelector('input[name="nav_href[]"]');
        return input && input.value.trim() === targetHref;
    });
    if (existingRow) {
        const prevBorder = existingRow.style.borderColor;
        const prevBg = existingRow.style.background;
        existingRow.style.borderColor = '#E5A93D';
        existingRow.style.background = '#FDF6EB';
        existingRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        existingRow.querySelector('input[name="nav_label[]"]')?.focus();
        setTimeout(() => {
            existingRow.style.borderColor = prevBorder || '#E5E0D5';
            existingRow.style.background = prevBg || '#FAF9F5';
        }, 1200);
        return;
    }
    const row = document.createElement('div');
    row.className = 'menu-item-row';
    row.style.cssText = 'display:grid;grid-template-columns:auto 1fr 1fr auto;gap:8px;align-items:center;padding:8px 10px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;';
    row.innerHTML = `
        <div class="inline-form" style="gap:4px;">
            <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, -1)">↑</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="moveMenuRow(this, 1)">↓</button>
        </div>
        <input type="text" name="nav_label[]" value="${escapeMenuAttr(label)}" placeholder="Menu Label" oninput="refreshMenuPreview()">
        <input type="text" name="nav_href[]" value="${escapeMenuAttr(href)}" placeholder="/path" oninput="refreshMenuPreview()">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeMenuRow(this)">✕</button>
    `;
    list.appendChild(row);
    refreshMenuPreview();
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
    refreshMenuPreview();
}

function removeMenuRow(btn) {
    btn.closest('.menu-item-row').remove();
    refreshMenuPreview();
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

function refreshMenuPreview() {
    const preview = document.getElementById('menuPreviewBar');
    if (!preview) return;
    const rows = document.querySelectorAll('#headerMenuList .menu-item-row');
    preview.innerHTML = '';
    rows.forEach((r, idx) => {
        const label = r.querySelector('input[name="nav_label[]"]')?.value?.trim();
        if (!label) return;
        const pill = document.createElement('span');
        pill.style.cssText = idx === 0
            ? 'padding:5px 12px;border-radius:8px;background:#122911;color:#FFF;font-size:12px;font-weight:700;'
            : 'padding:5px 12px;border-radius:8px;background:#FFF;border:1px solid #E5E0D5;color:#122911;font-size:12px;font-weight:600;';
        pill.textContent = label;
        preview.appendChild(pill);
    });
}

document.addEventListener('DOMContentLoaded', refreshMenuPreview);
</script>
@endpush
@endsection
