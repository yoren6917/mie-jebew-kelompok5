<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KitchenController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $orders = Order::query()
            ->with(['items'])
            ->whereIn('status', [
                OrderStatus::BaruMasuk->value,
                OrderStatus::SedangDisiapkan->value,
                OrderStatus::SiapDiambilDriver->value,
            ])
            ->orderBy('ordered_at')
            ->get();

        return view('admin.operations.kds', [
            'baruMasuk' => $orders->where('status', OrderStatus::BaruMasuk->value),
            'sedangDisiapkan' => $orders->where('status', OrderStatus::SedangDisiapkan->value),
            'siapDiambilDriver' => $orders->where('status', OrderStatus::SiapDiambilDriver->value),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                OrderStatus::SedangDisiapkan->value,
                OrderStatus::SiapDiambilDriver->value,
            ])],
        ]);

        $newStatus = OrderStatus::from($validated['status']);
        $this->orderService->updateStatus($order, $newStatus, $request->user(), 'Diperbarui dari Kitchen Display System');

        return back()->with('success', "Pesanan {$order->order_number} -> {$newStatus->label()}.");
    }
}
