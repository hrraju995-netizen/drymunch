<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdminNotificationController extends Controller
{
    public static function cacheKeyFor(int $userId): string
    {
        return "admin.notif.seen_order_id.{$userId}";
    }

    public static function payloadForUser($user): array
    {
        if (!$user || !$user->hasAdminPermission('orders.manage')) {
            return [
                'unread_count' => 0,
                'pending_count' => 0,
                'max_id' => 0,
                'latest_orders' => [],
            ];
        }

        $seenId = (int) Cache::get(self::cacheKeyFor((int) $user->id), 0);
        $latest = Order::with(['items.product:id,slug,image_url'])
            ->latest('id')
            ->take(8)
            ->get();

        $pendingCount = Order::where('order_status', 'pending')->count();
        $unreadCount = Order::where('id', '>', $seenId)->count();
        $maxId = (int) ($latest->first()?->id ?? 0);

        $formatted = $latest->map(function (Order $order) use ($seenId) {
            $firstItem = $order->items->first();
            $extraCount = max(0, $order->items->count() - 1);
            $summary = $firstItem
                ? ($firstItem->title_snapshot . ($extraCount > 0 ? " +{$extraCount} more" : ''))
                : 'Order Items';

            return [
                'id' => $order->id,
                'order_ref' => $order->order_ref,
                'customer_name' => trim("{$order->customer_first_name} {$order->customer_last_name}") ?: 'Customer',
                'customer_phone' => $order->customer_phone,
                'items_summary' => $summary,
                'items_qty' => (int) $order->items->sum('quantity'),
                'total_payable_bdt' => (int) $order->total_payable_bdt,
                'order_status' => $order->order_status,
                'payment_status' => $order->payment_status,
                'is_unread' => $order->id > $seenId,
                'created_human' => $order->created_at?->diffForHumans() ?? 'just now',
                'thumb_url' => $firstItem ? $firstItem->resolvedImageUrl() : (rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/images/products/product-1.png'),
                'show_url' => route('admin.orders.show', $order->id),
                'invoice_url' => route('admin.orders.invoice', $order->id),
            ];
        })->values()->all();

        return [
            'unread_count' => $unreadCount,
            'pending_count' => $pendingCount,
            'max_id' => $maxId,
            'latest_orders' => $formatted,
        ];
    }

    public function orders(Request $request): JsonResponse
    {
        return response()->json(self::payloadForUser($request->user()));
    }

    public function markRead(Request $request): JsonResponse|RedirectResponse
    {
        $maxId = (int) Order::max('id');
        Cache::forever(self::cacheKeyFor((int) $request->user()->id), $maxId);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true, 'unread_count' => 0, 'seen_id' => $maxId]);
        }

        return back()->with('success', 'All order notifications marked as read.');
    }
}
