@extends('admin.layout')

@section('title', "Edit {$product->title} — Dry Munch Admin")
@section('heading', "Edit Product: {$product->title}")
@section('subheading', "Update category, sub-category, brand, media upload, variants, and SEO metadata")

@section('content')
<div style="margin-bottom:14px;">
    <a href="{{ route('admin.products') }}" class="btn btn-outline btn-sm">← Back to Products</a>
</div>

<div class="card">
    <h2>Product Details &amp; SEO</h2>
    <form method="POST" action="{{ route('admin.products.full.update', $product->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PATCH')
        <div class="form-row">
            <div>
                <label class="field">Title *</label>
                <input type="text" name="title" value="{{ $product->title }}" required>
            </div>
            <div>
                <label class="field">Origin Tag *</label>
                <input type="text" name="origin_tag" value="{{ $product->origin_tag }}" required>
            </div>
            <div>
                <label class="field">Location Pill</label>
                <input type="text" name="location_pill" value="{{ $product->location_pill }}">
            </div>
            <div>
                <label class="field">Batch Code</label>
                <input type="text" name="batch_code" value="{{ $product->batch_code }}">
            </div>
        </div>

        <div class="form-row">
            <div>
                <label class="field">Category *</label>
                <select name="category_id">
                    <option value="">— Unassigned —</option>
                    @foreach ($rootCategories as $cat)
                        <option value="{{ $cat->id }}" @selected($product->category_id === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field">Sub-Category</label>
                <select name="subcategory_id">
                    <option value="">— None —</option>
                    @foreach ($subCategories as $sub)
                        <option value="{{ $sub->id }}" @selected($product->subcategory_id === $sub->id)>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field">Brand</label>
                <select name="brand_id">
                    <option value="">— None —</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected($product->brand_id === $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field">Region *</label>
                <select name="region_id" required>
                    @foreach (['rajshahi', 'srimangal', 'modhupur', 'panchagarh', 'dinajpur', 'rangamati', 'barishal', 'bogura'] as $reg)
                        <option value="{{ $reg }}" @selected($product->region_id === $reg)>{{ ucfirst($reg) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label class="field">Filter Type *</label>
                <select name="category_type" required>
                    <option value="fruit" @selected($product->category_type === 'fruit')>Fruit</option>
                    <option value="mango" @selected($product->category_type === 'mango')>Mango</option>
                    <option value="pineapple" @selected($product->category_type === 'pineapple')>Pineapple</option>
                    <option value="chips" @selected($product->category_type === 'chips')>Chips / Crisps</option>
                </select>
            </div>
            <div>
                <label class="field">Status *</label>
                <select name="is_active">
                    <option value="1" @selected($product->is_active)>Active (Visible)</option>
                    <option value="0" @selected(!$product->is_active)>Hidden</option>
                </select>
            </div>
            <div>
                <label class="field">Featured on Homepage *</label>
                <select name="is_featured">
                    <option value="1" @selected($product->is_featured)>Featured</option>
                    <option value="0" @selected(!$product->is_featured)>Standard</option>
                </select>
            </div>
            <div>
                <label class="field">Sugar-Free *</label>
                <select name="is_sugar_free">
                    <option value="1" @selected($product->is_sugar_free)>Yes (0% Sugar)</option>
                    <option value="0" @selected(!$product->is_sugar_free)>No</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div>
                <label class="field">Upload New Product Image (overrides URL)</label>
                <input type="file" name="image_file" accept="image/*">
            </div>
            <div>
                <label class="field">Current / Custom Image URL</label>
                <input type="text" name="image_url" value="{{ $product->image_url }}">
            </div>
        </div>

        <div style="margin-bottom:12px;">
            <label class="field">Short Description *</label>
            <textarea name="short_description" rows="2" required>{{ $product->short_description }}</textarea>
        </div>

        <div style="margin-bottom:14px;">
            <label class="field">Full Description</label>
            <textarea name="full_description" rows="3">{{ $product->full_description }}</textarea>
        </div>

        <h3 style="margin:14px 0 8px; font-size:15px;">Search Engine Optimization (SEO)</h3>
        <div class="form-row">
            <div>
                <label class="field">SEO Title</label>
                <input type="text" name="seo_title" value="{{ $product->seo_title }}" placeholder="Defaults to Product Title">
            </div>
            <div>
                <label class="field">Meta Keywords (comma separated)</label>
                <input type="text" name="meta_keywords" value="{{ $product->meta_keywords }}" placeholder="rajshahi mango, freeze dried fruit">
            </div>
            <div>
                <label class="field">OG Image URL</label>
                <input type="text" name="og_image_url" value="{{ $product->og_image_url }}" placeholder="Defaults to product image">
            </div>
        </div>
        <div style="margin-bottom:14px;">
            <label class="field">SEO Meta Description</label>
            <textarea name="seo_description" rows="2" placeholder="Concise search result summary...">{{ $product->seo_description }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary">Save Product &amp; SEO</button>
    </form>
</div>
@endsection
