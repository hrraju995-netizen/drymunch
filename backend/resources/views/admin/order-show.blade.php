@extends('admin.layout')

@section('title', "Order {$order->order_ref} — Dry Munch Admin")
@section('heading', "Order {$order->order_ref}")
@section('subheading', "Placed on {$order->created_at?->format('d M Y, h:i A')}")

@section('actions')
    @if (\Illuminate\Support\Facades\Route::has('admin.orders.invoice'))
        <button type="button" class="btn btn-outline" data-preview-url="{{ route('admin.orders.invoice', $order->id) }}" data-preview-title="Invoice Preview — {{ $order->order_ref }}">👁 Preview Invoice</button>
        <a href="{{ route('admin.orders.invoice', ['id' => $order->id, 'print' => 1]) }}" target="_blank" class="btn btn-outline">🖨 Print Invoice</a>
        <a href="{{ route('admin.orders.invoice', ['id' => $order->id, 'download' => 1]) }}" class="btn btn-amber">⬇ Download Invoice</a>
    @endif
    <a href="{{ route('admin.orders') }}" class="btn btn-outline">← All Orders</a>
@endsection

@section('content')
<div style="margin-bottom:14px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;">
    <a href="{{ route('admin.orders') }}" class="btn btn-outline btn-sm">← Back to Orders</a>
    @if (\Illuminate\Support\Facades\Route::has('admin.orders.invoice'))
        <div class="inline-form">
            <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="btn btn-outline btn-sm">View Invoice</a>
            <a href="{{ route('admin.orders.invoice', ['id' => $order->id, 'download' => 1]) }}" class="btn btn-primary btn-sm">⬇ Download Invoice</a>
        </div>
    @endif
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Customer &amp; Shipping Details</h2>
        <p style="font-size:13.5px; margin-bottom:8px;">
            <strong>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</strong><br>
            Phone: {{ $order->customer_phone }}
            @if ($order->phone_verified_at)
                <span class="badge badge-green">OTP Verified</span>
            @endif
            <br>
            Email: {{ $order->customer_email ?: '—' }}
        </p>
        <p style="font-size:13px; color:#4E544C;">
            {{ $order->shipping_street }}<br>
            Thana: {{ $order->shipping_thana }}, District: {{ $order->shipping_district }} ({{ $order->shipping_post_code }})<br>
            Zone: <strong>{{ strtoupper($order->delivery_zone) }}</strong>
        </p>
        @if ($order->rider_note)
            <p style="margin-top:10px; font-size:12.5px; background:#FDF2D6; padding:8px 10px; border-radius:8px;">
                <strong>Rider Note:</strong> {{ $order->rider_note }}
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Update Status &amp; Courier Dispatch</h2>
        <form method="POST" action="{{ route('admin.orders.status', $order->id) }}" style="margin-bottom:16px;">
            @csrf
            @method('PATCH')
            <div class="form-row">
                <div>
                    <label class="field">Order Status</label>
                    <select name="order_status">
                        @foreach (['pending','confirmed','packed','shipped','delivered','cancelled'] as $st)
                            <option value="{{ $st }}" @selected($order->order_status === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field">Payment Status</label>
                    <select name="payment_status">
                        @foreach (['unpaid','pending','paid','failed','refunded'] as $ps)
                            <option value="{{ $ps }}" @selected($order->payment_status === $ps)>{{ ucfirst($ps) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Status</button>
        </form>

        <form method="POST" action="{{ route('admin.orders.dispatch', $order->id) }}" class="inline-form" style="padding-top:12px; border-top:1px solid #F2EFE7;">
            @csrf
            <div style="width:160px;">
                <select name="provider">
                    <option value="pathao" @selected($order->courier_provider === 'pathao')>Pathao Courier</option>
                    <option value="steadfast" @selected($order->courier_provider === 'steadfast')>Steadfast</option>
                    <option value="redx" @selected($order->courier_provider === 'redx')>RedX</option>
                    <option value="ecofleet" @selected($order->courier_provider === 'ecofleet')>EcoFleet</option>
                </select>
            </div>
            <button type="submit" class="btn btn-amber">Dispatch Courier</button>
            @if ($order->tracking_code)
                <span class="badge badge-green">Tracking: {{ $order->tracking_code }}</span>
            @endif
        </form>
    </div>
</div>

<div class="card">
    <h2>Order Items &amp; Summary</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Weight</th>
                    <th>Unit Price</th>
                    <th>Qty</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:12px;">
                                <img src="{{ $item->resolvedImageUrl() }}" alt="{{ $item->title_snapshot }}" style="width:54px;height:54px;border-radius:11px;object-fit:cover;border:1px solid #E5E0D5;background:#FAF9F5;flex-shrink:0;">
                                <div>
                                    @if ($item->product_id && \Illuminate\Support\Facades\Route::has('admin.products.show'))
                                        <a href="{{ route('admin.products.show', $item->product_id) }}" style="font-weight:800;color:#122911;text-decoration:underline;">{{ $item->title_snapshot }}</a>
                                    @else
                                        <strong>{{ $item->title_snapshot }}</strong>
                                    @endif
                                    <div style="font-size:11.5px;color:#646B61;">/{{ $item->product_slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge badge-gray">{{ $item->weight_snapshot }}</span></td>
                        <td>৳{{ number_format($item->unit_price_bdt) }}</td>
                        <td><strong>{{ $item->quantity }}</strong></td>
                        <td><strong>৳{{ number_format($item->line_total_bdt) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px; text-align:right; font-size:13.5px;">
        <div>Subtotal: <strong>৳{{ number_format($order->subtotal_bdt) }}</strong></div>
        @if ($order->discount_bdt > 0)
            <div style="color:#1D4722;">Discount ({{ $order->voucher_code }}): <strong>-৳{{ number_format($order->discount_bdt) }}</strong></div>
        @endif
        <div>Shipping: <strong>৳{{ number_format($order->shipping_fee_bdt) }}</strong></div>
        @if (($order->tax_bdt ?? 0) > 0)
            <div>VAT & Tax: <strong>৳{{ number_format($order->tax_bdt) }}</strong></div>
        @endif
        <div style="font-size:17px; color:#122911; margin-top:4px;">Total Payable: <strong>৳{{ number_format($order->total_payable_bdt) }} BDT</strong></div>
    </div>
</div>
@endsection
