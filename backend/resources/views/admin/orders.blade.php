@extends('admin.layout')

@section('title', 'Orders — Dry Munch Admin')
@section('heading', 'Orders & Courier Dispatch')
@section('subheading', 'View ordered items with photos, dispatch bulk orders to courier, and download batch invoices')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('admin.orders') }}" class="inline-form">
        <div style="flex:1; min-width:200px;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search Order ID (DM-...), phone, or customer...">
        </div>
        <div style="width:165px;">
            <select name="order_status">
                <option value="">All Order Status</option>
                @foreach (['pending','confirmed','packed','shipped','delivered','cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('order_status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div style="width:160px;">
            <select name="payment_status">
                <option value="">All Payment</option>
                @foreach (['unpaid','pending','paid','failed','refunded'] as $ps)
                    <option value="{{ $ps }}" @selected(request('payment_status') === $ps)>{{ ucfirst($ps) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="{{ route('admin.orders') }}" class="btn btn-outline">Reset</a>
    </form>
</div>

<div class="card" data-bulk-scope="orders">
    <div class="card-header">
        <h2>Orders ({{ $orders->total() }})</h2>
        <span class="help-text" style="margin:0;">Select orders to dispatch together to courier or download all invoices at once.</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="orders" aria-label="Select all orders"></th>
                    <th>Order Ref</th>
                    <th>Ordered Items</th>
                    <th>Customer</th>
                    <th>Payable</th>
                    <th>Payment &amp; Status</th>
                    <th>Courier</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="orders" value="{{ $order->id }}" aria-label="Select {{ $order->order_ref }}"></td>
                        <td>
                            <strong>{{ $order->order_ref }}</strong><br>
                            <small style="color:#646B61;">{{ $order->created_at?->format('d M, H:i') }}</small>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="display:flex;align-items:center;">
                                    @foreach ($order->items->take(3) as $idx => $item)
                                        <img src="{{ $item->resolvedImageUrl() }}"
                                             alt="{{ $item->title_snapshot }}"
                                             title="{{ $item->title_snapshot }} ({{ $item->weight_snapshot }} × {{ $item->quantity }})"
                                             style="width:36px;height:36px;border-radius:9px;object-fit:cover;border:2px solid #FFF;box-shadow:0 1px 3px rgba(0,0,0,0.14);margin-left:{{ $idx > 0 ? '-10px' : '0' }};background:#FAF9F5;">
                                    @endforeach
                                </div>
                                <div style="font-size:12px;">
                                    <strong>{{ $order->items->first()?->title_snapshot ?? 'Order Items' }}</strong>
                                    @if ($order->items->count() > 1)
                                        <span class="badge badge-gray">+{{ $order->items->count() - 1 }}</span>
                                    @endif
                                    <div style="color:#646B61;">{{ ucfirst($order->delivery_zone) }} • {{ $order->items->sum('quantity') }} pcs</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <strong>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</strong><br>
                            <small style="color:#646B61;">{{ $order->customer_phone }}</small>
                        </td>
                        <td><strong>৳{{ number_format($order->total_payable_bdt) }}</strong></td>
                        <td>
                            <div>{{ strtoupper($order->payment_method) }} <span class="badge {{ $order->payment_status === 'paid' ? 'badge-green' : 'badge-gray' }}">{{ $order->payment_status }}</span></div>
                            <span class="badge {{ $order->order_status === 'delivered' || $order->order_status === 'confirmed' ? 'badge-green' : ($order->order_status === 'cancelled' ? 'badge-red' : 'badge-amber') }}" style="margin-top:4px;">{{ $order->order_status }}</span>
                        </td>
                        <td>{{ $order->tracking_code ? "{$order->courier_provider}: {$order->tracking_code}" : '—' }}</td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ route('admin.orders.invoice', $order->id) }}" data-preview-title="Invoice — {{ $order->order_ref }}">👁 Preview</button>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.orders.invoice', ['id' => $order->id, 'download' => 1]) }}">⬇ Invoice</a>
                                <a class="btn btn-primary btn-sm" href="{{ route('admin.orders.show', $order->id) }}">Manage</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="color:#646B61;text-align:center;padding:24px;">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $orders->links() }}</div>
</div>

{{-- Sticky Bulk Orders Bar --}}
<div class="dm-bulk-bar" data-bulk-bar="orders">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="orders">0</span> order(s) selected
    </div>
    <div class="inline-form" style="gap:10px;">
        <form method="POST" action="{{ route('admin.orders.bulk') }}" class="inline-form">
            @csrf
            <div data-bulk-inputs="orders"></div>
            <input type="hidden" name="bulk_action" value="dispatch_courier">
            <select name="courier_provider">
                <option value="steadfast">Steadfast</option>
                <option value="pathao">Pathao</option>
                <option value="redx">RedX</option>
                <option value="ecofleet">EcoFleet</option>
            </select>
            <button type="submit" class="btn btn-amber btn-sm">🚚 Dispatch Selected</button>
        </form>

        <a href="{{ route('admin.orders.bulk_invoices') }}" target="_blank" class="btn btn-outline btn-sm" data-bulk-link="orders" data-base-href="{{ route('admin.orders.bulk_invoices', ['print' => 1]) }}">🖨 Print All Invoices</a>
        <a href="{{ route('admin.orders.bulk_invoices') }}" class="btn btn-outline btn-sm" data-bulk-link="orders" data-base-href="{{ route('admin.orders.bulk_invoices', ['download' => 1]) }}">⬇ Download All Invoices</a>

        <form method="POST" action="{{ route('admin.orders.bulk') }}" class="inline-form">
            @csrf
            <div data-bulk-inputs="orders"></div>
            <input type="hidden" name="bulk_action" value="update_status">
            <select name="order_status">
                <option value="confirmed">Confirmed</option>
                <option value="packed">Packed</option>
                <option value="shipped">Shipped</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="submit" class="btn btn-outline btn-sm">Apply Status</button>
        </form>

        <form method="POST" action="{{ route('admin.orders.bulk') }}" data-confirm="Delete all selected orders?">
            @csrf
            <div data-bulk-inputs="orders"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
        </form>
    </div>
</div>
@endsection
