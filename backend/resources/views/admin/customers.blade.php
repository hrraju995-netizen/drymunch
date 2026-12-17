@extends('admin.layout')

@section('title', 'Customers Directory — Dry Munch Admin')
@section('heading', 'Customer Directory & CRM')
@section('subheading', 'Complete list of registered customer accounts and guest buyers with phone, email & addresses')

@section('actions')
    <a href="{{ route('admin.customers.export') }}" class="btn btn-outline">⬇ Export Customers CSV</a>
    <button type="button" class="btn btn-primary" data-modal-open="add-customer-modal">+ Add Customer</button>
@endsection

@section('content')
<div class="grid grid-kpi">
    <div class="card kpi-card">
        <div class="kpi-label">Total Customers</div>
        <div class="kpi-val">{{ $stats['total'] }}</div>
        <div class="kpi-hint">Registered + Guest buyers</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Registered Accounts</div>
        <div class="kpi-val">{{ $stats['registered'] }}</div>
        <div class="kpi-hint">Active store members</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Guest Buyers</div>
        <div class="kpi-val">{{ $stats['guest'] }}</div>
        <div class="kpi-hint">Express checkout shoppers</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Lifetime Customer Value</div>
        <div class="kpi-val">৳{{ number_format($stats['revenue_bdt']) }}</div>
        <div class="kpi-hint">Excluding cancelled orders</div>
    </div>
</div>

<div class="card" style="padding:14px 18px;">
    <form method="GET" action="{{ route('admin.customers') }}" class="inline-form" style="justify-content:space-between;">
        <div class="inline-form" style="flex:1;">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search by name, phone (+880...), email, street, or district..." style="max-width:360px;">
            <select name="type" style="max-width:190px;">
                <option value="all" @selected($type === 'all')>All Customers ({{ $stats['total'] }})</option>
                <option value="registered" @selected($type === 'registered')>Registered Accounts ({{ $stats['registered'] }})</option>
                <option value="guest" @selected($type === 'guest')>Guest Buyers ({{ $stats['guest'] }})</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            @if ($search !== '' || $type !== 'all')
                <a href="{{ route('admin.customers') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="card" data-bulk-scope="customers">
    <div class="card-header">
        <h2>Customers ({{ $customers->count() }})</h2>
        <span class="help-text" style="margin:0;">Select customers for bulk CSV export or account actions, or click <strong>View Profile</strong>.</span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="customers" aria-label="Select all customers"></th>
                    <th>Customer</th>
                    <th>Phone &amp; Email</th>
                    <th>Shipping / Saved Address</th>
                    <th>Orders</th>
                    <th>Lifetime Spend</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="customers" value="{{ $c['identifier'] }}" aria-label="Select {{ $c['name'] }}"></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span style="width:36px;height:36px;border-radius:10px;background:{{ $c['is_registered'] ? '#EAF4EA' : '#FEF4DB' }};color:{{ $c['is_registered'] ? '#122911' : '#8B5E2B' }};font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    {{ strtoupper(substr($c['name'], 0, 1)) }}
                                </span>
                                <div>
                                    <strong>{{ $c['name'] }}</strong><br>
                                    <span class="badge {{ $c['is_registered'] ? 'badge-green' : 'badge-amber' }}">
                                        {{ $c['is_registered'] ? 'Registered' : 'Guest Buyer' }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div><code style="font-weight:700;color:#122911;">{{ $c['phone'] ?: '—' }}</code></div>
                            <small style="color:#646B61;">{{ $c['email'] ?: 'No email provided' }}</small>
                        </td>
                        <td style="max-width:260px;">
                            @if ($c['street'] || $c['district'])
                                <div style="font-size:12.5px;color:#181C17;">{{ $c['street'] ?: '—' }}</div>
                                <small style="color:#646B61;">
                                    {{ collect([$c['thana'], $c['district'], $c['post_code']])->filter()->implode(', ') }}
                                </small>
                            @else
                                <span style="color:#9CA3AF;font-size:12px;">No address on file</span>
                            @endif
                        </td>
                        <td><span class="badge badge-gray">{{ $c['orders_count'] }} orders</span></td>
                        <td>
                            <strong style="color:#122911;">৳{{ number_format((int) $c['total_spent_bdt']) }}</strong>
                            @if ($c['last_order_at'])
                                <div style="font-size:11px;color:#646B61;">Last: {{ $c['last_order_at']->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('admin.customers.show', $c['identifier']) }}" class="btn btn-outline btn-sm">View Profile →</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:#646B61;">No customers match your search.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dm-bulk-bar" data-bulk-bar="customers">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="customers">0</span> customer(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.customers.bulk') }}">
            @csrf
            <div data-bulk-inputs="customers" data-bulk-input-name="identifiers[]"></div>
            <input type="hidden" name="bulk_action" value="export_csv">
            <button type="submit" class="btn btn-amber btn-sm">⬇ Export Selected CSV</button>
        </form>
        <form method="POST" action="{{ route('admin.customers.bulk') }}">
            @csrf
            <div data-bulk-inputs="customers" data-bulk-input-name="identifiers[]"></div>
            <input type="hidden" name="bulk_action" value="activate">
            <button type="submit" class="btn btn-outline btn-sm">✓ Activate Accounts</button>
        </form>
        <form method="POST" action="{{ route('admin.customers.bulk') }}">
            @csrf
            <div data-bulk-inputs="customers" data-bulk-input-name="identifiers[]"></div>
            <input type="hidden" name="bulk_action" value="suspend">
            <button type="submit" class="btn btn-outline btn-sm">Suspend Accounts</button>
        </form>
        <form method="POST" action="{{ route('admin.customers.bulk') }}" data-confirm="Delete selected registered customer accounts?">
            @csrf
            <div data-bulk-inputs="customers" data-bulk-input-name="identifiers[]"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Accounts</button>
        </form>
    </div>
</div>

{{-- Add Customer Modal --}}
<div id="add-customer-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Add New Customer</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.customers.store') }}">
            @csrf
            <div class="form-row">
                <div>
                    <label class="field">Full Name *</label>
                    <input type="text" name="name" placeholder="e.g. Nusrat Jahan" required>
                </div>
                <div>
                    <label class="field">Phone Number *</label>
                    <input type="tel" name="phone" placeholder="017XXXXXXXX" required>
                </div>
            </div>
            <div style="margin-bottom:12px;">
                <label class="field">Email Address (optional)</label>
                <input type="email" name="email" placeholder="customer@example.com">
            </div>
            <div style="margin-bottom:12px;">
                <label class="field">Street Address</label>
                <input type="text" name="street" placeholder="House, Road, Block / Area">
            </div>
            <div class="form-row">
                <div>
                    <label class="field">District</label>
                    <input type="text" name="district" value="Dhaka (ঢাকা)">
                </div>
                <div>
                    <label class="field">Thana</label>
                    <input type="text" name="thana" placeholder="e.g. Banani PS">
                </div>
                <div>
                    <label class="field">Post Code</label>
                    <input type="text" name="post_code" placeholder="e.g. 1213">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Customer to Directory</button>
        </form>
    </div>
</div>
@endsection
