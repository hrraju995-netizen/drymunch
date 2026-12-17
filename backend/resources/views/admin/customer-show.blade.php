@extends('admin.layout')

@section('title', "{$profile['name']} — Customer Profile")
@section('heading', $profile['name'])
@section('subheading', $profile['is_registered'] ? 'Registered Customer Account & Full Order Ledger' : 'Guest Buyer Profile & Order History')

@section('actions')
    <a href="{{ route('admin.customers') }}" class="btn btn-outline">← Back to Customers</a>
@endsection

@section('content')
<div class="grid grid-kpi">
    <div class="card kpi-card">
        <div class="kpi-label">Account Type</div>
        <div class="kpi-val" style="font-size:19px;">{{ $profile['is_registered'] ? 'Registered Account' : 'Guest Buyer' }}</div>
        <div class="kpi-hint">Since {{ $profile['joined_at'] ? $profile['joined_at']->format('d M Y') : '—' }}</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Total Orders</div>
        <div class="kpi-val">{{ $summary['orders_count'] }}</div>
        <div class="kpi-hint">{{ $summary['delivered_count'] }} delivered</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Lifetime Spend</div>
        <div class="kpi-val">৳{{ number_format((int) $summary['total_spent_bdt']) }}</div>
        <div class="kpi-hint">Total paid &amp; confirmed</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Primary Phone</div>
        <div class="kpi-val" style="font-size:18px;"><code>{{ $profile['phone'] }}</code></div>
        <div class="kpi-hint">{{ $profile['email'] }}</div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h2>Contact &amp; Address Details</h2>
            <span class="badge {{ $profile['is_active'] ? 'badge-green' : 'badge-red' }}">{{ $profile['is_active'] ? 'Active' : 'Suspended' }}</span>
        </div>

        @if ($profile['is_registered'] && $user)
            <form method="POST" action="{{ route('admin.customers.update', $user->id) }}">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <div>
                        <label class="field">Full Name *</label>
                        <input type="text" name="name" value="{{ $user->name }}" required>
                    </div>
                    <div>
                        <label class="field">Phone Number *</label>
                        <input type="tel" name="phone" value="{{ $user->phone }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Email Address *</label>
                        <input type="email" name="email" value="{{ $user->email }}" required>
                    </div>
                    <div>
                        <label class="field">Status</label>
                        <select name="is_active">
                            <option value="1" @selected($user->is_active)>Active</option>
                            <option value="0" @selected(!$user->is_active)>Suspended</option>
                        </select>
                    </div>
                </div>
                @php $addr = $profile['primary_address']; @endphp
                <div style="margin-bottom:12px;">
                    <label class="field">Default Street Address</label>
                    <input type="text" name="street" value="{{ $addr?->street }}">
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">District</label>
                        <input type="text" name="district" value="{{ $addr?->district }}">
                    </div>
                    <div>
                        <label class="field">Thana</label>
                        <input type="text" name="thana" value="{{ $addr?->thana }}">
                    </div>
                    <div>
                        <label class="field">Post Code</label>
                        <input type="text" name="post_code" value="{{ $addr?->post_code }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Customer Changes</button>
            </form>
        @else
            <div style="font-size:13.5px;line-height:1.8;">
                <div><strong>Name:</strong> {{ $profile['name'] }}</div>
                <div><strong>Phone:</strong> <code>{{ $profile['phone'] }}</code></div>
                <div><strong>Email:</strong> {{ $profile['email'] }}</div>
                @if ($profile['primary_address'])
                    <div style="margin-top:10px;padding:12px;border-radius:12px;background:#FAF9F5;border:1px solid #E5E0D5;">
                        <strong>Latest Shipping Address:</strong><br>
                        {{ $profile['primary_address']->street }}<br>
                        Thana: {{ $profile['primary_address']->thana }}, {{ $profile['primary_address']->district }} ({{ $profile['primary_address']->post_code }})
                    </div>
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Saved &amp; Used Addresses</h2>
        @if ($profile['addresses']->isNotEmpty())
            @foreach ($profile['addresses'] as $a)
                <div style="padding:12px;border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;margin-bottom:10px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                        <strong>{{ $a->label }}</strong>
                        @if ($a->is_default)
                            <span class="badge badge-green">Default</span>
                        @endif
                    </div>
                    <div style="font-size:13px;color:#4E544C;">
                        {{ $a->street }}<br>
                        {{ $a->thana }}, {{ $a->post_office ? $a->post_office . ', ' : '' }}{{ $a->district }} — {{ $a->post_code }}
                    </div>
                </div>
            @endforeach
        @elseif ($profile['primary_address'])
            <div style="padding:12px;border:1px solid #E5E0D5;border-radius:12px;background:#FAF9F5;">
                <strong>Checkout Shipping Address</strong>
                <div style="font-size:13px;color:#4E544C;margin-top:4px;">
                    {{ $profile['primary_address']->street }}<br>
                    {{ $profile['primary_address']->thana }}, {{ $profile['primary_address']->district }} ({{ $profile['primary_address']->post_code }})
                </div>
            </div>
        @else
            <p style="color:#646B61;">No saved addresses yet.</p>
        @endif
    </div>
</div>

<div class="card">
    <h2>Order History ({{ $orders->count() }})</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Order Ref</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Total Payable</th>
                    <th>Payment</th>
                    <th>Order Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><strong>{{ $order->order_ref }}</strong></td>
                        <td>{{ $order->created_at?->format('d M Y, h:i A') }}</td>
                        <td>{{ $order->items->sum('quantity') }} pcs</td>
                        <td><strong>৳{{ number_format($order->total_payable_bdt) }}</strong></td>
                        <td>
                            {{ strtoupper($order->payment_method) }}
                            <span class="badge {{ $order->payment_status === 'paid' ? 'badge-green' : 'badge-gray' }}">{{ $order->payment_status }}</span>
                        </td>
                        <td><span class="badge {{ $order->order_status === 'delivered' ? 'badge-green' : ($order->order_status === 'cancelled' ? 'badge-red' : 'badge-amber') }}">{{ $order->order_status }}</span></td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                @if (\Illuminate\Support\Facades\Route::has('admin.orders.invoice'))
                                    <a href="{{ route('admin.orders.invoice', $order->id) }}" class="btn btn-outline btn-sm">Invoice</a>
                                @endif
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-primary btn-sm">Manage</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:24px;color:#646B61;">This customer has not placed any orders yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
