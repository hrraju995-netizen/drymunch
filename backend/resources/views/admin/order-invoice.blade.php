<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order->order_ref }} — {{ $navbar['brand_name'] ?? 'Dry Munch' }}</title>
    @if (!empty($navbar['favicon_url']))
        <link rel="icon" href="{{ $navbar['favicon_url'] }}">
    @endif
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
            margin: 0 auto 16px;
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
            margin: 0 auto;
            background: #FFFFFF;
            border: 1px solid #E5E0D5;
            border-radius: 18px;
            padding: 38px 42px;
            box-shadow: 0 12px 34px rgba(18, 41, 17, 0.08);
        }
        .header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 20px;
            padding-bottom: 24px;
            border-bottom: 2px solid #122911;
        }
        .brand-row { display: flex; align-items: center; gap: 12px; margin-bottom: 8px; }
        .brand-logo { max-height: 44px; max-width: 180px; object-fit: contain; }
        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #122911;
            color: #F5A623;
            font-weight: 800;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .company-name { font-size: 22px; font-weight: 800; color: #122911; }
        .company-meta { font-size: 12px; color: #5C635A; line-height: 1.6; }
        .inv-meta { text-align: right; }
        .inv-title { font-size: 26px; font-weight: 800; letter-spacing: 0.06em; color: #122911; }
        .inv-ref { font-size: 14px; font-weight: 700; color: #8B5E2B; margin-top: 2px; }
        .stamp {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }
        .stamp-paid { background: #EAF4EA; color: #16401B; border: 1px solid #A7D7A9; }
        .stamp-unpaid { background: #FEF4DB; color: #8A5A14; border: 1px solid #F5D08A; }

        .parties {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin: 24px 0;
        }
        .party-box {
            background: #FAF9F5;
            border: 1px solid #ECE8DF;
            border-radius: 12px;
            padding: 15px 17px;
            font-size: 12.8px;
        }
        .party-label {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #8B5E2B;
            margin-bottom: 6px;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 13px; }
        th {
            background: #122911;
            color: #FFFFFF;
            text-align: left;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        th:first-child { border-radius: 8px 0 0 8px; }
        th:last-child { border-radius: 0 8px 8px 0; text-align: right; }
        td { padding: 12px; border-bottom: 1px solid #EFECE3; }
        td.num, th.num { text-align: right; }

        .totals-wrap {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }
        .totals { width: 100%; max-width: 310px; font-size: 13.5px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; color: #4E544C; }
        .totals-grand {
            margin-top: 8px;
            padding-top: 10px;
            border-top: 2px solid #122911;
            display: flex;
            justify-content: space-between;
            font-size: 17px;
            font-weight: 800;
            color: #122911;
        }
        .footer-note {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px solid #ECE8DF;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            font-size: 11.5px;
            color: #646B61;
        }
        @media print {
            body { background: #FFF; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: none; box-shadow: none; padding: 10px; max-width: 100%; }
        }
    </style>
</head>
<body>
@if (!$isDownload)
    <div class="toolbar">
        <div>
            <strong>Invoice #INV-{{ $order->order_ref }}</strong>
            <span style="font-size:12px;opacity:0.8;margin-left:8px;">{{ $order->customer_first_name }} {{ $order->customer_last_name }}</span>
        </div>
        <div class="toolbar-actions">
            @if ($isAdminContext)
                <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-ghost">← Back to Order</a>
                <a href="{{ route('admin.orders.invoice', ['id' => $order->id, 'download' => 1]) }}" class="btn btn-white">⬇ Download Invoice</a>
            @else
                <a href="{{ request()->fullUrlWithQuery(['download' => 1, 'print' => null]) }}" class="btn btn-white">⬇ Download Invoice</a>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-gold">🖨 Print / Save PDF</button>
        </div>
    </div>
@endif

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
                    <div style="font-size:11px;font-weight:700;color:#8B5E2B;letter-spacing:0.08em;">{{ $navbar['brand_subtitle'] ?? 'PURE BENGAL HARVEST' }}</div>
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
            <div style="font-size:12px;color:#5C635A;margin-top:4px;">
                Date: {{ $order->created_at?->format('d M Y, h:i A') }}<br>
                Order Status: <strong>{{ ucfirst($order->order_status) }}</strong>
            </div>
            <span class="stamp {{ $order->payment_status === 'paid' ? 'stamp-paid' : 'stamp-unpaid' }}">
                {{ $order->payment_status === 'paid' ? 'PAID' : strtoupper($order->payment_method) . ' • ' . strtoupper($order->payment_status) }}
            </span>
        </div>
    </div>

    <div class="parties">
        <div class="party-box">
            <div class="party-label">Billed &amp; Shipped To</div>
            <strong style="font-size:14.5px;color:#122911;">{{ $order->customer_first_name }} {{ $order->customer_last_name }}</strong><br>
            Phone: <strong>{{ $order->customer_phone }}</strong><br>
            @if ($order->customer_email)
                Email: {{ $order->customer_email }}<br>
            @endif
            <div style="margin-top:6px;color:#4E544C;">
                {{ $order->shipping_street }}<br>
                {{ $order->shipping_thana }}{{ $order->shipping_post_office ? ', ' . $order->shipping_post_office : '' }}<br>
                {{ $order->shipping_district }} — {{ $order->shipping_post_code }}
            </div>
        </div>

        <div class="party-box">
            <div class="party-label">Dispatch &amp; Payment Info</div>
            <div>Order Reference: <strong>{{ $order->order_ref }}</strong></div>
            <div>Delivery Zone: <strong>{{ $order->delivery_zone === 'dhaka' ? 'Dhaka Metro' : 'Outside Dhaka (Nationwide)' }}</strong></div>
            <div>Payment Method: <strong>{{ strtoupper($order->payment_method) }}</strong></div>
            <div>Courier: <strong>{{ $order->courier_provider ? strtoupper($order->courier_provider) : 'Pending Assignment' }}</strong></div>
            @if ($order->tracking_code)
                <div>Tracking Code: <code>{{ $order->tracking_code }}</code></div>
            @endif
            @if ($order->rider_note)
                <div style="margin-top:6px;color:#8B5E2B;">Note: {{ $order->rider_note }}</div>
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product Item</th>
                <th>Pack Size</th>
                <th class="num">Unit Price</th>
                <th class="num">Qty</th>
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <img src="{{ $item->resolvedImageUrl() }}" alt="{{ $item->title_snapshot }}" style="width:38px;height:38px;border-radius:8px;object-fit:cover;border:1px solid #E5E0D5;flex-shrink:0;">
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
            <div class="totals-row">
                <span>Subtotal</span>
                <strong>৳{{ number_format($order->subtotal_bdt) }}</strong>
            </div>
            @if ($order->discount_bdt > 0)
                <div class="totals-row" style="color:#16401B;">
                    <span>Discount {{ $order->voucher_code ? "({$order->voucher_code})" : '' }}</span>
                    <strong>-৳{{ number_format($order->discount_bdt) }}</strong>
                </div>
            @endif
            <div class="totals-row">
                <span>Shipping ({{ $order->delivery_zone === 'dhaka' ? 'Dhaka' : 'Outside Dhaka' }})</span>
                <strong>৳{{ number_format($order->shipping_fee_bdt) }}</strong>
            </div>
            @if (($order->tax_bdt ?? 0) > 0)
                <div class="totals-row">
                    <span>VAT & Tax {{ ($order->vat_percent ?? 0) > 0 ? '(' . rtrim(rtrim(number_format((float) $order->vat_percent, 2), '0'), '.') . '%)' : '' }}</span>
                    <strong>৳{{ number_format($order->tax_bdt) }}</strong>
                </div>
            @endif
            <div class="totals-grand">
                <span>Total Payable</span>
                <span>৳{{ number_format($order->total_payable_bdt) }} BDT</span>
            </div>
        </div>
    </div>

    <div class="footer-note">
        <div>Thank you for choosing <strong>{{ $navbar['brand_name'] ?? 'Dry Munch' }}</strong> — 100% Preservative-Free Sub-Zero Freeze-Dried Superfoods.</div>
        <div>Generated {{ now()->format('d M Y') }}</div>
    </div>
</div>

@if ($autoPrint)
    <script>window.addEventListener('load', () => window.print());</script>
@endif
</body>
</html>
