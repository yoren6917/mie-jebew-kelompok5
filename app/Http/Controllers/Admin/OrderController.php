<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $channel = trim((string) $request->string('channel'));
        $status = trim((string) $request->string('status'));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = Order::query()->with(['items', 'latestPayment']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_whatsapp', 'like', "%{$search}%")
                    ->orWhere('external_reference', 'like', "%{$search}%");
            });
        }

        if ($channel !== '') {
            $query->where('channel', $channel);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if (! empty($dateFrom)) {
            $query->whereDate('ordered_at', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('ordered_at', '<=', $dateTo);
        }

        $orders = $query->orderByDesc('ordered_at')->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'channels' => OrderChannel::internalChannels(),
            'statuses' => OrderStatus::cases(),
            'filters' => [
                'q' => $search,
                'channel' => $channel,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items.product', 'payments.recorder', 'statusLogs.user', 'customer']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases()))],
            'notes' => ['nullable', 'string', 'min:2', 'max:200'],
        ], [
            'status.required' => 'Pilih status pesanan terlebih dahulu.',
            'status.in' => 'Status pesanan yang dipilih tidak tersedia.',
            'notes.min' => 'Catatan perubahan status minimal 2 karakter.',
            'notes.max' => 'Catatan perubahan status maksimal 200 karakter.',
        ]);

        $newStatus = OrderStatus::from($validated['status']);
        $this->orderService->updateStatus($order, $newStatus, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Status pesanan {$order->order_number} diperbarui menjadi {$newStatus->label()}.");
    }

    public function verifyPayment(Request $request, Order $order): RedirectResponse
    {
        if ($order->status === OrderStatus::Dibatalkan->value) {
            return back()->with('error', "Pesanan {$order->order_number} sudah dibatalkan dan tidak dapat diverifikasi pembayarannya.");
        }

        $order->update(['payment_status' => 'paid']);
        $order->payments()->update([
            'status' => 'verified',
            'paid_at' => now(),
            'recorded_by' => $request->user()->id,
        ]);

        return back()->with('success', "Pembayaran pesanan {$order->order_number} ditandai LUNAS.");
    }

    public function printReceipt(Order $order): View
    {
        $order->load(['items', 'user']);

        return view('admin.orders.print-receipt', ['order' => $order]);
    }

    public function printLabel(Order $order): View
    {
        $order->load(['items']);

        return view('admin.orders.print-label', ['order' => $order]);
    }
}
