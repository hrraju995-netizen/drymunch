@extends('admin.layout')

@section('title', 'Payments & SMS OTP — Dry Munch Admin')
@section('heading', 'Payments & SMS / WhatsApp Gateways')
@section('subheading', 'Configure Cash on Delivery, bKash, Nagad, SSLCommerz, and OTP providers cleanly')

@section('content')
<div data-tab-group>
    <div class="dm-tabs">
        <button type="button" class="dm-tab-btn active" data-tab-btn="toggles">Checkout Methods</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="bkash">bKash API</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="nagad">Nagad API</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="sslcommerz">SSLCommerz</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="sms">SMS &amp; WhatsApp OTP</button>
    </div>

    <div class="dm-tab-panel active" data-tab-panel="toggles">
        <div class="card">
            <h2>Active Checkout Payment Methods</h2>
            <form method="POST" action="{{ route('admin.integrations.payments.toggles') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Cash on Delivery (COD)</label>
                        <select name="cod_enabled">
                            <option value="1" @selected(!empty($publicPayments['cod_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicPayments['cod_enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">bKash Tokenized</label>
                        <select name="bkash_enabled">
                            <option value="1" @selected(!empty($publicPayments['bkash_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicPayments['bkash_enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Nagad Wallet</label>
                        <select name="nagad_enabled">
                            <option value="1" @selected(!empty($publicPayments['nagad_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicPayments['nagad_enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">SSLCommerz (Card / NetBank)</label>
                        <select name="sslcommerz_enabled">
                            <option value="1" @selected(!empty($publicPayments['sslcommerz_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicPayments['sslcommerz_enabled']))>Disabled</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Update Checkout Payment Options</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="bkash">
        <div class="card">
            <h2>bKash Tokenized Checkout</h2>
            <form method="POST" action="{{ route('admin.integrations.payments.gateway', 'bkash') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($bkash['sandbox']))>Sandbox</option>
                            <option value="0" @selected(empty($bkash['sandbox']))>Live Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Base URL</label>
                        <input type="text" name="base_url" value="{{ $bkash['base_url'] ?? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">App Key</label>
                        <input type="text" name="app_key" value="{{ $bkash['app_key'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">App Secret {{ !empty($bkash['app_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="app_secret" placeholder="{{ !empty($bkash['app_secret_is_set']) ? '••••••••' : 'Enter App Secret' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Username</label>
                        <input type="text" name="username" value="{{ $bkash['username'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Password {{ !empty($bkash['password_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="password" placeholder="{{ !empty($bkash['password_is_set']) ? '••••••••' : 'Enter Password' }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save bKash Keys</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="nagad">
        <div class="card">
            <h2>Nagad Merchant API</h2>
            <form method="POST" action="{{ route('admin.integrations.payments.gateway', 'nagad') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($nagad['sandbox']))>Sandbox</option>
                            <option value="0" @selected(empty($nagad['sandbox']))>Live Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Merchant ID</label>
                        <input type="text" name="merchant_id" value="{{ $nagad['merchant_id'] ?? '' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Merchant Account Number</label>
                        <input type="text" name="merchant_number" value="{{ $nagad['merchant_number'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Nagad Public Key</label>
                        <input type="text" name="public_key" value="{{ $nagad['public_key'] ?? '' }}">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="field">Merchant Private Key {{ !empty($nagad['private_key_is_set']) ? '(Saved ✓)' : '' }}</label>
                    <input type="password" name="private_key" placeholder="{{ !empty($nagad['private_key_is_set']) ? '••••••••' : 'Paste RSA Private Key' }}">
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save Nagad Keys</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="sslcommerz">
        <div class="card">
            <h2>SSLCommerz Store</h2>
            <form method="POST" action="{{ route('admin.integrations.payments.gateway', 'sslcommerz') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($sslcommerz['sandbox']))>Sandbox</option>
                            <option value="0" @selected(empty($sslcommerz['sandbox']))>Live Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Store ID</label>
                        <input type="text" name="store_id" value="{{ $sslcommerz['store_id'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Store Password {{ !empty($sslcommerz['store_password_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="store_password" placeholder="{{ !empty($sslcommerz['store_password_is_set']) ? '••••••••' : 'Enter Store Password' }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save SSLCommerz Keys</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="sms">
        <div class="card">
            <h2>SMS &amp; WhatsApp OTP Gateway</h2>
            <p class="help-text" style="margin-bottom:14px;">Enable SMS OTP, WhatsApp OTP, or both to require mobile verification during checkout. Disable both channels to turn off the entire OTP verification system on checkout.</p>
            <form method="POST" action="{{ route('admin.integrations.sms.save') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">SMS OTP Status</label>
                        <select name="otp_enabled">
                            <option value="1" @selected(!empty($publicSms['otp_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicSms['otp_enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">WhatsApp OTP Status</label>
                        <select name="whatsapp_enabled">
                            <option value="1" @selected(!empty($publicSms['whatsapp_enabled']))>Enabled</option>
                            <option value="0" @selected(empty($publicSms['whatsapp_enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Provider</label>
                        <select name="provider">
                            <option value="log" @selected(($smsGateway['provider'] ?? 'log') === 'log')>Local Log / Sandbox</option>
                            <option value="ssl_wireless" @selected(($smsGateway['provider'] ?? '') === 'ssl_wireless')>SSL Wireless (BD)</option>
                            <option value="whatsapp_cloud" @selected(($smsGateway['provider'] ?? '') === 'whatsapp_cloud')>WhatsApp Cloud API</option>
                            <option value="custom" @selected(($smsGateway['provider'] ?? '') === 'custom')>Custom HTTP Gateway</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Sender ID / SID</label>
                        <input type="text" name="sender_id" value="{{ $smsGateway['sender_id'] ?? 'DRYMUNCH' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">SMS API Token {{ !empty($smsGateway['api_token_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="api_token" placeholder="{{ !empty($smsGateway['api_token_is_set']) ? '••••••••' : 'Enter API Token' }}">
                    </div>
                    <div>
                        <label class="field">WhatsApp Cloud Token {{ !empty($smsGateway['whatsapp_token_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="whatsapp_token" placeholder="{{ !empty($smsGateway['whatsapp_token_is_set']) ? '••••••••' : 'Optional Meta WA Token' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">WhatsApp Phone Number ID</label>
                        <input type="text" name="whatsapp_phone_number_id" value="{{ $smsGateway['whatsapp_phone_number_id'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Custom SMS API URL</label>
                        <input type="text" name="api_url" value="{{ $smsGateway['api_url'] ?? '' }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save SMS &amp; WhatsApp Settings</button>
            </form>

            <div style="margin-top:20px;padding-top:18px;border-top:1px solid #EFECE3;">
                <h3 style="font-size:14.5px;font-weight:800;color:#122911;margin-bottom:8px;">Send Live Test OTP</h3>
                <p class="help-text" style="margin-bottom:10px;">Test your saved WhatsApp Cloud API or SMS gateway right now with your own Bangladeshi mobile number.</p>
                <form method="POST" action="{{ route('admin.integrations.sms.test') }}" class="inline-form">
                    @csrf
                    <input type="tel" name="test_phone" placeholder="017XXXXXXXX" style="max-width:220px;" required>
                    <select name="test_channel" style="max-width:170px;">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                    </select>
                    <button type="submit" class="btn btn-amber">Send Test OTP</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
