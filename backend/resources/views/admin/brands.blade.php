@extends('admin.layout')

@section('title', 'Brands & Origins — Dry Munch Admin')
@section('heading', 'Brands & Single-Origin Lines')
@section('subheading', 'Manage partner farm brands, logos, and SEO descriptions cleanly')

@section('actions')
    <button type="button" class="btn btn-primary" data-modal-open="create-brand-modal">+ Add New Brand</button>
@endsection

@section('content')
<div class="card" data-bulk-scope="brands">
    <div class="card-header">
        <h2>All Brands ({{ $brands->count() }})</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="brands" aria-label="Select all brands"></th>
                    <th>Brand</th>
                    <th>Origin Region</th>
                    <th>Products</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($brands as $brand)
                    @php
                        $brandPreviewUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/category?brand=' . $brand->slug;
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="brands" value="{{ $brand->id }}" aria-label="Select {{ $brand->name }}"></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:11px;">
                                <div style="width:42px;height:42px;border-radius:10px;border:1px solid #E5E0D5;background:#FAF9F5;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:800;color:#122911;">
                                    @if ($brand->logo_url)
                                        <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}" style="width:100%;height:100%;object-fit:contain;padding:4px;">
                                    @else
                                        {{ strtoupper(substr($brand->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div>
                                    <strong>{{ $brand->name }}</strong>
                                    <div style="font-size:11.5px;color:#646B61;">/{{ $brand->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $brand->origin_region ?: '—' }}</td>
                        <td><span class="badge badge-amber">{{ $brand->products_count }} products</span></td>
                        <td><span class="badge {{ $brand->is_active ? 'badge-green' : 'badge-gray' }}">{{ $brand->is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ $brandPreviewUrl }}" data-preview-title="Brand Preview — {{ $brand->name }}">👁 Preview</button>
                                <button type="button" class="btn btn-outline btn-sm" data-modal-open="edit-brand-{{ $brand->id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand->id) }}" data-confirm="Delete brand {{ $brand->name }}?">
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

<div class="dm-bulk-bar" data-bulk-bar="brands">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="brands">0</span> brand(s) selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.brands.bulk') }}">
            @csrf
            <div data-bulk-inputs="brands"></div>
            <input type="hidden" name="bulk_action" value="activate">
            <button type="submit" class="btn btn-outline btn-sm">✓ Activate</button>
        </form>
        <form method="POST" action="{{ route('admin.brands.bulk') }}">
            @csrf
            <div data-bulk-inputs="brands"></div>
            <input type="hidden" name="bulk_action" value="deactivate">
            <button type="submit" class="btn btn-outline btn-sm">Hide</button>
        </form>
        <form method="POST" action="{{ route('admin.brands.bulk') }}" data-confirm="Delete all selected brands?">
            @csrf
            <div data-bulk-inputs="brands"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>

{{-- Create Brand Modal --}}
<div id="create-brand-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Create New Brand</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.brands.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row">
                <div>
                    <label class="field">Brand Name *</label>
                    <input type="text" name="name" placeholder="e.g. Dry Munch Organic Reserve" required>
                </div>
                <div>
                    <label class="field">Origin Region</label>
                    <input type="text" name="origin_region" placeholder="e.g. Rajshahi &amp; Bogura">
                </div>
            </div>
            <div class="dm-dropzone" style="margin-bottom:14px;">
                <div class="dm-dropzone-preview"><span>Logo</span></div>
                <div class="dm-dropzone-meta">
                    <strong>Brand Logo (optional)</strong>
                    <span data-file-label>Drop PNG/JPG/WebP logo here</span>
                </div>
                <input type="file" name="logo_file" accept="image/*">
            </div>
            <div style="margin-bottom:12px;">
                <label class="field">Brand Description</label>
                <textarea name="description" rows="2"></textarea>
            </div>
            <div class="form-row">
                <div>
                    <label class="field">SEO Title</label>
                    <input type="text" name="seo_title">
                </div>
                <div>
                    <label class="field">SEO Description</label>
                    <input type="text" name="seo_description">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Brand</button>
        </form>
    </div>
</div>

{{-- Edit Brand Modals --}}
@foreach ($brands as $brand)
    <div id="edit-brand-{{ $brand->id }}" class="dm-modal-backdrop">
        <div class="dm-modal">
            <div class="dm-modal-head">
                <h3>Edit Brand — {{ $brand->name }}</h3>
                <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.brands.update', $brand->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <div>
                        <label class="field">Brand Name *</label>
                        <input type="text" name="name" value="{{ $brand->name }}" required>
                    </div>
                    <div>
                        <label class="field">Origin Region</label>
                        <input type="text" name="origin_region" value="{{ $brand->origin_region }}">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Status</label>
                        <select name="is_active">
                            <option value="1" @selected($brand->is_active)>Active</option>
                            <option value="0" @selected(!$brand->is_active)>Hidden</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">SEO Title</label>
                        <input type="text" name="seo_title" value="{{ $brand->seo_title }}">
                    </div>
                </div>
                <div class="dm-dropzone" style="margin-bottom:14px;">
                    <div class="dm-dropzone-preview">
                        @if ($brand->logo_url)
                            <img src="{{ $brand->logo_url }}" alt="{{ $brand->name }}">
                        @else
                            <span>Logo</span>
                        @endif
                    </div>
                    <div class="dm-dropzone-meta">
                        <strong>Update Brand Logo</strong>
                        <span data-file-label>Click or drop new logo</span>
                    </div>
                    <input type="file" name="logo_file" accept="image/*">
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Brand Description</label>
                    <textarea name="description" rows="2">{{ $brand->description }}</textarea>
                </div>
                <div style="margin-bottom:14px;">
                    <label class="field">SEO Description</label>
                    <input type="text" name="seo_description" value="{{ $brand->seo_description }}">
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Brand</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
