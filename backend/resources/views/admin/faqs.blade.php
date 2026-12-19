@extends('admin.layout')

@section('title', 'FAQs Manager — Dry Munch Admin')
@section('heading', 'FAQs Manager')
@section('subheading', 'Add, edit, reorder, or hide frequently asked questions displayed on the Shop page')

@section('actions')
    <button type="button" class="btn btn-amber" data-preview-url="{{ rtrim(config('drymunch.frontend_url', 'http://localhost:3000'), '/') }}/category" data-preview-title="Shop Page FAQs Preview">👁 Preview Shop Page</button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2>FAQ Section Heading &amp; Visibility</h2>
    </div>
    <form method="POST" action="{{ route('admin.faqs.store') }}">
        @csrf
        <input type="hidden" name="_action" value="save_header">
        <div style="margin-bottom:14px;">
            <label class="dm-toggle">
                <input type="hidden" name="faq_enabled" value="0">
                <input type="checkbox" name="faq_enabled" value="1" @checked(($shopFaq['enabled'] ?? true))>
                <span class="dm-toggle-track"></span>
                <span>Show FAQ Section on Shop Page</span>
            </label>
        </div>
        <div class="form-row">
            <div>
                <label class="field">Eyebrow</label>
                <input type="text" name="faq_eyebrow" value="{{ $shopFaq['eyebrow'] ?? 'TRUST & TRANSPARENCY' }}">
            </div>
            <div>
                <label class="field">Heading Line 1</label>
                <input type="text" name="faq_heading_1" value="{{ $shopFaq['heading_1'] ?? 'Frequently Asked Questions for Bangladeshi' }}">
            </div>
            <div>
                <label class="field">Heading Line 2</label>
                <input type="text" name="faq_heading_2" value="{{ $shopFaq['heading_2'] ?? 'Households' }}">
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <label class="field">Subtitle</label>
            <textarea name="faq_subtitle" rows="2">{{ $shopFaq['subtitle'] ?? '' }}</textarea>
        </div>
        <button type="submit" class="btn btn-outline">Save FAQ Heading</button>
    </form>
</div>

<div class="card">
    <h2>+ Add New FAQ</h2>
    <form method="POST" action="{{ route('admin.faqs.store') }}">
        @csrf
        <div class="form-row">
            <div style="grid-column: span 2;">
                <label class="field">Question *</label>
                <input type="text" name="question" placeholder="e.g. How long do freeze-dried fruits stay crunchy?" required>
            </div>
            <div>
                <label class="field">Sort Order</label>
                <input type="number" name="sort_order" value="{{ ($faqs->max('sort_order') ?? 0) + 1 }}" min="0">
            </div>
        </div>
        <div style="margin-bottom:12px;">
            <label class="field">Answer *</label>
            <textarea name="answer" rows="3" placeholder="Write a clear, helpful answer..." required></textarea>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <label class="dm-toggle">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" checked>
                <span class="dm-toggle-track"></span>
                <span>Visible on Storefront</span>
            </label>
            <button type="submit" class="btn btn-primary">+ Add FAQ</button>
        </div>
    </form>
</div>

<div class="card" data-bulk-scope="faqs">
    <div class="card-header">
        <h2>All FAQs ({{ $faqs->count() }})</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="faqs" aria-label="Select all FAQs"></th>
                    <th style="width:70px;">Order</th>
                    <th>Question &amp; Answer</th>
                    <th style="width:120px;">Status</th>
                    <th style="width:180px;text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($faqs as $faq)
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="faqs" value="{{ $faq->id }}"></td>
                        <td><strong>#{{ $faq->sort_order }}</strong></td>
                        <td>
                            <form id="faq-edit-{{ $faq->id }}" method="POST" action="{{ route('admin.faqs.update', $faq->id) }}">
                                @csrf
                                @method('PATCH')
                                <div class="form-row" style="margin-bottom:8px;">
                                    <div>
                                        <input type="text" name="question" value="{{ $faq->question }}" required>
                                    </div>
                                    <div style="max-width:110px;">
                                        <input type="number" name="sort_order" value="{{ $faq->sort_order }}" min="0">
                                    </div>
                                </div>
                                <textarea name="answer" rows="2" required>{{ $faq->answer }}</textarea>
                                <label class="dm-toggle" style="margin-top:8px;">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($faq->is_active)>
                                    <span class="dm-toggle-track"></span>
                                    <span>Active</span>
                                </label>
                            </form>
                        </td>
                        <td>
                            <span class="badge {{ $faq->is_active ? 'badge-green' : 'badge-amber' }}">
                                {{ $faq->is_active ? 'Visible' : 'Hidden' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="submit" form="faq-edit-{{ $faq->id }}" class="btn btn-primary btn-sm">Save</button>
                                <form method="POST" action="{{ route('admin.faqs.destroy', $faq->id) }}" data-confirm="Delete this FAQ?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;padding:24px;color:#646B61;">No FAQs found yet. Add one above.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="dm-bulk-bar" data-bulk-bar="faqs">
    <div style="font-size:13px;font-weight:800;"><span data-bulk-count="faqs">0</span> FAQ(s) selected</div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.faqs.bulk') }}">
            @csrf
            <div data-bulk-inputs="faqs"></div>
            <input type="hidden" name="bulk_action" value="activate">
            <button type="submit" class="btn btn-outline btn-sm">✓ Activate</button>
        </form>
        <form method="POST" action="{{ route('admin.faqs.bulk') }}">
            @csrf
            <div data-bulk-inputs="faqs"></div>
            <input type="hidden" name="bulk_action" value="deactivate">
            <button type="submit" class="btn btn-outline btn-sm">Hide</button>
        </form>
        <form method="POST" action="{{ route('admin.faqs.bulk') }}" data-confirm="Delete selected FAQs?">
            @csrf
            <div data-bulk-inputs="faqs"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
        </form>
    </div>
</div>
@endsection
