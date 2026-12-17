<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Wishlist::with(['product.variants' => fn ($q) => $q->where('is_active', true)])
            ->where('user_id', $request->user()->id)
            ->get()
            ->map(fn (Wishlist $w) => $w->product ? (new ProductResource($w->product))->resolve($request) : null)
            ->filter()
            ->values();

        return response()->json([
            'items' => $items,
        ]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_slug' => ['required', 'string'],
        ]);

        $product = Product::where('slug', $validated['product_slug'])->where('is_active', true)->firstOrFail();
        $userId = $request->user()->id;

        $existing = Wishlist::where('user_id', $userId)->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Wishlist::create([
                'user_id' => $userId,
                'product_id' => $product->id,
            ]);
            $saved = true;
        }

        return response()->json([
            'saved' => $saved,
            'product_slug' => $product->slug,
        ]);
    }
}
