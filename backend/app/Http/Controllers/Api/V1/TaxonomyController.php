<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class TaxonomyController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::with([
            'children' => fn ($q) => $q->where('is_active', true)->withCount(['subcategoryProducts as products_count' => fn ($p) => $p->where('is_active', true)]),
        ])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'categories' => $categories,
        ]);
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return response()->json([
            'brands' => $brands,
        ]);
    }
}
