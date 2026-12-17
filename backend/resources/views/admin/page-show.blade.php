@extends('admin.layout')

@php
    $liveUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . $page->slug;
@endphp

@section('title', "{$page->title} — CMS Page View")
@section('heading', $page->title)
@section('subheading', "Route: /{$page->slug} • Rendered In-Admin Page Preview & SEO")

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ $liveUrl }}" data-preview-title="Live Storefront — /{{ $page->slug }}">👁 Live Store Preview</button>
    <a href="{{ $liveUrl }}" target="_blank" rel="noreferrer" class="btn btn-outline">↗ Open Live</a>
    <a href="{{ route('admin.pages.edit', $page->id) }}" class="btn btn-primary">✎ Edit Content</a>
    <a href="{{ route('admin.pages') }}" class="btn btn-outline">← All Pages</a>
@endsection

@section('content')
<div class="grid-studio">
    <div class="card">
        <div class="card-header">
            <div>
                @if ($page->eyebrow)
                    <span class="badge badge-amber" style="margin-bottom:6px;">{{ $page->eyebrow }}</span>
                @endif
                <h2 style="font-family:'Playfair Display',Georgia,serif;font-size:24px;margin:0;">{{ $page->title }}</h2>
                @if ($page->hero_subtitle)
                    <p style="font-size:13.5px;color:#646B61;margin-top:6px;">{{ $page->hero_subtitle }}</p>
                @endif
            </div>
            <span class="badge {{ $page->is_active ? 'badge-green' : 'badge-amber' }}">{{ $page->is_active ? 'Published' : 'Draft' }}</span>
        </div>

        <div style="font-size:14px;line-height:1.75;color:#181C17;">
            {!! \App\Services\HtmlSanitizer::sanitize($page->content_html) !!}
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Page Settings</h2>
            <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;">
                <div><strong>URL Route:</strong> <code>/{{ $page->slug }}</code></div>
                <div><strong>Header Menu:</strong> <span class="badge {{ $inMenu ? 'badge-green' : 'badge-gray' }}">{{ $inMenu ? 'Shown in Menu' : 'Not in Menu' }}</span></div>
                <div><strong>Updated:</strong> {{ $page->updated_at?->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="card">
            <h2>Google Search Preview (SEO)</h2>
            <div style="background:#FAF9F5;border:1px solid #E5E0D5;border-radius:12px;padding:12px 14px;">
                <div style="font-size:11px;color:#1D4722;">drymunch.com › {{ $page->slug }}</div>
                <div style="font-size:14.5px;font-weight:700;color:#1A0DAB;margin:3px 0;">{{ $page->meta_title ?: $page->title }}</div>
                <div style="font-size:12px;color:#4D5156;">{{ \Illuminate\Support\Str::limit($page->meta_description ?: $page->hero_subtitle ?: 'Dry Munch Bangladesh CMS Page', 155) }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
