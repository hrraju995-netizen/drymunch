@extends('admin.layout')

@section('title', 'Marketing Pixels & Meta CAPI — Dry Munch Admin')
@section('heading', 'Marketing Pixels, Analytics & Meta CAPI')
@section('subheading', 'Configure browser-side tracking (Meta, GTM, GA4, TikTok, Clarity) and server-side Conversions API')

@section('content')
<form method="POST" action="{{ route('admin.marketing.pixels.save') }}">
    @csrf
    <div class="card">
        <h2>Browser Tracking Pixels</h2>
        <div class="form-row">
            <div>
                <label class="field">Global Pixel Tracking</label>
                <select name="enabled">
                    <option value="1" @selected(!empty($pixels['enabled']))>Enabled</option>
                    <option value="0" @selected(empty($pixels['enabled']))>Disabled</option>
                </select>
            </div>
            <div>
                <label class="field">Meta (Facebook) Pixel ID</label>
                <input type="text" name="meta_pixel_id" value="{{ $pixels['meta_pixel_id'] ?? '' }}" placeholder="e.g. 123456789012345">
            </div>
            <div>
                <label class="field">Google Tag Manager (GTM ID)</label>
                <input type="text" name="gtm_id" value="{{ $pixels['gtm_id'] ?? '' }}" placeholder="e.g. GTM-XXXXXXX">
            </div>
        </div>
        <div class="form-row">
            <div>
                <label class="field">Google Analytics 4 (Measurement ID)</label>
                <input type="text" name="ga4_id" value="{{ $pixels['ga4_id'] ?? '' }}" placeholder="e.g. G-XXXXXXXXXX">
            </div>
            <div>
                <label class="field">TikTok Pixel ID</label>
                <input type="text" name="tiktok_pixel_id" value="{{ $pixels['tiktok_pixel_id'] ?? '' }}" placeholder="Optional TikTok Pixel ID">
            </div>
            <div>
                <label class="field">Microsoft Clarity Project ID</label>
                <input type="text" name="clarity_id" value="{{ $pixels['clarity_id'] ?? '' }}" placeholder="Optional Clarity ID">
            </div>
            <div>
                <label class="field">Meta Domain Verification Tag</label>
                <input type="text" name="meta_domain_verification" value="{{ $pixels['meta_domain_verification'] ?? '' }}" placeholder="facebook-domain-verification token">
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Server-Side Meta Conversions API (CAPI)</h2>
        <p style="font-size:12.5px;color:#6A6F68;margin-bottom:12px;">
            Fires server-to-server <code>Purchase</code> events directly from Laravel on order creation (token is encrypted &amp; never exposed publicly).
        </p>
        <div class="form-row">
            <div>
                <label class="field">Enable Server-Side CAPI</label>
                <select name="capi_enabled">
                    <option value="1" @selected(!empty($capi['enabled']))>Enabled</option>
                    <option value="0" @selected(empty($capi['enabled']))>Disabled</option>
                </select>
            </div>
            <div>
                <label class="field">CAPI Pixel ID (defaults to browser Pixel ID)</label>
                <input type="text" name="capi_pixel_id" value="{{ $capi['pixel_id'] ?? '' }}">
            </div>
            <div>
                <label class="field">Conversions API Access Token {{ !empty($capi['access_token_is_set']) ? '(Saved ✓)' : '' }}</label>
                <input type="password" name="capi_access_token" placeholder="{{ !empty($capi['access_token_is_set']) ? '•••••••• (leave blank to keep)' : 'EAAG...' }}">
            </div>
            <div>
                <label class="field">Test Event Code (optional)</label>
                <input type="text" name="capi_test_event_code" value="{{ $capi['test_event_code'] ?? '' }}" placeholder="e.g. TEST12345">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Pixels &amp; CAPI</button>
    </div>
</form>
@endsection
