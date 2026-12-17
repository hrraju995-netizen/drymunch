@extends('admin.layout')

@section('title', 'Reviews — Dry Munch Admin')
@section('heading', 'Customer Reviews Moderation')
@section('subheading', 'Approve, reject, or feature verified buyer reviews in bulk or individually')

@section('content')
<div class="card" data-bulk-scope="reviews">
    <div class="card-header">
        <h2>All Product Reviews ({{ $reviews->total() }})</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="reviews" aria-label="Select all reviews"></th>
                    <th>Product</th>
                    <th>Author</th>
                    <th>Rating &amp; Review</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $rev)
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="reviews" value="{{ $rev->id }}" aria-label="Select review"></td>
                        <td>
                            <strong>{{ $rev->product?->title }}</strong>
                            @if ($rev->product)
                                @php $pUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/category/product/' . $rev->product->slug; @endphp
                                <div style="margin-top:4px;">
                                    <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ $pUrl }}" data-preview-title="Preview — {{ $rev->product->title }}">👁 Preview</button>
                                </div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $rev->author_name }}</strong><br>
                            <small style="color:#646B61;">{{ $rev->location }}</small>
                            @if ($rev->is_verified_buyer)
                                <br><span class="badge badge-green">Verified</span>
                            @endif
                        </td>
                        <td style="max-width:340px;">
                            <strong style="color:#8B5E2B;">{{ $rev->rating }} ★ — {{ $rev->headline }}</strong>
                            <p style="font-size:12px;color:#5C635A;margin-top:2px;">{{ $rev->body }}</p>
                        </td>
                        <td>
                            <span class="badge {{ $rev->status === 'approved' ? 'badge-green' : ($rev->status === 'rejected' ? 'badge-red' : 'badge-amber') }}">{{ $rev->status }}</span>
                            @if ($rev->is_featured)
                                <br><span class="badge badge-amber" style="margin-top:4px;">Featured</span>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <form method="POST" action="{{ route('admin.reviews.update', $rev->id) }}" class="inline-form" style="justify-content:flex-end;margin-bottom:6px;">
                                @csrf
                                @method('PATCH')
                                <select name="status" style="width:110px;">
                                    <option value="approved" @selected($rev->status === 'approved')>Approved</option>
                                    <option value="pending" @selected($rev->status === 'pending')>Pending</option>
                                    <option value="rejected" @selected($rev->status === 'rejected')>Rejected</option>
                                </select>
                                <label style="font-size:11px;display:flex;align-items:center;gap:4px;">
                                    <input type="checkbox" name="is_featured" value="1" @checked($rev->is_featured)> Featured
                                </label>
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                            </form>
                            <form method="POST" action="{{ route('admin.reviews.destroy', $rev->id) }}" style="display:inline-block;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#646B61;text-align:center;padding:24px;">No reviews yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $reviews->links() }}</div>
</div>

<div class="dm-bulk-bar" data-bulk-bar="reviews">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="reviews">0</span> review(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.reviews.bulk') }}">
            @csrf
            <div data-bulk-inputs="reviews"></div>
            <input type="hidden" name="bulk_action" value="approve">
            <button type="submit" class="btn btn-outline btn-sm">✓ Approve</button>
        </form>
        <form method="POST" action="{{ route('admin.reviews.bulk') }}">
            @csrf
            <div data-bulk-inputs="reviews"></div>
            <input type="hidden" name="bulk_action" value="feature">
            <button type="submit" class="btn btn-amber btn-sm">★ Feature</button>
        </form>
        <form method="POST" action="{{ route('admin.reviews.bulk') }}">
            @csrf
            <div data-bulk-inputs="reviews"></div>
            <input type="hidden" name="bulk_action" value="reject">
            <button type="submit" class="btn btn-outline btn-sm">Reject</button>
        </form>
        <form method="POST" action="{{ route('admin.reviews.bulk') }}" data-confirm="Delete all selected reviews?">
            @csrf
            <div data-bulk-inputs="reviews"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>
@endsection
