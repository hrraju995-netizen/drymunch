<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $totalRevenue = (int) Order::where('order_status', '!=', 'cancelled')->sum('total_payable_bdt');
        $paidRevenue = (int) Order::where('payment_status', 'paid')->where('order_status', '!=', 'cancelled')->sum('total_payable_bdt');
        $totalOrders = Order::count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalCustomers = User::where('role', 'customer')->count();

        $lowStockVariants = ProductVariant::with('product:id,slug,title')
            ->where('stock_qty', '<=', 20)
            ->orderBy('stock_qty')
            ->get()
            ->map(fn (ProductVariant $v) => [
                'variant_id' => $v->id,
                'product_title' => $v->product?->title,
                'weight' => $v->weight_label,
                'sku' => $v->sku,
                'stock_qty' => $v->stock_qty,
            ]);

        $recentOrders = Order::latest('id')
            ->take(10)
            ->get([
                'id',
                'order_ref',
                'customer_first_name',
                'customer_last_name',
                'customer_phone',
                'total_payable_bdt',
                'payment_method',
                'payment_status',
                'order_status',
                'created_at',
            ]);

        return response()->json([
            'stats' => [
                'total_revenue_bdt' => $totalRevenue,
                'paid_revenue_bdt' => $paidRevenue,
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'total_customers' => $totalCustomers,
            ],
            'low_stock_variants' => $lowStockVariants,
            'recent_orders' => $recentOrders,
        ]);
    }
}
