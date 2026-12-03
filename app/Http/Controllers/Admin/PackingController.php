<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackingController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $readyToPack = Order::query()
            ->with('items')
            ->where('status', OrderStatus::SiapDipacking->value)
            ->orderBy('ordered_at')
            ->get();

        $readyForDriver = Order::query()
            ->with('items')
            ->where('status', OrderStatus::SiapDiambilDriver->value)
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        return view('admin.operations.packing', [
            'readyToPack' => $readyToPack,
            'readyForDriver' => $readyForDriver,
        ]);
    }

    public function markReady(Request $request, Order $order): RedirectResponse
    {
        $this->orderService->updateStatus(
            $order,
            OrderStatus::SiapDiambilDriver,
            $request->user(),
            'Selesai dikemas oleh tim packing'
        );

        return back()->with('success', "Pesanan {$order->order_number} siap diambil driver / pelanggan.");
    }
}
