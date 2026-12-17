<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SiteSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdminInvoiceController extends Controller
{
    public function __construct(private readonly SiteSettingService $settings)
    {
    }

    public function show(Request $request, int $id): Response
    {
        $order = Order::with(['items.product:id,slug,image_url', 'payments'])->findOrFail($id);

        return $this->renderInvoiceResponse($order, $request, true);
    }

    public function bulk(Request $request): Response|RedirectResponse
    {
        $rawIds = $request->query('ids', []);
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }

        $ids = collect((array) $rawIds)
            ->flatten()
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return redirect()->route('admin.orders')->with('error', 'Select at least one order to export invoices.');
        }

        $orders = Order::with(['items.product:id,slug,image_url', 'payments'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            abort(404);
        }

        $navbar = $this->settings->get('header.navbar', []);
        $footer = $this->settings->get('footer.config', []);
        $isDownload = $request->boolean('download');
        $autoPrint = !$isDownload && $request->boolean('print');

        $html = view('admin.orders-bulk-invoice', [
            'orders' => $orders,
            'navbar' => $navbar,
            'footer' => $footer,
            'isDownload' => $isDownload,
            'autoPrint' => $autoPrint,
        ])->render();

        $headers = ['Content-Type' => 'text/html; charset=UTF-8'];
        if ($isDownload) {
            $headers['Content-Disposition'] = 'attachment; filename="DryMunch-Bulk-Invoices-' . $orders->count() . '-Orders.html"';
        }

        return response($html, 200, $headers);
    }

    public function renderInvoiceResponse(Order $order, Request $request, bool $isAdminContext = false): Response
    {
        $order->loadMissing(['items.product:id,slug,image_url']);
        $navbar = $this->settings->get('header.navbar', []);
        $footer = $this->settings->get('footer.config', []);
        $shipping = $this->settings->get('shipping.config', []);

        $isDownload = $request->boolean('download');
        $autoPrint = !$isDownload && $request->boolean('print');

        $html = view('admin.order-invoice', [
            'order' => $order,
            'navbar' => $navbar,
            'footer' => $footer,
            'shipping' => $shipping,
            'isAdminContext' => $isAdminContext,
            'isDownload' => $isDownload,
            'autoPrint' => $autoPrint,
        ])->render();

        $headers = ['Content-Type' => 'text/html; charset=UTF-8'];
        if ($isDownload) {
            $headers['Content-Disposition'] = 'attachment; filename="DryMunch-Invoice-' . $order->order_ref . '.html"';
        }

        return response($html, 200, $headers);
    }
}
