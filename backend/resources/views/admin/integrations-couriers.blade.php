@extends('admin.layout')

@section('title', 'Courier Integrations — Dry Munch Admin')
@section('heading', 'Courier & Logistics Integrations')
@section('subheading', 'Configure Pathao, Steadfast, RedX, and EcoFleet API credentials cleanly (all secrets are encrypted)')

@section('content')
<div data-tab-group>
    <div class="dm-tabs">
        <button type="button" class="dm-tab-btn active" data-tab-btn="pathao">Pathao Courier</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="steadfast">Steadfast</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="redx">RedX</button>
        <button type="button" class="dm-tab-btn" data-tab-btn="ecofleet">EcoFleet / Custom</button>
    </div>

    <div class="dm-tab-panel active" data-tab-panel="pathao">
        <div class="card">
            <div class="card-header">
                <h2>Pathao Courier API</h2>
                <span class="badge {{ !empty($pathao['enabled']) ? 'badge-green' : 'badge-gray' }}">{{ !empty($pathao['enabled']) ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <p class="help-text" style="margin-bottom:14px;">Webhook URL: <code>{{ url('/api/v1/webhooks/courier/pathao') }}</code></p>
            <form method="POST" action="{{ route('admin.integrations.couriers.save', 'pathao') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Status</label>
                        <select name="enabled">
                            <option value="1" @selected(!empty($pathao['enabled']))>Enabled</option>
                            <option value="0" @selected(empty($pathao['enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($pathao['sandbox']))>Sandbox Mode</option>
                            <option value="0" @selected(empty($pathao['sandbox']))>Live Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Store ID</label>
                        <input type="text" name="store_id" value="{{ $pathao['store_id'] ?? '' }}" placeholder="e.g. 12345">
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Base API URL</label>
                    <input type="text" name="base_url" value="{{ $pathao['base_url'] ?? 'https://courier-api-sandbox.pathao.com' }}">
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Client ID</label>
                        <input type="text" name="client_id" value="{{ $pathao['client_id'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Client Secret {{ !empty($pathao['client_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="client_secret" placeholder="{{ !empty($pathao['client_secret_is_set']) ? '•••••••• (leave blank to keep)' : 'Enter Client Secret' }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Merchant Email / Username</label>
                        <input type="text" name="username" value="{{ $pathao['username'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">Password {{ !empty($pathao['password_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="password" placeholder="{{ !empty($pathao['password_is_set']) ? '••••••••' : 'Enter Password' }}">
                    </div>
                    <div>
                        <label class="field">Webhook Secret {{ !empty($pathao['webhook_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="webhook_secret" placeholder="Optional signature check">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save Pathao Settings</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="steadfast">
        <div class="card">
            <div class="card-header">
                <h2>Steadfast Courier API</h2>
                <span class="badge {{ !empty($steadfast['enabled']) ? 'badge-green' : 'badge-gray' }}">{{ !empty($steadfast['enabled']) ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <p class="help-text" style="margin-bottom:14px;">Webhook URL: <code>{{ url('/api/v1/webhooks/courier/steadfast') }}</code></p>
            <form method="POST" action="{{ route('admin.integrations.couriers.save', 'steadfast') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Status</label>
                        <select name="enabled">
                            <option value="1" @selected(!empty($steadfast['enabled']))>Enabled</option>
                            <option value="0" @selected(empty($steadfast['enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($steadfast['sandbox']))>Sandbox Mode</option>
                            <option value="0" @selected(empty($steadfast['sandbox']))>Live Production</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Base API URL</label>
                    <input type="text" name="base_url" value="{{ $steadfast['base_url'] ?? 'https://portal.packzy.com/api/v1' }}">
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Api-Key</label>
                        <input type="text" name="api_key" value="{{ $steadfast['api_key'] ?? '' }}" placeholder="Steadfast Api-Key">
                    </div>
                    <div>
                        <label class="field">Secret-Key {{ !empty($steadfast['secret_key_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="secret_key" placeholder="{{ !empty($steadfast['secret_key_is_set']) ? '•••••••• (leave blank to keep)' : 'Enter Secret-Key' }}">
                    </div>
                    <div>
                        <label class="field">Webhook Secret {{ !empty($steadfast['webhook_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="webhook_secret" placeholder="Optional signature check">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save Steadfast Settings</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="redx">
        <div class="card">
            <div class="card-header">
                <h2>RedX Courier API</h2>
                <span class="badge {{ !empty($redx['enabled']) ? 'badge-green' : 'badge-gray' }}">{{ !empty($redx['enabled']) ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <p class="help-text" style="margin-bottom:14px;">Webhook URL: <code>{{ url('/api/v1/webhooks/courier/redx') }}</code></p>
            <form method="POST" action="{{ route('admin.integrations.couriers.save', 'redx') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Status</label>
                        <select name="enabled">
                            <option value="1" @selected(!empty($redx['enabled']))>Enabled</option>
                            <option value="0" @selected(empty($redx['enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($redx['sandbox']))>Sandbox Mode</option>
                            <option value="0" @selected(empty($redx['sandbox']))>Live Production</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Pickup Store ID</label>
                        <input type="text" name="pickup_store_id" value="{{ $redx['pickup_store_id'] ?? '' }}">
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Base API URL</label>
                    <input type="text" name="base_url" value="{{ $redx['base_url'] ?? 'https://openapi.redx.com.bd/v1.0.0-beta' }}">
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Bearer Access Token {{ !empty($redx['access_token_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="access_token" placeholder="{{ !empty($redx['access_token_is_set']) ? '••••••••' : 'Enter RedX Token' }}">
                    </div>
                    <div>
                        <label class="field">Webhook Secret {{ !empty($redx['webhook_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="webhook_secret" placeholder="Optional webhook secret">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save RedX Settings</button>
            </form>
        </div>
    </div>

    <div class="dm-tab-panel" data-tab-panel="ecofleet">
        <div class="card">
            <div class="card-header">
                <h2>EcoFleet / Custom Courier</h2>
                <span class="badge {{ !empty($ecofleet['enabled']) ? 'badge-green' : 'badge-gray' }}">{{ !empty($ecofleet['enabled']) ? 'Enabled' : 'Disabled' }}</span>
            </div>
            <p class="help-text" style="margin-bottom:14px;">Webhook URL: <code>{{ url('/api/v1/webhooks/courier/ecofleet') }}</code></p>
            <form method="POST" action="{{ route('admin.integrations.couriers.save', 'ecofleet') }}">
                @csrf
                <div class="form-row">
                    <div>
                        <label class="field">Status</label>
                        <select name="enabled">
                            <option value="1" @selected(!empty($ecofleet['enabled']))>Enabled</option>
                            <option value="0" @selected(empty($ecofleet['enabled']))>Disabled</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">Environment</label>
                        <select name="sandbox">
                            <option value="1" @selected(!empty($ecofleet['sandbox']))>Sandbox Mode</option>
                            <option value="0" @selected(empty($ecofleet['sandbox']))>Live Production</option>
                        </select>
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Base API URL</label>
                    <input type="text" name="base_url" value="{{ $ecofleet['base_url'] ?? '' }}" placeholder="https://api.ecofleet.example">
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">API Key</label>
                        <input type="text" name="api_key" value="{{ $ecofleet['api_key'] ?? '' }}">
                    </div>
                    <div>
                        <label class="field">API Secret {{ !empty($ecofleet['api_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="api_secret" placeholder="{{ !empty($ecofleet['api_secret_is_set']) ? '••••••••' : 'Enter Secret' }}">
                    </div>
                    <div>
                        <label class="field">Webhook Secret {{ !empty($ecofleet['webhook_secret_is_set']) ? '(Saved ✓)' : '' }}</label>
                        <input type="password" name="webhook_secret" placeholder="Optional webhook secret">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg">Save EcoFleet Settings</button>
            </form>
        </div>
    </div>
</div>
@endsection
