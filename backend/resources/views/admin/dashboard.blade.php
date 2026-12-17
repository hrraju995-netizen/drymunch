@extends('admin.layout')

@section('title', 'Dashboard — Dry Munch Admin')
@section('heading', 'Dashboard Overview')
@section('subheading', 'Live sales, orders, inventory alerts & quick management shortcuts')

@section('actions')
    @if (auth()->user()->hasAdminPermission('products.manage'))
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Add Product</a>
    @endif
    @if (auth()->user()->hasAdminPermission('orders.manage'))
        <a href="{{ route('admin.orders') }}" class="btn btn-outline">View Orders</a>
    @endif
@endsection

@section('content')
        @if ($canOrders)
            <div class="grid grid-kpi">
                <div class="card kpi-card">
                    <div class="kpi-label">Total Revenue</div>
                    <div class="kpi-val">৳{{ number_format($stats['total_revenue']) }}</div>
                    <div class="kpi-hint">Excluding cancelled orders</div>
                </div>
                <div class="card kpi-card">
                    <div class="kpi-label">Paid Revenue</div>
                    <div class="kpi-val" style="color:#16401B;">৳{{ number_format($stats['paid_revenue']) }}</div>
                    <div class="kpi-hint">Settled online &amp; COD</div>
                </div>
                <div class="card kpi-card">
                    <div class="kpi-label">Total Orders</div>
                    <div class="kpi-val">{{ $stats['total_orders'] }}</div>
                    <div class="kpi-hint">{{ $stats['pending_orders'] }} pending confirmation</div>
                </div>
                <div class="card kpi-card">
                    <div class="kpi-label">Store Catalog</div>
                    <div class="kpi-val">{{ $stats['active_products'] }}</div>
                    <div class="kpi-hint">{{ $stats['total_customers'] }} registered accounts</div>
                </div>
            </div>
        @endif

<div class="card" style="padding:16px 20px;">
    <div class="card-header" style="border:none;padding:0;margin-bottom:10px;">
        <h2 style="margin:0;font-size:14px;">Quick Actions</h2>
    </div>
    <div class="inline-form">
        @if (auth()->user()->hasAdminPermission('products.manage'))
            <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">+ Add New Product</a>
        @endif
        @if (auth()->user()->hasAdminPermission('taxonomy.manage'))
            <a href="{{ route('admin.categories') }}" class="btn btn-outline btn-sm">Categories &amp; Sub-Categories</a>
        @endif
        @if (auth()->user()->hasAdminPermission('customers.manage'))
            <a href="{{ route('admin.customers') }}" class="btn btn-outline btn-sm">Customer Directory</a>
        @endif
        @if (auth()->user()->hasAdminPermission('appearance.manage'))
            <a href="{{ route('admin.appearance.header_footer') }}" class="btn btn-outline btn-sm">Logo, Favicon &amp; Menu</a>
        @endif
        @if (auth()->user()->hasAdminPermission('pages.manage'))
            <a href="{{ route('admin.pages.create') }}" class="btn btn-outline btn-sm">+ Create Page</a>
        @endif
        @if (auth()->user()->hasAdminPermission('staff.manage'))
            <a href="{{ route('admin.staff') }}" class="btn btn-amber btn-sm">Manage Staff &amp; Roles</a>
        @endif
    </div>
</div>

<div class="grid grid-2">
    @if ($canOrders)
    <div class="card">
        <div class="card-header">
            <h2>Recent Orders</h2>
            <a href="{{ route('admin.orders') }}" style="font-size:12px;font-weight:700;color:#8B5E2B;">All Orders →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order Ref</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td><strong>{{ $order->order_ref }}</strong></td>
                            <td>
                                {{ $order->customer_first_name }} {{ $order->customer_last_name }}<br>
                                <small style="color:#646B61;">{{ $order->customer_phone }}</small>
                            </td>
                            <td><strong>৳{{ number_format($order->total_payable_bdt) }}</strong></td>
                            <td><span class="badge {{ $order->order_status === 'delivered' || $order->order_status === 'confirmed' ? 'badge-green' : ($order->order_status === 'cancelled' ? 'badge-red' : 'badge-amber') }}">{{ $order->order_status }}</span></td>
                            <td style="text-align:right;">
                                <div class="inline-form" style="justify-content:flex-end;">
                                    <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank">Invoice</a>
                                    <a class="btn btn-primary btn-sm" href="{{ route('admin.orders.show', $order->id) }}">Manage</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="color:#646B61;text-align:center;padding:22px;">No orders placed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if ($canProducts)
    <div class="card">
        <div class="card-header">
            <h2>Low Stock Alerts (&le; 20 units)</h2>
            <a href="{{ route('admin.products') }}" style="font-size:12px;font-weight:700;color:#8B5E2B;">Inventory →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Pack</th>
                        <th>Stock</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lowStockVariants as $variant)
                        <tr>
                            <td><strong>{{ $variant->product?->title }}</strong></td>
                            <td>{{ $variant->weight_label }}</td>
                            <td><span class="badge {{ $variant->stock_qty <= 5 ? 'badge-red' : 'badge-amber' }}">{{ $variant->stock_qty }}</span></td>
                            <td style="text-align:right;"><a class="btn btn-outline btn-sm" href="{{ route('admin.products') }}">Restock</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#16401B;text-align:center;padding:22px;">All pack variants have healthy stock.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
