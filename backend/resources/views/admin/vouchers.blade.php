@extends('admin.layout')

@section('title', 'Vouchers — Dry Munch Admin')
@section('heading', 'Discount Vouchers')
@section('subheading', 'Create and manage promo codes (e.g. SHUDDHO10, WELCOME100)')

@section('actions')
    <button type="button" class="btn btn-primary" data-modal-open="create-voucher-modal">+ Add New Voucher</button>
@endsection

@section('content')
<div class="card" data-bulk-scope="vouchers">
    <div class="card-header">
        <h2>Active &amp; Past Vouchers ({{ $vouchers->count() }})</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="vouchers" aria-label="Select all vouchers"></th>
                    <th>Promo Code</th>
                    <th>Discount</th>
                    <th>Min Order</th>
                    <th>Usage</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vouchers as $v)
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="vouchers" value="{{ $v->id }}" aria-label="Select {{ $v->code }}"></td>
                        <td><code style="background:#FEF4DB;color:#8A5A14;padding:4px 9px;border-radius:7px;font-weight:800;">{{ $v->code }}</code></td>
                        <td><strong>{{ $v->discount_type === 'percent' ? "{$v->discount_value}%" : "৳{$v->discount_value}" }}</strong></td>
                        <td>৳{{ number_format($v->min_order_bdt) }}</td>
                        <td>{{ $v->used_count }}{{ $v->usage_limit ? " / {$v->usage_limit}" : ' uses' }}</td>
                        <td><span class="badge {{ $v->is_active ? 'badge-green' : 'badge-gray' }}">{{ $v->is_active ? 'Active' : 'Disabled' }}</span></td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <form method="POST" action="{{ route('admin.vouchers.toggle', $v->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline btn-sm">{{ $v->is_active ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.vouchers.destroy', $v->id) }}" data-confirm="Delete voucher {{ $v->code }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="dm-bulk-bar" data-bulk-bar="vouchers">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="vouchers">0</span> voucher(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.vouchers.bulk') }}">
            @csrf
            <div data-bulk-inputs="vouchers"></div>
            <input type="hidden" name="bulk_action" value="enable">
            <button type="submit" class="btn btn-outline btn-sm">✓ Enable</button>
        </form>
        <form method="POST" action="{{ route('admin.vouchers.bulk') }}">
            @csrf
            <div data-bulk-inputs="vouchers"></div>
            <input type="hidden" name="bulk_action" value="disable">
            <button type="submit" class="btn btn-outline btn-sm">Disable</button>
        </form>
        <form method="POST" action="{{ route('admin.vouchers.bulk') }}" data-confirm="Delete all selected vouchers?">
            @csrf
            <div data-bulk-inputs="vouchers"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>

<div id="create-voucher-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Create New Discount Voucher</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.vouchers.store') }}">
            @csrf
            <div class="form-row">
                <div>
                    <label class="field">Promo Code *</label>
                    <input type="text" name="code" placeholder="EID20" required>
                </div>
                <div>
                    <label class="field">Discount Type *</label>
                    <select name="discount_type">
                        <option value="percent">Percent (%)</option>
                        <option value="fixed">Fixed (BDT)</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label class="field">Discount Value *</label>
                    <input type="number" name="discount_value" placeholder="10" min="1" required>
                </div>
                <div>
                    <label class="field">Min Order (BDT)</label>
                    <input type="number" name="min_order_bdt" value="0" min="0">
                </div>
                <div>
                    <label class="field">Max Discount (BDT)</label>
                    <input type="number" name="max_discount_bdt" placeholder="500" min="1">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Voucher</button>
        </form>
    </div>
</div>
@endsection
