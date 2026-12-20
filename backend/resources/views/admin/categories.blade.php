@extends('admin.layout')

@section('title', 'Categories & Sub-Categories — Dry Munch Admin')
@section('heading', 'Categories & Sub-Categories')
@section('subheading', 'Organize your storefront taxonomy cleanly with visual thumbnails and easy modal editing')

@section('actions')
    <button type="button" class="btn btn-primary" data-modal-open="create-category-modal">+ Add Category / Sub-Category</button>
@endsection

@section('content')
<div class="card" data-bulk-scope="categories">
    <div class="card-header">
        <h2>All Categories &amp; Sub-Categories ({{ $categories->count() }})</h2>
        <span class="help-text" style="margin:0;">Select categories for bulk publish, hide, or delete.</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:36px;"><input type="checkbox" class="dm-chk" data-bulk-all="categories" aria-label="Select all categories"></th>
                    <th>Category</th>
                    <th>Level / Parent</th>
                    <th>Products</th>
                    <th>Header Menu</th>
                    <th>Sort</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $cat)
                    @php
                        $catPreviewUrl = rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/')
                            . ($cat->parent_id ? '/category?sub=' . $cat->slug : '/category?cat=' . $cat->slug);
                        $inHeaderMenu = in_array($cat->id, $menuCategoryIds ?? [], true);
                    @endphp
                    <tr>
                        <td><input type="checkbox" class="dm-chk" data-bulk-item="categories" value="{{ $cat->id }}" aria-label="Select {{ $cat->name }}"></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:11px;">
                                <div style="width:42px;height:42px;border-radius:10px;border:1px solid #E5E0D5;background:#FAF9F5;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:800;color:#8B5E2B;">
                                    @if ($cat->image_url)
                                        <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        {{ strtoupper(substr($cat->name, 0, 1)) }}
                                    @endif
                                </div>
                                <div>
                                    <strong>{{ $cat->parent_id ? '↳ ' : '' }}{{ $cat->name }}</strong>
                                    <div style="font-size:11.5px;color:#646B61;">/{{ $cat->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($cat->parent)
                                <span class="badge badge-amber">Sub of {{ $cat->parent->name }}</span>
                            @else
                                <span class="badge badge-green">Top-Level</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-gray">{{ $cat->parent_id ? $cat->subcategory_products_count : $cat->products_count }} items</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.categories.toggle_menu', $cat->id) }}">
                                @csrf
                                @if ($inHeaderMenu)
                                    <button type="submit" class="btn btn-sm" style="background:#EEF5EE;border:1px solid #86C78A;color:#1D4722;" title="Click to remove from header menu">✓ In Menu</button>
                                @else
                                    <button type="submit" class="btn btn-outline btn-sm" title="Click to add to header menu">+ Header Menu</button>
                                @endif
                            </form>
                        </td>
                        <td>{{ $cat->sort_order }}</td>
                        <td>
                            <span class="badge {{ $cat->is_active ? 'badge-green' : 'badge-gray' }}">{{ $cat->is_active ? 'Active' : 'Hidden' }}</span>
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" data-preview-url="{{ $catPreviewUrl }}" data-preview-title="Category Preview — {{ $cat->name }}">👁 Preview</button>
                                <button type="button" class="btn btn-outline btn-sm" data-modal-open="edit-cat-{{ $cat->id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.categories.destroy', $cat->id) }}" data-confirm="Delete category {{ $cat->name }}?">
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

<div class="dm-bulk-bar" data-bulk-bar="categories">
    <div style="font-size:13px;font-weight:800;">
        <span data-bulk-count="categories">0</span> category/categories selected
    </div>
    <div class="inline-form">
        <form method="POST" action="{{ route('admin.categories.bulk') }}">
            @csrf
            <div data-bulk-inputs="categories"></div>
            <input type="hidden" name="bulk_action" value="activate">
            <button type="submit" class="btn btn-outline btn-sm">✓ Activate</button>
        </form>
        <form method="POST" action="{{ route('admin.categories.bulk') }}">
            @csrf
            <div data-bulk-inputs="categories"></div>
            <input type="hidden" name="bulk_action" value="deactivate">
            <button type="submit" class="btn btn-outline btn-sm">Hide</button>
        </form>
        <form method="POST" action="{{ route('admin.categories.bulk') }}" data-confirm="Delete all selected categories?">
            @csrf
            <div data-bulk-inputs="categories"></div>
            <input type="hidden" name="bulk_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm">🗑 Delete Selected</button>
        </form>
    </div>
</div>

{{-- Create Category Modal --}}
<div id="create-category-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Create Category or Sub-Category</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row">
                <div>
                    <label class="field">Name *</label>
                    <input type="text" name="name" placeholder="e.g. Organic Honey Fruits" required>
                </div>
                <div>
                    <label class="field">Parent Category</label>
                    <select name="parent_id">
                        <option value="">— Top-Level Category —</option>
                        @foreach ($rootCategories as $root)
                            <option value="{{ $root->id }}">{{ $root->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label class="field">Slug (optional)</label>
                    <input type="text" name="slug" placeholder="Auto-generated if blank">
                </div>
                <div>
                    <label class="field">Sort Order</label>
                    <input type="number" name="sort_order" value="0" min="0">
                </div>
            </div>
            <div class="dm-dropzone" style="margin-bottom:14px;">
                <div class="dm-dropzone-preview"><span>Img</span></div>
                <div class="dm-dropzone-meta">
                    <strong>Category Image (optional)</strong>
                    <span data-file-label>Click or drop JPG/PNG/WebP</span>
                </div>
                <input type="file" name="image_file" accept="image/*">
            </div>
            <div style="margin-bottom:12px;">
                <label class="field">Description (optional)</label>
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
            <div class="form-row" style="align-items:center;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:10px;padding:10px 12px;margin-bottom:14px;">
                <div>
                    <label class="dm-toggle">
                        <input type="hidden" name="add_to_menu" value="0">
                        <input type="checkbox" name="add_to_menu" value="1">
                        <span class="dm-toggle-track"></span>
                        <span>Assign to Header Menu Bar</span>
                    </label>
                </div>
                <div>
                    <label class="field">Header Menu Label (optional)</label>
                    <input type="text" name="menu_label" placeholder="Defaults to category name">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Category</button>
        </form>
    </div>
</div>

{{-- Edit Category Modals --}}
@foreach ($categories as $cat)
    <div id="edit-cat-{{ $cat->id }}" class="dm-modal-backdrop">
        <div class="dm-modal">
            <div class="dm-modal-head">
                <h3>Edit Category — {{ $cat->name }}</h3>
                <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.categories.update', $cat->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <div>
                        <label class="field">Category Name *</label>
                        <input type="text" name="name" value="{{ $cat->name }}" required>
                    </div>
                    <div>
                        <label class="field">Parent Category</label>
                        <select name="parent_id">
                            <option value="">— Top-Level Category —</option>
                            @foreach ($rootCategories as $root)
                                @if ($root->id !== $cat->id)
                                    <option value="{{ $root->id }}" @selected($cat->parent_id === $root->id)>{{ $root->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Sort Order</label>
                        <input type="number" name="sort_order" value="{{ $cat->sort_order }}" min="0">
                    </div>
                    <div>
                        <label class="field">Status</label>
                        <select name="is_active">
                            <option value="1" @selected($cat->is_active)>Active (Visible)</option>
                            <option value="0" @selected(!$cat->is_active)>Hidden</option>
                        </select>
                    </div>
                </div>
                <div class="dm-dropzone" style="margin-bottom:14px;">
                    <div class="dm-dropzone-preview">
                        @if ($cat->image_url)
                            <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}">
                        @else
                            <span>Img</span>
                        @endif
                    </div>
                    <div class="dm-dropzone-meta">
                        <strong>Update Category Image</strong>
                        <span data-file-label>Click or drop new image to replace</span>
                    </div>
                    <input type="file" name="image_file" accept="image/*">
                </div>
                <div style="margin-bottom:12px;">
                    <label class="field">Description</label>
                    <textarea name="description" rows="2">{{ $cat->description }}</textarea>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">SEO Title</label>
                        <input type="text" name="seo_title" value="{{ $cat->seo_title }}">
                    </div>
                    <div>
                        <label class="field">SEO Description</label>
                        <input type="text" name="seo_description" value="{{ $cat->seo_description }}">
                    </div>
                </div>
                <div class="form-row" style="align-items:center;background:#FAF9F5;border:1px solid #E5E0D5;border-radius:10px;padding:10px 12px;margin-bottom:14px;">
                    <div>
                        <label class="dm-toggle">
                            <input type="hidden" name="add_to_menu" value="0">
                            <input type="checkbox" name="add_to_menu" value="1" @checked(in_array($cat->id, $menuCategoryIds ?? [], true))>
                            <span class="dm-toggle-track"></span>
                            <span>Show in Header Menu Bar</span>
                        </label>
                    </div>
                    <div>
                        <label class="field">Header Menu Label (optional)</label>
                        <input type="text" name="menu_label" value="{{ $menuLabelsByCategoryId[$cat->id] ?? '' }}" placeholder="Defaults to category name">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Update Category</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
