@extends('admin.layout')

@section('title', 'Theme Colors & Typography — Dry Munch Admin')
@section('heading', 'Theme Customizer (Colors & Typography)')
@section('subheading', 'Customize global palette, Google Fonts, and per-section colors — or reset to default in 1 click')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}" data-preview-title="Theme Preview — Live Storefront">👁 Live Preview</button>
    <form method="POST" action="{{ route('admin.appearance.theme.reset') }}" data-confirm="Reset all theme colors & typography back to default Dry Munch design?">
        @csrf
        <button type="submit" class="btn btn-outline">↺ Reset to Default Theme</button>
    </form>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.appearance.theme.save') }}">
    @csrf
    <div data-tab-group>
        <div class="dm-tabs">
            <button type="button" class="dm-tab-btn active" data-tab-btn="palette">1. Global Brand Colors</button>
            <button type="button" class="dm-tab-btn" data-tab-btn="typography">2. Typography &amp; Scale</button>
            <button type="button" class="dm-tab-btn" data-tab-btn="sections">3. Per-Section Colors</button>
        </div>

        <div class="dm-tab-panel active" data-tab-panel="palette">
            <div class="card">
                <h2>Global Brand Palette</h2>
                <div class="form-row">
                    @foreach ([
                        'page_bg' => 'Page Background',
                        'primary_dark' => 'Primary Dark / Ink',
                        'primary_green' => 'Primary Forest Green',
                        'accent_amber' => 'Accent Harvest Amber',
                        'accent_gold' => 'Accent Gold Highlight',
                        'surface_cream' => 'Cream Surface',
                        'surface_white' => 'Card White',
                        'text_body' => 'Body Text',
                        'text_muted' => 'Muted Text',
                        'border_subtle' => 'Subtle Border',
                    ] as $key => $label)
                        <div style="padding:10px;border:1px solid #ECE8DF;border-radius:12px;background:#FAF9F5;">
                            <label class="field">{{ $label }}</label>
                            <div class="inline-form">
                                <input type="color" value="{{ $colors[$key] ?? '#FAF9F5' }}" oninput="this.nextElementSibling.value=this.value">
                                <input type="text" name="colors[{{ $key }}]" value="{{ $colors[$key] ?? '#FAF9F5' }}" style="flex:1;background:#FFF;" oninput="this.previousElementSibling.value=this.value">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="dm-tab-panel" data-tab-panel="typography">
            <div class="card">
                <h2>Typography &amp; Font Scale</h2>
                <div class="form-row">
                    <div>
                        <label class="field">Heading Font (Serif / Display)</label>
                        <select name="typography[heading_font]">
                            @foreach (['Playfair Display', 'Cormorant Garamond', 'Lora', 'Merriweather', 'DM Serif Display', 'Plus Jakarta Sans'] as $font)
                                <option value="{{ $font }}" @selected(($typography['heading_font'] ?? 'Playfair Display') === $font)>{{ $font }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field">Body Font (Sans-Serif)</label>
                        <select name="typography[body_font]">
                            @foreach (['Plus Jakarta Sans', 'Inter', 'DM Sans', 'Hind Siliguri', 'Nunito Sans', 'Poppins'] as $font)
                                <option value="{{ $font }}" @selected(($typography['body_font'] ?? 'Plus Jakarta Sans') === $font)>{{ $font }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="field">Global Font Scale (0.85 – 1.25)</label>
                        <input type="number" name="typography[font_scale]" step="0.05" min="0.85" max="1.25" value="{{ $typography['font_scale'] ?? 1.0 }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="dm-tab-panel" data-tab-panel="sections">
            <div class="card">
                <h2>Per-Section Background &amp; Text Colors</h2>
                <div class="grid grid-2">
                    @foreach ([
                        'topbar' => 'Top Promo Bar',
                        'navbar' => 'Sticky Navbar',
                        'banner' => 'Hero Banner',
                        'freeze' => 'Freeze-Drying Comparison',
                        'signature' => '8 Signature Dried Fruits',
                        'micronutrient' => 'Micro-Nutrient Density',
                        'reviews' => 'Customer Reviews',
                        'cod' => 'Cash on Delivery CTA',
                        'footer' => 'Site Footer',
                    ] as $sec => $title)
                        <div style="padding:14px;border:1px solid #ECE8DF;border-radius:12px;background:#FAF9F5;">
                            <strong style="display:block;margin-bottom:10px;font-size:13.5px;color:#122911;">{{ $title }}</strong>
                            <div class="form-row" style="margin-bottom:0;">
                                <div>
                                    <label class="field">Background</label>
                                    <div class="inline-form">
                                        <input type="color" value="{{ $sectionColors[$sec . '_bg'] ?? '#FAF9F5' }}" oninput="this.nextElementSibling.value=this.value">
                                        <input type="text" name="section_colors[{{ $sec }}_bg]" value="{{ $sectionColors[$sec . '_bg'] ?? '#FAF9F5' }}" style="flex:1;background:#FFF;" oninput="this.previousElementSibling.value=this.value">
                                    </div>
                                </div>
                                <div>
                                    <label class="field">Text Color</label>
                                    <div class="inline-form">
                                        <input type="color" value="{{ $sectionColors[$sec . '_text'] ?? '#122911' }}" oninput="this.nextElementSibling.value=this.value">
                                        <input type="text" name="section_colors[{{ $sec }}_text]" value="{{ $sectionColors[$sec . '_text'] ?? '#122911' }}" style="flex:1;background:#FFF;" oninput="this.previousElementSibling.value=this.value">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;">
        <span class="help-text" style="margin:0;">Theme changes apply across the entire live storefront.</span>
        <button type="submit" class="btn btn-primary btn-lg">Save Theme Customizer</button>
    </div>
</form>
@endsection
