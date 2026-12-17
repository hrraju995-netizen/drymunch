<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Invoices ({{ $orders->count() }} Orders) — {{ $navbar['brand_name'] ?? 'Dry Munch' }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #F3F1EA;
            color: #1A1D19;
            padding: 24px 16px 48px;
            line-height: 1.5;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #122911;
            color: #FFF;
            padding: 12px 18px;
            border-radius: 14px;
        }
        .toolbar-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 9px;
            font-size: 12.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-gold { background: #F5A623; color: #122911; }
        .btn-white { background: #FFF; color: #122911; }
        .btn-ghost { background: rgba(255,255,255,0.12); color: #FFF; border-color: rgba(255,255,255,0.2); }

        .sheet {
            max-width: 820px;
            margin: 0 auto 24px;
            background: #FFFFFF;
            border: 1px solid #E5E0D5;
            border-radius: 18px;
            padding: 34px 38px;
            box-shadow: 0 10px 28px rgba(18, 41, 17, 0.08);
            page-break-after: always;
        }
        .sheet:last-of-type { page-break-after: auto; }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 16px;
            padding-bottom: 18px;
            border-bottom: 2px solid #122911;
        }
        .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 6px; }
        .brand-logo { max-height: 40px; max-width: 170px; object-fit: contain; }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #122911;
            color: #F5A623;
            font-weight: 800;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .company-name { font-size: 20px; font-weight: 800; color: #122911; }
        .company-meta { font-size: 12px; color: #5C635A; line-height: 1.55; }
        .inv-meta { text-align: right; }
        .inv-title { font-size: 23px; font-weight: 800; letter-spacing: 0.06em; color: #122911; }
        .inv-ref { font-size: 13.5px; font-weight: 700; color: #8B5E2B; margin-top: 2px; }
        .stamp {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .stamp-paid { background: #EAF4EA; color: #16401B; border: 1px solid #A7D7A9; }
        .stamp-unpaid { background: #FEF4DB; color: #8A5A14; border: 1px solid #F5D08A; }

        .parties {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 16px;
            margin: 18px 0;
        }
        .party-box {
            background: #FAF9F5;
            border: 1px solid #ECE8DF;
            border-radius: 12px;
            padding: 13px 15px;
            font-size: 12.5px;
        }
        .party-label {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #8B5E2B;
            margin-bottom: 5px;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 12.5px; }
        th {
            background: #122911;
            color: #FFFFFF;
            text-align: left;
            padding: 9px 11px;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        th:first-child { border-radius: 8px 0 0 8px; }
        th:last-child { border-radius: 0 8px 8px 0; text-align: right; }
        td { padding: 10px 11px; border-bottom: 1px solid #EFECE3; }
        td.num, th.num { text-align: right; }

        .totals-wrap { margin-top: 16px; display: flex; justify-content: flex-end; }
        .totals { width: 100%; max-width: 290px; font-size: 13px; }
        .totals-row { display: flex; justify-content: space-between; padding: 4px 0; color: #4E544C; }
        .totals-grand {
            margin-top: 6px;
            padding-top: 8px;
            border-top: 2px solid #122911;
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            font-weight: 800;
            color: #122911;
        }
        @media print {
            body { background: #FFF; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: none; box-shadow: none; padding: 10px; margin: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
@if (!$isDownload)
    <div class="toolbar">
        <div>
            <strong>Bulk Invoices Pack ({{ $orders->count() }} Orders)</strong>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('admin.orders') }}" class="btn btn-ghost">← Back to Orders</a>
            <a href="{{ request()->fullUrlWithQuery(['download' => 1, 'print' => null]) }}" class="btn btn-white">⬇ Download All ({{ $orders->count() }})</a>
            <button type="button" onclick="window.print()" class="btn btn-gold">🖨 Print / Save All PDF</button>
        </div>
    </div>
@endif

@foreach ($orders as $order)
    <div class="sheet">
        <div class="header">
            <div>
                <div class="brand-row">
                    @if (!empty($navbar['logo_url']))
                        <img src="{{ $navbar['logo_url'] }}" alt="{{ $navbar['brand_name'] ?? 'Dry Munch' }}" class="brand-logo">
                    @else
                        <div class="brand-mark">DM</div>
                    @endif
                    <div>
                        <div class="company-name">{{ $footer['office_name'] ?? ($navbar['brand_name'] ?? 'Dry Munch Ltd.') }}</div>
                        <div style="font-size:10.5px;font-weight:700;color:#8B5E2B;letter-spacing:0.08em;">{{ $navbar['brand_subtitle'] ?? 'PURE BENGAL HARVEST' }}</div>
                    </div>
                </div>
                <div class="company-meta">
                    {{ $footer['address_line_1'] ?? 'House 42, Road 11, Gulshan-2' }}, {{ $footer['address_line_2'] ?? 'Dhaka-1212, Bangladesh' }}<br>
                    Hotline: {{ $footer['phone'] ?? '+880 1711-234567' }} • Email: {{ $footer['email'] ?? 'concierge@drymunch.com' }}
                </div>
            </div>

            <div class="inv-meta">
                <div class="inv-title">INVOICE</div>
                <div class="inv-ref">#INV-{{ $order->order_ref }}</div>
                <div style="font-size:11.5px;color:#5C635A;margin-top:3px;">
                    Date: {{ $order->created_at?->format('d M Y, h:i A') }}
                </div>
                <span class="stamp {{ $order->payment_status === 'paid' ? 'stamp-paid' : 'stamp-unpaid' }}">
                    {{ $order->payment_status === 'paid' ? 'PAID' : strtoupper($order->payment_method) . ' • ' . strtoupper($order->payment_status) }}
                </span>
            </div>
        </div>

        <div class="parties">
            <div class="party-box">
                <div class="party-label">Billed &amp; Shipped To</div>
                <strong>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</strong><br>
                Phone: <strong>{{ $order->customer_phone }}</strong><br>
                {{ $order->shipping_street }}<br>
                {{ $order->shipping_thana }}, {{ $order->shipping_district }} — {{ $order->shipping_post_code }}
            </div>

            <div class="party-box">
                <div class="party-label">Dispatch Details</div>
                <div>Order Ref: <strong>{{ $order->order_ref }}</strong></div>
                <div>Status: <strong>{{ ucfirst($order->order_status) }}</strong></div>
                <div>Courier: <strong>{{ $order->courier_provider ? strtoupper($order->courier_provider) : 'Pending' }}</strong></div>
                @if ($order->tracking_code)
                    <div>Tracking: <code>{{ $order->tracking_code }}</code></div>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Pack</th>
                    <th class="num">Unit</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <img src="{{ $item->resolvedImageUrl() }}" alt="{{ $item->title_snapshot }}" style="width:32px;height:32px;border-radius:7px;object-fit:cover;border:1px solid #E5E0D5;">
                                <strong>{{ $item->title_snapshot }}</strong>
                            </div>
                        </td>
                        <td>{{ $item->weight_snapshot }}</td>
                        <td class="num">৳{{ number_format($item->unit_price_bdt) }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num"><strong>৳{{ number_format($item->line_total_bdt) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-wrap">
            <div class="totals">
                <div class="totals-row"><span>Subtotal</span><strong>৳{{ number_format($order->subtotal_bdt) }}</strong></div>
                @if ($order->discount_bdt > 0)
                    <div class="totals-row" style="color:#16401B;"><span>Discount</span><strong>-৳{{ number_format($order->discount_bdt) }}</strong></div>
                @endif
                <div class="totals-row"><span>Shipping</span><strong>৳{{ number_format($order->shipping_fee_bdt) }}</strong></div>
                @if (($order->tax_bdt ?? 0) > 0)
                    <div class="totals-row"><span>VAT & Tax</span><strong>৳{{ number_format($order->tax_bdt) }}</strong></div>
                @endif
                <div class="totals-grand"><span>Total Payable</span><span>৳{{ number_format($order->total_payable_bdt) }} BDT</span></div>
            </div>
        </div>
    </div>
@endforeach

@if ($autoPrint)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
