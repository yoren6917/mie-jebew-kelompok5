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

class CourierController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $readyPickup = Order::query()
            ->with('items')
            ->where('status', OrderStatus::SiapDiambilDriver->value)
            ->orderBy('ordered_at')
            ->get();

        $inDelivery = Order::query()
            ->with('items')
            ->where('status', OrderStatus::DalamPengiriman->value)
            ->orderBy('dispatched_at')
            ->get();

        $recentDelivered = Order::query()
            ->where('status', OrderStatus::Selesai->value)
            ->orderByDesc('completed_at')
            ->limit(10)
            ->get();

        return view('admin.operations.courier', [
            'readyPickup' => $readyPickup,
            'inDelivery' => $inDelivery,
            'recentDelivered' => $recentDelivered,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                OrderStatus::DalamPengiriman->value,
                OrderStatus::Selesai->value,
            ])],
        ]);

        $newStatus = OrderStatus::from($validated['status']);
        $this->orderService->updateStatus($order, $newStatus, $request->user(), 'Diperbarui oleh Kurir');

        return back()->with('success', "Pengiriman {$order->order_number} diperbarui: {$newStatus->label()}.");
    }
}
