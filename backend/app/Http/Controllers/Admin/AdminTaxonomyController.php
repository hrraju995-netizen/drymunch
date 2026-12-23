<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminTaxonomyController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function categories(): View
    {
        $categories = Category::with(['parent:id,name'])
            ->withCount(['products', 'subcategoryProducts'])
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rootCategories = Category::whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get();

        $navbar = $this->settings->getMerged('header.navbar');
        $navItems = is_array($navbar['nav_items'] ?? null) ? $navbar['nav_items'] : [];
        $menuCategoryIds = [];
        $menuLabelsByCategoryId = [];

        foreach ($categories as $cat) {
            foreach ($navItems as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $href = (string) ($item['href'] ?? '');
                if ($this->categoryMatchesMenuHref($cat, $href)) {
                    $menuCategoryIds[] = $cat->id;
                    $menuLabelsByCategoryId[$cat->id] = (string) ($item['label'] ?? $cat->name);
                    break;
                }
                if (!empty($item['children']) && is_array($item['children'])) {
                    $matchedChild = null;
                    foreach ($item['children'] as $child) {
                        if (!is_array($child)) {
                            continue;
                        }
                        if ($this->categoryMatchesMenuHref($cat, (string) ($child['href'] ?? ''))) {
                            $matchedChild = $child;
                            break;
                        }
                    }
                    if ($matchedChild) {
                        $menuCategoryIds[] = $cat->id;
                        $menuLabelsByCategoryId[$cat->id] = (string) ($matchedChild['label'] ?? $cat->name);
                        break;
                    }
                }
            }
        }

        return view('admin.categories', compact('categories', 'rootCategories', 'menuCategoryIds', 'menuLabelsByCategoryId'));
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
            'add_to_menu' => ['nullable', 'boolean'],
            'menu_label' => ['nullable', 'string', 'max:80'],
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

        $created = Category::create([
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

        if ($request->boolean('add_to_menu')) {
            $this->syncCategoryInHeaderMenu($created, true, $validated['menu_label'] ?? null);
        }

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
            'add_to_menu' => ['nullable', 'boolean'],
            'menu_label' => ['nullable', 'string', 'max:80'],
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

        $category->refresh();

        if ($request->has('add_to_menu')) {
            $this->syncCategoryInHeaderMenu($category, $request->boolean('add_to_menu'), $validated['menu_label'] ?? null);
        } elseif ($this->isCategoryInHeaderMenu($category)) {
            $this->syncCategoryInHeaderMenu($category, true, $validated['menu_label'] ?? null);
        }

        return back()->with('success', "Category \"{$category->name}\" updated.");
    }

    public function categoryToggleMenu(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $inMenu = $this->isCategoryInHeaderMenu($category);
        $this->syncCategoryInHeaderMenu($category, !$inMenu);

        $message = $inMenu
            ? "Removed \"{$category->name}\" from the header menu bar."
            : "Added \"{$category->name}\" to the header menu bar.";

        return back()->with('success', $message);
    }

    public function categoryDestroy(int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $name = $category->name;
        $this->syncCategoryInHeaderMenu($category, false);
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
            $cats = Category::whereIn('id', $validated['ids'])->get();
            foreach ($cats as $cat) {
                $this->syncCategoryInHeaderMenu($cat, false);
            }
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

    private function categoryMenuHref(Category $category): string
    {
        return $category->parent_id !== null
            ? '/category?sub=' . $category->slug
            : '/category?cat=' . $category->slug;
    }

    private function categoryMatchesMenuHref(Category $category, string $href): bool
    {
        $trimmed = trim($href);
        if ($trimmed === '') {
            return false;
        }

        $direct = [
            '/category?cat=' . $category->slug,
            '/category?category=' . $category->slug,
            '/category?sub=' . $category->slug,
            '/category?subcategory=' . $category->slug,
        ];
        if (in_array($trimmed, $direct, true)) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (!is_array($parts) || ($parts['path'] ?? '') !== '/category' || empty($parts['query'])) {
            return false;
        }

        parse_str($parts['query'], $query);
        $sub = (string) ($query['sub'] ?? ($query['subcategory'] ?? ''));
        $cat = (string) ($query['cat'] ?? ($query['category'] ?? ''));

        if ($category->parent_id !== null) {
            return $sub === $category->slug;
        }

        return $sub === '' && $cat === $category->slug;
    }

    private function isCategoryInHeaderMenu(Category $category): bool
    {
        $navbar = $this->settings->getMerged('header.navbar');
        $items = is_array($navbar['nav_items'] ?? null) ? $navbar['nav_items'] : [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if ($this->categoryMatchesMenuHref($category, (string) ($item['href'] ?? ''))) {
                return true;
            }
            if (!empty($item['children']) && is_array($item['children'])) {
                foreach ($item['children'] as $child) {
                    if (is_array($child) && $this->categoryMatchesMenuHref($category, (string) ($child['href'] ?? ''))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    private function syncCategoryInHeaderMenu(Category $category, bool $shouldInclude, ?string $customLabel = null): void
    {
        $navbar = $this->settings->getMerged('header.navbar');
        $items = is_array($navbar['nav_items'] ?? null) ? $navbar['nav_items'] : [];
        $targetHref = $this->categoryMenuHref($category);
        $trimmedLabel = trim((string) $customLabel);

        if ($shouldInclude) {
            $updated = false;
            foreach ($items as $idx => $item) {
                if (!is_array($item)) {
                    continue;
                }
                if ($this->categoryMatchesMenuHref($category, (string) ($item['href'] ?? ''))) {
                    $items[$idx]['href'] = $targetHref;
                    if ($trimmedLabel !== '') {
                        $items[$idx]['label'] = $trimmedLabel;
                    }
                    $updated = true;
                    break;
                }
                if (!empty($item['children']) && is_array($item['children'])) {
                    foreach ($item['children'] as $cIdx => $child) {
                        if (is_array($child) && $this->categoryMatchesMenuHref($category, (string) ($child['href'] ?? ''))) {
                            $items[$idx]['children'][$cIdx]['href'] = $targetHref;
                            if ($trimmedLabel !== '') {
                                $items[$idx]['children'][$cIdx]['label'] = $trimmedLabel;
                            }
                            $updated = true;
                            break 2;
                        }
                    }
                }
            }
            if (!$updated) {
                $items[] = [
                    'label' => $trimmedLabel !== '' ? $trimmedLabel : $category->name,
                    'href' => $targetHref,
                ];
            }
        } else {
            $filtered = [];
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if ($this->categoryMatchesMenuHref($category, (string) ($item['href'] ?? ''))) {
                    continue;
                }
                if (!empty($item['children']) && is_array($item['children'])) {
                    $nextChildren = array_values(array_filter(
                        $item['children'],
                        fn ($child) => is_array($child) && !$this->categoryMatchesMenuHref($category, (string) ($child['href'] ?? ''))
                    ));
                    if (!empty($nextChildren)) {
                        $item['children'] = $nextChildren;
                    } else {
                        unset($item['children']);
                    }
                }
                $filtered[] = $item;
            }
            $items = $filtered;
        }

        $navbar['nav_items'] = array_values($items);
        $this->settings->set('header.navbar', $navbar, 'header', false, true);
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
