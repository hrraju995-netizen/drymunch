@extends('admin.layout')

@section('title', 'Sales Reports & Export — Dry Munch Admin')
@section('heading', 'Sales Analytics & CSV Export')
@section('subheading', 'Filter date ranges, review product performance, and download WooCommerce-style CSV order ledgers')

@section('content')
<div class="card">
    <form method="GET" action="{{ route('admin.reports') }}" class="inline-form">
        <div>
            <label class="field">From Date</label>
            <input type="date" name="from" value="{{ $from }}">
        </div>
        <div>
            <label class="field">To Date</label>
            <input type="date" name="to" value="{{ $to }}">
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:18px;">Apply Range</button>
        <a href="{{ route('admin.reports.export', ['from' => $from, 'to' => $to]) }}" class="btn btn-amber" style="margin-top:18px;">⬇ Export Orders CSV</a>
    </form>
</div>

<div class="grid grid-kpi">
    <div class="card">
        <div class="kpi-label">Gross Revenue (Non-Cancelled)</div>
        <div class="kpi-val">৳{{ number_format($summary['gross_revenue']) }}</div>
        <small style="color:#6A6F68;">Paid: ৳{{ number_format($summary['paid_revenue']) }}</small>
    </div>
    <div class="card">
        <div class="kpi-label">Total Orders</div>
        <div class="kpi-val">{{ $summary['orders_count'] }}</div>
        <small style="color:#6A6F68;">Delivered: {{ $summary['delivered_count'] }} • Cancelled: {{ $summary['cancelled_count'] }}</small>
    </div>
    <div class="card">
        <div class="kpi-label">Average Order Value (AOV)</div>
        <div class="kpi-val">৳{{ number_format($summary['avg_order_value']) }}</div>
        <small style="color:#6A6F68;">{{ $from }} → {{ $to }}</small>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Top Selling Products</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Units Sold</th>
                        <th>Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topProducts as $item)
                        <tr>
                            <td><strong>{{ $item->title_snapshot }}</strong></td>
                            <td>{{ $item->units_sold }}</td>
                            <td><strong>৳{{ number_format((int) $item->revenue_bdt) }}</strong></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="color:#6A6F68;">No product sales in selected range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Order Status Breakdown</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Count</th>
                        <th>Total Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($statusBreakdown as $row)
                        <tr>
                            <td><span class="badge badge-amber">{{ ucfirst($row->order_status) }}</span></td>
                            <td>{{ $row->cnt }}</td>
                            <td>৳{{ number_format((int) $row->total_bdt) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" style="color:#6A6F68;">No orders in selected range.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
