@extends('admin.layout')

@section('title', 'Global SEO & Metadata — Dry Munch Admin')
@section('heading', 'Global SEO, Search Verification & Schema')
@section('subheading', 'Configure canonical URLs, title templates, OpenGraph defaults, robots indexing, and Organization JSON-LD')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ config('drymunch.frontend_url', 'http://localhost:3000') }}/sitemap.xml" data-preview-title="Live Sitemap Preview">👁 Preview Sitemap</button>
@endsection

@section('content')
<div class="card">
    <h2>Global SEO &amp; Search Console Verification</h2>
    <form method="POST" action="{{ route('admin.seo.save') }}">
        @csrf
        <div class="form-row">
            <div>
                <label class="field">Default Site Title *</label>
                <input type="text" name="site_title" value="{{ $seo['site_title'] ?? '' }}" required>
            </div>
            <div>
                <label class="field">Title Template (use %s for page title) *</label>
                <input type="text" name="title_template" value="{{ $seo['title_template'] ?? '%s | Dry Munch Bangladesh' }}" required>
            </div>
            <div>
                <label class="field">Canonical Storefront URL *</label>
                <input type="url" name="canonical_base_url" value="{{ $seo['canonical_base_url'] ?? 'http://localhost:3000' }}" required>
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <label class="field">Default Meta Description *</label>
            <textarea name="meta_description" rows="2" required>{{ $seo['meta_description'] ?? '' }}</textarea>
        </div>
        <div class="form-row">
            <div>
                <label class="field">Default Meta Keywords</label>
                <input type="text" name="meta_keywords" value="{{ $seo['meta_keywords'] ?? '' }}">
            </div>
            <div>
                <label class="field">Default OG Image URL</label>
                <input type="text" name="og_image_url" value="{{ $seo['og_image_url'] ?? '/images/hero-banner.png' }}">
            </div>
            <div>
                <label class="field">Search Engine Indexing (robots.txt)</label>
                <select name="robots_index">
                    <option value="1" @selected(!empty($seo['robots_index']))>Allow Indexing (Index, Follow)</option>
                    <option value="0" @selected(empty($seo['robots_index']))>Disallow Crawling (NoIndex)</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label class="field">Google Site Verification Code</label>
                <input type="text" name="google_site_verification" value="{{ $seo['google_site_verification'] ?? '' }}">
            </div>
            <div>
                <label class="field">Bing / Webmaster Verification Code</label>
                <input type="text" name="bing_site_verification" value="{{ $seo['bing_site_verification'] ?? '' }}">
            </div>
        </div>

        <h3 style="margin:14px 0 8px;font-size:15px;">Organization JSON-LD Identity</h3>
        <div class="form-row">
            <div>
                <label class="field">Legal Organization Name *</label>
                <input type="text" name="organization_name" value="{{ $seo['organization_name'] ?? 'Dry Munch Ltd.' }}" required>
            </div>
            <div>
                <label class="field">Public Support Phone</label>
                <input type="text" name="organization_phone" value="{{ $seo['organization_phone'] ?? '+880 1711-234567' }}">
            </div>
            <div>
                <label class="field">Public Support Email</label>
                <input type="email" name="organization_email" value="{{ $seo['organization_email'] ?? 'concierge@drymunch.com' }}">
            </div>
        </div>

        <p style="font-size:12.5px;color:#6A6F68;margin-bottom:12px;">
            Live Sitemap Endpoint: <code>{{ url('/api/v1/seo/sitemap-data') }}</code> → Next.js <code>/sitemap.xml</code> &amp; <code>/robots.txt</code>
        </p>

        <button type="submit" class="btn btn-primary">Save SEO Configuration</button>
    </form>
</div>
@endsection
