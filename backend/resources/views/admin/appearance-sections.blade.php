@extends('admin.layout')

@section('title', 'Homepage Sections CMS — Dry Munch Admin')
@section('heading', 'Homepage Sections CMS')
@section('subheading', 'Toggle visibility and edit headings, descriptions, and CTAs for all 6 homepage sections')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}" data-preview-title="Homepage Sections Preview">👁 Live Preview</button>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.appearance.sections.save') }}">
    @csrf
    @php
        $titles = [
            'banner' => '1. Hero Banner',
            'freeze_drying' => '2. Advanced Freeze-Drying Section',
            'signature_fruits' => '3. 8 Signature Dried Fruits Showcase',
            'micronutrient' => '4. Micro-Nutrient Density Section',
            'reviews' => '5. Customer Reviews Showcase',
            'cod' => '6. Cash on Delivery 64-District Banner',
        ];
    @endphp

    @foreach ($sections as $key => $fields)
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="margin:0;">{{ $titles[$key] ?? ucfirst($key) }}</h2>
                <label style="font-size:13px;font-weight:700;display:flex;align-items:center;gap:6px;cursor:pointer;">
                    <input type="checkbox" name="sections[{{ $key }}][enabled]" value="1" @checked(!empty($fields['enabled'])) style="width:auto;">
                    Show Section on Homepage
                </label>
            </div>
            <div class="form-row">
                @foreach ($fields as $fieldName => $val)
                    @if ($fieldName !== 'enabled')
                        <div>
                            <label class="field">{{ ucwords(str_replace('_', ' ', $fieldName)) }}</label>
                            @if (in_array($fieldName, ['description', 'subtitle', 'callout'], true))
                                <textarea name="sections[{{ $key }}][{{ $fieldName }}]" rows="2">{{ $val }}</textarea>
                            @else
                                <input type="text" name="sections[{{ $key }}][{{ $fieldName }}]" value="{{ $val }}">
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endforeach

    <button type="submit" class="btn btn-primary">Save Homepage Sections</button>
</form>
@endsection
