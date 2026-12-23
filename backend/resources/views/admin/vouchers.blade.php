@extends('admin.layout')

@section('title', 'Vouchers — Dry Munch Admin')
@section('heading', 'Discount Vouchers')
@section('subheading', 'Create and manage promo codes with live redemption counters and usage limits (e.g. first 1,000 customers)')

@section('actions')
    <button type="button" class="btn btn-primary" data-modal-open="create-voucher-modal">+ Add New Voucher</button>
@endsection

@section('content')
@php
    $totalVouchers = $vouchers->count();
    $activeAvailable = $vouchers->filter(fn ($v) => $v->is_active && !$v->isExpired() && !$v->isLimitReached())->count();
    $totalRedemptions = (int) $vouchers->sum('used_count');
    $limitReachedCount = $vouchers->filter(fn ($v) => $v->isLimitReached())->count();
@endphp

<div class="grid grid-kpi">
    <div class="card kpi-card">
        <div class="kpi-label">Total Vouchers</div>
        <div class="kpi-val">{{ $totalVouchers }}</div>
        <div class="kpi-hint">Promo codes created</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Active &amp; Available</div>
        <div class="kpi-val" style="color:#1D4722;">{{ $activeAvailable }}</div>
        <div class="kpi-hint">Ready for customers</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Total Redemptions</div>
        <div class="kpi-val" style="color:#8B5E2B;">{{ number_format($totalRedemptions) }}</div>
        <div class="kpi-hint">Orders / people used</div>
    </div>
    <div class="card kpi-card">
        <div class="kpi-label">Limit Reached</div>
        <div class="kpi-val" style="color:{{ $limitReachedCount > 0 ? '#B91C1C' : '#122911' }};">{{ $limitReachedCount }}</div>
        <div class="kpi-hint">Auto-stopped at max limit</div>
    </div>
</div>

<div class="card" data-bulk-scope="vouchers">
    <div class="card-header">
        <h2>Active &amp; Past Vouchers ({{ $totalVouchers }})</h2>
        <span class="help-text" style="margin:0;">Once a voucher hits its max usage limit, checkout automatically blocks further uses.</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="vouchers" aria-label="Select all vouchers"></th>
                    <th>Promo Code</th>
                    <th>Discount</th>
                    <th>Min Order</th>
                    <th style="min-width:190px;">Usage / People Used</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vouchers as $v)
                    @php
                        $isLimitReached = $v->isLimitReached();
                        $isExpired = $v->isExpired();
                        $remaining = $v->remainingUses();
                        $pct = $v->usage_limit ? min(100, (int) round(($v->used_count / max(1, $v->usage_limit)) * 100)) : 0;
                        $barColor = $pct >= 100 ? '#B91C1C' : ($pct >= 80 ? '#D97706' : '#1D4722');
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="vouchers" value="{{ $v->id }}" aria-label="Select {{ $v->code }}"></td>
                        <td>
                            <code style="background:#FEF4DB;color:#8A5A14;padding:4px 9px;border-radius:7px;font-weight:800;">{{ $v->code }}</code>
                            @if ($v->description)
                                <div style="font-size:11.5px;color:#646B61;margin-top:4px;">{{ $v->description }}</div>
                            @endif
                            @if ($v->expires_at)
                                <div style="font-size:11px;color:{{ $isExpired ? '#B91C1C' : '#646B61' }};margin-top:2px;">Expires: {{ $v->expires_at->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $v->discount_type === 'percent' ? "{$v->discount_value}%" : "৳{$v->discount_value}" }}</strong>
                            @if ($v->discount_type === 'percent' && $v->max_discount_bdt)
                                <div style="font-size:11px;color:#646B61;">Max ৳{{ number_format($v->max_discount_bdt) }}</div>
                            @endif
                        </td>
                        <td>৳{{ number_format($v->min_order_bdt) }}</td>
                        <td>
                            @if ($v->usage_limit)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;margin-bottom:4px;">
                                    <strong style="color:#122911;">{{ number_format($v->used_count) }} / {{ number_format($v->usage_limit) }} used</strong>
                                    <span style="font-size:11px;font-weight:700;color:{{ $remaining === 0 ? '#B91C1C' : '#646B61' }};">
                                        {{ $remaining === 0 ? '0 left (Full)' : number_format($remaining) . ' left' }}
                                    </span>
                                </div>
                                <div style="height:6px;width:100%;background:#EFECE3;border-radius:999px;overflow:hidden;">
                                    <div style="height:100%;width:{{ $pct }}%;background:{{ $barColor }};border-radius:999px;transition:width 0.2s ease;"></div>
                                </div>
                            @else
                                <strong style="color:#122911;">{{ number_format($v->used_count) }} used</strong>
                                <div style="font-size:11px;color:#646B61;">Unlimited</div>
                            @endif
                        </td>
                        <td>
                            @if (!$v->is_active)
                                <span class="badge badge-gray">Disabled</span>
                            @elseif ($isExpired)
                                <span class="badge badge-red">Expired</span>
                            @elseif ($isLimitReached)
                                <span class="badge badge-red">Limit Reached</span>
                            @else
                                <span class="badge badge-green">Active</span>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" data-modal-open="edit-voucher-{{ $v->id }}">Edit</button>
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
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:28px;color:#646B61;">No vouchers yet. Click <strong>+ Add New Voucher</strong> to create one.</td>
                    </tr>
                @endforelse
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

