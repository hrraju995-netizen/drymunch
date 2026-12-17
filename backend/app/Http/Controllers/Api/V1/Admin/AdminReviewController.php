<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'reviews' => Review::with('product:id,slug,title')->latest('id')->paginate(25),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $review = Review::with('product')->findOrFail($id);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,approved,rejected'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);

        $review->update($validated);

        if ($review->product) {
            $approved = $review->product->reviews()->where('status', 'approved');
            $count = $approved->count();
            $review->product->update([
                'review_count' => $count,
                'rating_avg' => $count > 0 ? round((float) $approved->avg('rating'), 2) : 4.90,
            ]);
        }

        return response()->json([
            'message' => 'Review updated.',
            'review' => $review->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $review = Review::with('product')->findOrFail($id);
        $product = $review->product;
        $review->delete();

        if ($product) {
            $approved = $product->reviews()->where('status', 'approved');
            $count = $approved->count();
            $product->update([
                'review_count' => $count,
                'rating_avg' => $count > 0 ? round((float) $approved->avg('rating'), 2) : 4.90,
            ]);
        }

        return response()->json(['message' => 'Review deleted.']);
    }
}
