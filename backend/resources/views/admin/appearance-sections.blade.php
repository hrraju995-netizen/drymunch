@extends('admin.layout')

@section('title', 'Homepage Sections CMS — Dry Munch Admin')
@section('heading', 'Homepage Sections CMS')
@section('subheading', 'Control visibility, Hero image, comparison cards, product grid columns & count, nutrient table, and copy for all 6 homepage sections')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}" data-preview-title="Homepage Sections Preview">👁 Live Preview</button>
@endsection

@section('content')
@php
    $b = $sections['banner'] ?? [];
    $fd = $sections['freeze_drying'] ?? [];
    $sf = $sections['signature_fruits'] ?? [];
    $mn = $sections['micronutrient'] ?? [];
    $rv = $sections['reviews'] ?? [];
    $cd = $sections['cod'] ?? [];
@endphp
<form method="POST" action="{{ route('admin.appearance.sections.save') }}" enctype="multipart/form-data">
    @csrf

    {{-- 1. HERO BANNER --}}
    <div class="card">
        <div class="card-header">
            <h2>1. Hero Banner</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[banner][enabled]" value="0">
                <input type="checkbox" name="sections[banner][enabled]" value="1" @checked(!empty($b['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>

        <div class="form-row">
            <div><label class="field">Top Badge</label><input type="text" name="sections[banner][badge]" value="{{ $b['badge'] ?? '' }}"></div>
            <div><label class="field">Main Heading</label><input type="text" name="sections[banner][heading]" value="{{ $b['heading'] ?? '' }}"></div>
        </div>
        <div style="margin-bottom:12px;">
            <label class="field">Description</label>
            <textarea name="sections[banner][description]" rows="2">{{ $b['description'] ?? '' }}</textarea>
        </div>
        <div class="form-row">
            <div><label class="field">Primary Button Label</label><input type="text" name="sections[banner][primary_cta_label]" value="{{ $b['primary_cta_label'] ?? '' }}"></div>
            <div><label class="field">Primary Button Link</label><input type="text" name="sections[banner][primary_cta_href]" value="{{ $b['primary_cta_href'] ?? '/category' }}"></div>
            <div><label class="field">Secondary Button Label</label><input type="text" name="sections[banner][secondary_cta_label]" value="{{ $b['secondary_cta_label'] ?? '' }}"></div>
            <div><label class="field">Secondary Button Link</label><input type="text" name="sections[banner][secondary_cta_href]" value="{{ $b['secondary_cta_href'] ?? '/freeze-dry-tech' }}"></div>
        </div>

        <div class="form-row" style="align-items:center;">
            <div>
                <label class="field">Hero Image Upload (optional)</label>
                <input type="file" name="hero_image_file" accept="image/*">
            </div>
            <div>
                <label class="field">Or Hero Image URL</label>
                <input type="text" name="sections[banner][hero_image_url]" value="{{ $b['hero_image_url'] ?? '' }}" placeholder="Blank = default banner image">
            </div>
            <label class="dm-toggle" style="padding-top:18px;">
                <input type="checkbox" name="remove_hero_image" value="1">
                <span class="dm-toggle-track"></span>
                <span>Reset to Default Image</span>
            </label>
        </div>

        <div class="form-row">
            <div><label class="field">Image Top Pill</label><input type="text" name="sections[banner][image_pill]" value="{{ $b['image_pill'] ?? '' }}"></div>
            <div><label class="field">Batch Badge</label><input type="text" name="sections[banner][batch_badge]" value="{{ $b['batch_badge'] ?? '' }}"></div>
            <div><label class="field">Batch Title</label><input type="text" name="sections[banner][batch_title]" value="{{ $b['batch_title'] ?? '' }}"></div>
        </div>
        <div class="form-row">
            <div><label class="field">Floating Stat 1 Value</label><input type="text" name="sections[banner][stat1_value]" value="{{ $b['stat1_value'] ?? '+340%' }}"></div>
            <div><label class="field">Floating Stat 1 Label</label><input type="text" name="sections[banner][stat1_label]" value="{{ $b['stat1_label'] ?? '' }}"></div>
            <div><label class="field">Floating Stat 2 Title</label><input type="text" name="sections[banner][stat2_title]" value="{{ $b['stat2_title'] ?? '' }}"></div>
            <div><label class="field">Floating Stat 2 Subtitle</label><input type="text" name="sections[banner][stat2_subtitle]" value="{{ $b['stat2_subtitle'] ?? '' }}"></div>
        </div>
        <label class="field">4 Hero Trust Badges</label>
        <div class="form-row" style="margin-bottom:0;">
            @foreach (($b['trust_badges'] ?? []) as $tb)
                <div style="padding:10px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;">
                    <input type="text" name="banner_trust_title[]" value="{{ $tb['title'] ?? '' }}" placeholder="Badge Title" style="margin-bottom:6px;">
                    <input type="text" name="banner_trust_sub[]" value="{{ $tb['subtitle'] ?? '' }}" placeholder="Subtitle">
                </div>
            @endforeach
        </div>
    </div>

    {{-- 2. FREEZE-DRYING COMPARISON --}}
    <div class="card">
        <div class="card-header">
            <h2>2. Advanced Freeze-Drying Section (3 Comparison Cards)</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[freeze_drying][enabled]" value="0">
                <input type="checkbox" name="sections[freeze_drying][enabled]" value="1" @checked(!empty($fd['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>
        <div class="form-row">
            <div><label class="field">Eyebrow</label><input type="text" name="sections[freeze_drying][eyebrow]" value="{{ $fd['eyebrow'] ?? '' }}"></div>
            <div><label class="field">Heading</label><input type="text" name="sections[freeze_drying][heading]" value="{{ $fd['heading'] ?? '' }}"></div>
            <div><label class="field">Validation Pill</label><input type="text" name="sections[freeze_drying][validation_pill]" value="{{ $fd['validation_pill'] ?? '' }}"></div>
        </div>
        <div style="margin-bottom:14px;"><label class="field">Description</label><textarea name="sections[freeze_drying][description]" rows="2">{{ $fd['description'] ?? '' }}</textarea></div>
        <div class="grid grid-2">
            @foreach (($fd['cards'] ?? []) as $idx => $card)
                <div style="padding:14px;border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;">
                    <input type="hidden" name="freeze_card[{{ $idx }}][id]" value="{{ $card['id'] ?? ('card-' . $idx) }}">
                    <input type="hidden" name="freeze_card[{{ $idx }}][topIcon]" value="{{ $card['topIcon'] ?? '' }}">
                    <div class="form-row" style="margin-bottom:8px;">
                        <input type="text" name="freeze_card[{{ $idx }}][tag]" value="{{ $card['tag'] ?? '' }}" placeholder="TAG">
                        <input type="text" name="freeze_card[{{ $idx }}][badge]" value="{{ $card['badge'] ?? '' }}" placeholder="Optional Badge">
                    </div>
                    <input type="text" name="freeze_card[{{ $idx }}][title]" value="{{ $card['title'] ?? '' }}" placeholder="Card Title" style="margin-bottom:8px;">
                    <input type="text" name="freeze_card[{{ $idx }}][subtitle]" value="{{ $card['subtitle'] ?? '' }}" placeholder="Subtitle" style="margin-bottom:8px;">
                    <label class="field">Bullet Points (one per line, optional "Bold Prefix: text")</label>
                    <textarea name="freeze_card[{{ $idx }}][points_text]" rows="4" style="margin-bottom:8px;">{{ $card['points_text'] ?? '' }}</textarea>
                    <div class="form-row" style="margin-bottom:0;">
                        <div><label class="field">Integrity %</label><input type="number" name="freeze_card[{{ $idx }}][integrityPercent]" value="{{ (int)($card['integrityPercent'] ?? 0) }}" min="0" max="100"></div>
                        <div><label class="field">Integrity Label</label><input type="text" name="freeze_card[{{ $idx }}][integrityLabel]" value="{{ $card['integrityLabel'] ?? '' }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- 3. SIGNATURE FRUITS SHOWCASE --}}
    <div class="card" style="border:2px solid #122911;background:#FBFDFB;">
        <div class="card-header">
            <h2>3. Signature Dried Fruits Showcase (Columns &amp; Product Limit)</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[signature_fruits][enabled]" value="0">
                <input type="checkbox" name="sections[signature_fruits][enabled]" value="1" @checked(!empty($sf['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>
        <div class="form-row">
            <div><label class="field">Eyebrow</label><input type="text" name="sections[signature_fruits][eyebrow]" value="{{ $sf['eyebrow'] ?? '' }}"></div>
            <div><label class="field">Heading</label><input type="text" name="sections[signature_fruits][heading]" value="{{ $sf['heading'] ?? '' }}"></div>
            <div><label class="field">Quick Add Button Label</label><input type="text" name="sections[signature_fruits][quick_add_label]" value="{{ $sf['quick_add_label'] ?? 'Quick Add' }}"></div>
        </div>
        <div style="margin-bottom:12px;"><label class="field">Subtitle</label><textarea name="sections[signature_fruits][subtitle]" rows="2">{{ $sf['subtitle'] ?? '' }}</textarea></div>
        <div class="form-row" style="margin-bottom:0;">
            <div>
                <label class="field">Products Per Row (Desktop)</label>
                <select name="sections[signature_fruits][desktop_columns]">
                    <option value="2" @selected((int)($sf['desktop_columns'] ?? 4) === 2)>2 Products / Row</option>
                    <option value="3" @selected((int)($sf['desktop_columns'] ?? 4) === 3)>3 Products / Row</option>
                    <option value="4" @selected((int)($sf['desktop_columns'] ?? 4) === 4)>4 Products / Row</option>
                </select>
            </div>
            <div>
                <label class="field">Products Per Row (Mobile)</label>
                <select name="sections[signature_fruits][mobile_columns]">
                    <option value="1" @selected((int)($sf['mobile_columns'] ?? 2) === 1)>1 Product / Row</option>
                    <option value="2" @selected((int)($sf['mobile_columns'] ?? 2) === 2)>2 Products / Row</option>
                </select>
            </div>
            <div>
                <label class="field">Max Products to Display</label>
                <input type="number" name="sections[signature_fruits][max_items]" value="{{ (int)($sf['max_items'] ?? 8) }}" min="1" max="40">
            </div>
        </div>
    </div>

    {{-- 4. MICRO-NUTRIENT DENSITY --}}
    <div class="card">
        <div class="card-header">
            <h2>4. Micro-Nutrient Density Comparison Table</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[micronutrient][enabled]" value="0">
                <input type="checkbox" name="sections[micronutrient][enabled]" value="1" @checked(!empty($mn['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>
        <div class="form-row">
            <div><label class="field">Eyebrow</label><input type="text" name="sections[micronutrient][eyebrow]" value="{{ $mn['eyebrow'] ?? '' }}"></div>
            <div><label class="field">Heading</label><input type="text" name="sections[micronutrient][heading]" value="{{ $mn['heading'] ?? '' }}"></div>
            <div><label class="field">Callout Title</label><input type="text" name="sections[micronutrient][callout_title]" value="{{ $mn['callout_title'] ?? '' }}"></div>
        </div>
        <div class="form-row">
            <div><label class="field">Description</label><textarea name="sections[micronutrient][description]" rows="2">{{ $mn['description'] ?? '' }}</textarea></div>
            <div><label class="field">Callout Text</label><textarea name="sections[micronutrient][callout]" rows="2">{{ $mn['callout'] ?? '' }}</textarea></div>
        </div>
        <div class="form-row">
            <div><label class="field">Col 1 Header</label><input type="text" name="sections[micronutrient][col_nutrient]" value="{{ $mn['col_nutrient'] ?? '' }}"></div>
            <div><label class="field">Col 2 Header</label><input type="text" name="sections[micronutrient][col_raw]" value="{{ $mn['col_raw'] ?? '' }}"></div>
            <div><label class="field">Col 3 Header</label><input type="text" name="sections[micronutrient][col_sun]" value="{{ $mn['col_sun'] ?? '' }}"></div>
            <div><label class="field">Col 4 Header</label><input type="text" name="sections[micronutrient][col_freeze]" value="{{ $mn['col_freeze'] ?? '' }}"></div>
        </div>
        <label class="field">Comparison Rows</label>
        @foreach (($mn['rows'] ?? []) as $row)
            <div style="display:grid;grid-template-columns:1.2fr 1fr 1fr 110px 1.2fr;gap:8px;margin-bottom:8px;">
                <input type="text" name="mn_nutrient[]" value="{{ $row['nutrient'] ?? '' }}" placeholder="Nutrient">
                <input type="text" name="mn_raw[]" value="{{ $row['rawValue'] ?? '' }}" placeholder="Fresh Value">
                <input type="text" name="mn_sun[]" value="{{ $row['sunDriedValue'] ?? '' }}" placeholder="Sun-Dried Value">
                <select name="mn_tone[]">
                    <option value="muted" @selected(($row['sunDriedTone'] ?? '') === 'muted')>Muted</option>
                    <option value="normal" @selected(($row['sunDriedTone'] ?? '') === 'normal')>Normal</option>
                    <option value="danger" @selected(($row['sunDriedTone'] ?? '') === 'danger')>Red/Danger</option>
                </select>
                <input type="text" name="mn_freeze[]" value="{{ $row['freezeDriedValue'] ?? '' }}" placeholder="Freeze-Dried Value">
            </div>
        @endforeach
    </div>

    {{-- 5. REVIEWS --}}
    <div class="card">
        <div class="card-header">
            <h2>5. Customer Reviews Showcase</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[reviews][enabled]" value="0">
                <input type="checkbox" name="sections[reviews][enabled]" value="1" @checked(!empty($rv['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>
        <div class="form-row" style="margin-bottom:0;">
            <div><label class="field">Eyebrow</label><input type="text" name="sections[reviews][eyebrow]" value="{{ $rv['eyebrow'] ?? '' }}"></div>
            <div><label class="field">Heading</label><input type="text" name="sections[reviews][heading]" value="{{ $rv['heading'] ?? '' }}"></div>
            <div><label class="field">Subtitle</label><input type="text" name="sections[reviews][subtitle]" value="{{ $rv['subtitle'] ?? '' }}"></div>
            <div><label class="field">Max Reviews</label><input type="number" name="sections[reviews][max_items]" value="{{ (int)($rv['max_items'] ?? 6) }}" min="1" max="20"></div>
        </div>
    </div>

    {{-- 6. COD BANNER --}}
    <div class="card">
        <div class="card-header">
            <h2>6. Cash on Delivery 64-District Banner</h2>
            <label class="dm-toggle">
                <input type="hidden" name="sections[cod][enabled]" value="0">
                <input type="checkbox" name="sections[cod][enabled]" value="1" @checked(!empty($cd['enabled']))>
                <span class="dm-toggle-track"></span>
                <span>Show Section</span>
            </label>
        </div>
        <div class="form-row">
            <div><label class="field">Pill</label><input type="text" name="sections[cod][pill]" value="{{ $cd['pill'] ?? '' }}"></div>
            <div><label class="field">Heading</label><input type="text" name="sections[cod][heading]" value="{{ $cd['heading'] ?? '' }}"></div>
            <div><label class="field">CTA Label</label><input type="text" name="sections[cod][cta_label]" value="{{ $cd['cta_label'] ?? '' }}"></div>
            <div><label class="field">CTA Link</label><input type="text" name="sections[cod][cta_href]" value="{{ $cd['cta_href'] ?? '/category' }}"></div>
        </div>
        <div class="form-row" style="margin-bottom:0;">
            <div><label class="field">Description</label><textarea name="sections[cod][description]" rows="2">{{ $cd['description'] ?? '' }}</textarea></div>
            <div><label class="field">Assistance Box Label</label><input type="text" name="sections[cod][assistance_label]" value="{{ $cd['assistance_label'] ?? '' }}"></div>
            <div><label class="field">Support Hours Label</label><input type="text" name="sections[cod][hours_label]" value="{{ $cd['hours_label'] ?? '' }}"></div>
        </div>
    </div>

    <div class="card" style="display:flex;justify-content:space-between;align-items:center;position:sticky;bottom:14px;z-index:20;box-shadow:0 10px 28px rgba(18,41,17,0.12);">
        <span style="font-size:13px;color:#646B61;">Changes publish live to the homepage immediately after saving.</span>
        <button type="submit" class="btn btn-primary btn-lg">Save Homepage Sections</button>
    </div>
</form>
@endsection