{{-- Create Voucher Modal --}}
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
                    <input type="text" name="code" placeholder="FIRST1000" required>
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

            <div style="margin-bottom:14px;padding:12px;border:1px solid #EFE2CE;border-radius:12px;background:#FDF8EE;">
                <label class="field" for="createVoucherLimit" style="color:#8B5E2B;">Max People / Usage Limit</label>
                <input id="createVoucherLimit" type="number" name="usage_limit" min="1" placeholder="e.g. 1000 (leave blank for Unlimited)">
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('createVoucherLimit', 100)">100</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('createVoucherLimit', 500)">500</button>
                    <button type="button" class="btn btn-amber btn-sm" onclick="setVoucherLimit('createVoucherLimit', 1000)">1,000</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('createVoucherLimit', '')">Unlimited</button>
                </div>
                <div class="help-text">Example: Set <strong>1000</strong> so only the first 1,000 orders can use this promo code. After reaching the limit, it automatically stops working.</div>
            </div>

            <div class="form-row">
                <div>
                    <label class="field">Description (optional)</label>
                    <input type="text" name="description" placeholder="First 1,000 customers offer">
                </div>
                <div>
                    <label class="field">Expiry Date (optional)</label>
                    <input type="date" name="expires_at">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Voucher</button>
        </form>
    </div>
</div>

{{-- Edit Voucher Modals --}}
@foreach ($vouchers as $v)
    <div id="edit-voucher-{{ $v->id }}" class="dm-modal-backdrop">
        <div class="dm-modal">
            <div class="dm-modal-head">
                <h3>Edit Voucher: {{ $v->code }}</h3>
                <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.vouchers.update', $v->id) }}">
                @csrf
                @method('PATCH')
                <div style="margin-bottom:12px;padding:10px 12px;border-radius:10px;background:#FAF9F5;border:1px solid #E5E0D5;font-size:12.5px;display:flex;justify-content:space-between;align-items:center;">
                    <span><strong>Live Usage Counter:</strong> {{ number_format($v->used_count) }}{{ $v->usage_limit ? ' / ' . number_format($v->usage_limit) : '' }} orders used</span>
                    @if ($v->isLimitReached())
                        <span class="badge badge-red">Limit Reached</span>
                    @elseif ($v->usage_limit)
                        <span class="badge badge-green">{{ number_format($v->remainingUses()) }} left</span>
                    @else
                        <span class="badge badge-gray">Unlimited</span>
                    @endif
                </div>

                <div class="form-row">
                    <div>
                        <label class="field">Promo Code *</label>
                        <input type="text" name="code" value="{{ $v->code }}" required>
                    </div>
                    <div>
                        <label class="field">Discount Type *</label>
                        <select name="discount_type">
                            <option value="percent" @selected($v->discount_type === 'percent')>Percent (%)</option>
                            <option value="fixed" @selected($v->discount_type === 'fixed')>Fixed (BDT)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Discount Value *</label>
                        <input type="number" name="discount_value" value="{{ $v->discount_value }}" min="1" required>
                    </div>
                    <div>
                        <label class="field">Min Order (BDT)</label>
                        <input type="number" name="min_order_bdt" value="{{ $v->min_order_bdt }}" min="0">
                    </div>
                    <div>
                        <label class="field">Max Discount (BDT)</label>
                        <input type="number" name="max_discount_bdt" value="{{ $v->max_discount_bdt }}" placeholder="Optional" min="1">
                    </div>
                </div>

                <div style="margin-bottom:14px;padding:12px;border:1px solid #EFE2CE;border-radius:12px;background:#FDF8EE;">
                    <label class="field" for="editVoucherLimit-{{ $v->id }}" style="color:#8B5E2B;">Max People / Usage Limit</label>
                    <input id="editVoucherLimit-{{ $v->id }}" type="number" name="usage_limit" value="{{ $v->usage_limit }}" min="1" placeholder="e.g. 1000 (blank = Unlimited)">
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('editVoucherLimit-{{ $v->id }}', 100)">100</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('editVoucherLimit-{{ $v->id }}', 500)">500</button>
                        <button type="button" class="btn btn-amber btn-sm" onclick="setVoucherLimit('editVoucherLimit-{{ $v->id }}', 1000)">1,000</button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="setVoucherLimit('editVoucherLimit-{{ $v->id }}', '')">Unlimited</button>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label class="field">Description (optional)</label>
                        <input type="text" name="description" value="{{ $v->description }}" placeholder="Offer note">
                    </div>
                    <div>
                        <label class="field">Expiry Date (optional)</label>
                        <input type="date" name="expires_at" value="{{ $v->expires_at ? $v->expires_at->format('Y-m-d') : '' }}">
                    </div>
                </div>

                <div style="margin-bottom:14px;">
                    <label class="dm-toggle">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($v->is_active)>
                        <span class="dm-toggle-track"></span>
                        <span>Active (Available for customers)</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Voucher Changes</button>
            </form>
        </div>
    </div>
@endforeach

@push('scripts')
<script>
function setVoucherLimit(inputId, val) {
    const el = document.getElementById(inputId);
    if (!el) return;
    el.value = val === '' ? '' : String(val);
    el.focus();
}
</script>
@endpush
@endsection
