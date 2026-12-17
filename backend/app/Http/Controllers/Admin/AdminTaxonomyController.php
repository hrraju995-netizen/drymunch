<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminTaxonomyController extends Controller
{
    public function categories(): View
    {
        $categories = Category::with(['parent:id,name'])
            ->withCount(['products', 'subcategoryProducts'])
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories', compact('categories', 'rootCategories'));
    }

    public function categoryStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:2048'],
            'image_url' => ['nullable', 'string', 'max:500'],
        ]);

        if (!empty($validated['parent_id'])) {
            $parent = Category::find((int) $validated['parent_id']);
            if ($parent && $parent->parent_id !== null) {
                return back()->withErrors(['parent_id' => 'Parent category must be a root category (max 2 levels supported).']);
            }
        }

        $slug = $this->uniqueSlug(Category::class, ($validated['slug'] ?? '') ?: $validated['name']);
        $imageUrl = $validated['image_url'] ?? null;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('categories', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'parent_id' => !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null,
            'description' => $validated['description'] ?? null,
            'image_url' => $imageUrl,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
        ]);

        return back()->with('success', "Category \"{$validated['name']}\" created.");
    }

    public function categoryUpdate(Request $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $parentId = !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        if ($parentId === $category->id) {
            return back()->withErrors(['parent_id' => 'Category cannot be its own parent.']);
        }
        if ($parentId !== null) {
            $parent = Category::find($parentId);
            if ($parent && ($parent->parent_id === $category->id || $parent->parent_id !== null)) {
                return back()->withErrors(['parent_id' => 'Invalid parent category (circular or nested beyond 2 levels).']);
            }
        }

        $imageUrl = $category->image_url;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('categories', 'public');
            $imageUrl = asset('storage/' . $path);
        }

        $category->update([
            'name' => $validated['name'],
            'parent_id' => !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null,
            'description' => $validated['description'] ?? $category->description,
            'image_url' => $imageUrl,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => (bool) $validated['is_active'],
            'seo_title' => $validated['seo_title'] ?? $category->seo_title,
            'seo_description' => $validated['seo_description'] ?? $category->seo_description,
        ]);

        return back()->with('success', "Category \"{$category->name}\" updated.");
    }

    public function categoryDestroy(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category \"{$name}\" deleted.");
    }

    public function categoriesBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categories,id'],
            'bulk_action' => ['required', 'in:activate,deactivate,delete'],
        ]);

        if ($validated['bulk_action'] === 'delete') {
            $count = Category::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', "Deleted {$count} category/categories.");
        }

        $active = $validated['bulk_action'] === 'activate';
        $count = Category::whereIn('id', $validated['ids'])->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} category/categories.");
    }

    public function brands(): View
    {
        $brands = Brand::withCount('products')->orderBy('name')->get();

        return view('admin.brands', compact('brands'));
    }

    public function brandStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140'],
            'origin_region' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
            'logo_url' => ['nullable', 'string', 'max:500'],
        ]);

        $slug = $this->uniqueSlug(Brand::class, ($validated['slug'] ?? '') ?: $validated['name']);
        $logoUrl = $validated['logo_url'] ?? null;
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('brands', 'public');
            $logoUrl = asset('storage/' . $path);
        }

        Brand::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'origin_region' => $validated['origin_region'] ?? null,
            'description' => $validated['description'] ?? null,
            'logo_url' => $logoUrl,
            'is_active' => true,
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
        ]);

        return back()->with('success', "Brand \"{$validated['name']}\" created.");
    }

    public function brandUpdate(Request $request, int $id): RedirectResponse
    {
        $brand = Brand::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'origin_region' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'logo_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $logoUrl = $brand->logo_url;
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store('brands', 'public');
            $logoUrl = asset('storage/' . $path);
        }

        $brand->update([
            'name' => $validated['name'],
            'origin_region' => $validated['origin_region'] ?? null,
            'description' => $validated['description'] ?? null,
            'logo_url' => $logoUrl,
            'is_active' => (bool) $validated['is_active'],
            'seo_title' => $validated['seo_title'] ?? null,
            'seo_description' => $validated['seo_description'] ?? null,
        ]);

        return back()->with('success', "Brand \"{$brand->name}\" updated.");
    }

    public function brandDestroy(int $id): RedirectResponse
    {
        $brand = Brand::findOrFail($id);
        $name = $brand->name;
        $brand->delete();

        return back()->with('success', "Brand \"{$name}\" deleted.");
    }

    public function brandsBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:brands,id'],
            'bulk_action' => ['required', 'in:activate,deactivate,delete'],
        ]);

        if ($validated['bulk_action'] === 'delete') {
            $count = Brand::whereIn('id', $validated['ids'])->delete();

            return back()->with('success', "Deleted {$count} brand(s).");
        }

        $active = $validated['bulk_action'] === 'activate';
        $count = Brand::whereIn('id', $validated['ids'])->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} brand(s).");
    }

    private function uniqueSlug(string $modelClass, string $seed, ?int $ignoreId = null): string
    {
        $base = Str::slug($seed) ?: 'item';
        $slug = $base;
        $counter = 2;

        while (
            $modelClass::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
