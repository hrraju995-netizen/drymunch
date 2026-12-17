<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function featured(): JsonResponse
    {
        $reviews = Review::where('status', 'approved')
            ->where('is_featured', true)
            ->latest('id')
            ->take(6)
            ->get()
            ->map(function (Review $rev) {
                $parts = preg_split('/\s+/', trim($rev->author_name));
                $initials = strtoupper(
                    substr($parts[0] ?? 'D', 0, 1) .
                    substr($parts[1] ?? '', 0, 1)
                );
                $bg = $rev->avatar_bg ?: '#1F3A24';

                return [
                    'id' => 'rev-' . $rev->id,
                    'rating' => (int) $rev->rating,
                    'quote' => '"' . $rev->body . '"',
                    'initials' => $initials ?: 'DM',
                    'avatarBg' => $bg,
                    'avatarText' => $bg === '#F7DC9A' ? '#5C4012' : ($bg === '#E6E8E5' ? '#232822' : '#FFFFFF'),
                    'name' => $rev->author_name,
                    'location' => $rev->location,
                    'badge' => $rev->is_verified_buyer ? 'Verified Buyer' : 'Customer',
                ];
            });

        return response()->json([
            'reviews' => $reviews,
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'min:2', 'max:60'],
            'location' => ['nullable', 'string', 'max:80'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'headline' => ['required', 'string', 'min:2', 'max:100'],
            'body' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $user = $request->user('sanctum');
        $isVerifiedBuyer = false;

        if ($user) {
            $isVerifiedBuyer = Order::where('user_id', $user->id)
                ->where('order_status', '!=', 'cancelled')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists();
        }

        $status = $user ? 'approved' : 'pending';

        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'author_name' => strip_tags(trim($validated['author_name'])),
            'location' => strip_tags(trim($validated['location'] ?? 'Bangladesh')) ?: 'Bangladesh',
            'rating' => (int) $validated['rating'],
            'headline' => strip_tags(trim($validated['headline'])),
            'body' => strip_tags(trim($validated['body'])),
            'avatar_bg' => '#1E3A23',
            'is_verified_buyer' => $isVerifiedBuyer,
            'is_featured' => false,
            'status' => $status,
        ]);

        if ($status === 'approved') {
            $approved = $product->reviews()->where('status', 'approved');
            $count = $approved->count();
            $avg = $count > 0 ? round((float) $approved->avg('rating'), 2) : 4.90;
            $product->update([
                'rating_avg' => $avg,
                'review_count' => $count,
            ]);
        }

        $parts = preg_split('/\s+/', trim($review->author_name));
        $initials = strtoupper(substr($parts[0] ?? 'D', 0, 1) . substr($parts[1] ?? '', 0, 1));

        return response()->json([
            'message' => $status === 'approved'
                ? 'Thank you for sharing your review!'
                : 'Thank you! Your review has been submitted for moderation.',
            'pending_moderation' => $status === 'pending',
            'review' => [
                'id' => 'rev-' . $review->id,
                'initials' => $initials ?: 'DM',
                'avatarBg' => $review->avatar_bg,
                'author' => $review->author_name,
                'location' => $review->location,
                'verified' => (bool) $review->is_verified_buyer,
                'rating' => (int) $review->rating,
                'timeAgo' => 'Just now',
                'headline' => $review->headline,
                'body' => $review->body,
                'status' => $status,
            ],
        ], 201);
    }
}
