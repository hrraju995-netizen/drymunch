@extends('admin.layout')

@section('title', 'Shipping & Tax Rules — Dry Munch Admin')
@section('heading', 'Shipping Zones, Delivery Fees & VAT')
@section('subheading', 'Live shipping calculation for Dhaka, All 64 Districts, Free Shipping threshold, and VAT %')

@section('content')
<div class="card">
    <h2>Delivery Zone Rates &amp; Tax Calculation</h2>
    <form method="POST" action="{{ route('admin.shipping.save') }}">
        @csrf
        <div class="form-row">
            <div>
                <label class="field">Dhaka Metro Delivery Fee (BDT) *</label>
                <input type="number" name="dhaka_fee" value="{{ $shipping['dhaka_fee'] ?? 80 }}" min="0" required>
            </div>
            <div>
                <label class="field">Outside Dhaka (64 Districts) Fee (BDT) *</label>
                <input type="number" name="outside_fee" value="{{ $shipping['outside_fee'] ?? 120 }}" min="0" required>
            </div>
            <div>
                <label class="field">Free Delivery Threshold (BDT) *</label>
                <input type="number" name="free_delivery_threshold" value="{{ $shipping['free_delivery_threshold'] ?? 1500 }}" min="0" required>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label class="field">VAT / Tax Percentage (%) *</label>
                <input type="number" name="vat_percent" step="0.1" value="{{ $shipping['vat_percent'] ?? 0 }}" min="0" max="50" required>
            </div>
            <div>
                <label class="field">Tax Label</label>
                <input type="text" name="vat_label" value="{{ $shipping['vat_label'] ?? 'VAT' }}" required>
            </div>
            <div>
                <label class="field">COD Outside Dhaka</label>
                <select name="allow_cod_outside_dhaka">
                    <option value="1" @selected(!empty($shipping['allow_cod_outside_dhaka']))>Allowed</option>
                    <option value="0" @selected(empty($shipping['allow_cod_outside_dhaka']))>Disabled (Advance Only)</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div>
                <label class="field">Estimated Dhaka Delivery Window</label>
                <input type="text" name="estimated_dhaka_days" value="{{ $shipping['estimated_dhaka_days'] ?? '1–2 business days' }}" required>
            </div>
            <div>
                <label class="field">Estimated Nationwide Delivery Window</label>
                <input type="text" name="estimated_outside_days" value="{{ $shipping['estimated_outside_days'] ?? '2–4 business days' }}" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Shipping &amp; Tax Settings</button>
    </form>
</div>
@endsection
