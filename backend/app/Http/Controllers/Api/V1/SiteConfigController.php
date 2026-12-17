<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CmsPage;
use App\Models\Product;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;

class SiteConfigController extends Controller
{
    public function show(SiteSettingService $settings): JsonResponse
    {
        return response()->json([
            'data' => $settings->getPublicConfig(),
        ]);
    }

    public function page(string $slug): JsonResponse
    {
        $page = CmsPage::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json([
            'data' => $page,
        ]);
    }

    public function sitemapData(): JsonResponse
    {
        $products = Product::where('is_active', true)
            ->select(['slug', 'updated_at'])
            ->get();

        $categories = Category::where('is_active', true)
            ->select(['slug', 'updated_at'])
            ->get();

        $pages = CmsPage::where('is_active', true)
            ->select(['slug', 'updated_at'])
            ->get();

        return response()->json([
            'products' => $products,
            'categories' => $categories,
            'pages' => $pages,
        ]);
    }
}
