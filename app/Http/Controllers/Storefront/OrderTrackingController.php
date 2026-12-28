<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Order;
use App\Services\QrisGatewayService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(Request $request, QrisGatewayService $qrisGatewayService): View
    {
        $orderNumber = strtoupper(trim((string) $request->string('order_number')));
        $order = null;
        $notFound = false;

        if ($orderNumber !== '') {
            $request->validate([
                'order_number' => ['string', 'min:2', 'max:32', 'regex:/^[A-Za-z0-9\-]+$/'],
            ], [
                'order_number.min' => 'Nomor pesanan minimal 2 karakter.',
                'order_number.max' => 'Nomor pesanan maksimal 32 karakter.',
                'order_number.regex' => 'Nomor pesanan hanya boleh berisi huruf, angka, dan tanda hubung (-).',
            ]);

            $order = Order::query()
                ->with(['items', 'statusLogs', 'latestPayment'])
                ->where('order_number', $orderNumber)
                ->first();

            if ($order === null) {
                $notFound = true;
            } elseif ($order->latestPayment && $order->payment_status !== 'paid' && empty($order->latestPayment->gateway_reference)) {
                $qrisGatewayService->createOrAttachQris($order, $order->latestPayment);
                $order->load('latestPayment');
            }
        }

        $waOrderLink = null;
        if ($order !== null) {
            $waNumber = BusinessSetting::normalizedWhatsapp();
            if ($waNumber !== null) {
                $waText = "Halo Admin, saya ingin menanyakan status pesanan *{$order->order_number}* atas nama *{$order->customer_name}*.";
                $waOrderLink = 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waText);
            }
        }

        $requiresDelivery = $order?->fulfillment_method === 'delivery';

        $progressSteps = [
            [
                'status' => OrderStatus::BaruMasuk,
                'label' => 'Baru Masuk',
                'desc' => 'Pesanan diterima & menunggu antrean dapur',
                'timestamp' => $order?->ordered_at,
            ],
            [
                'status' => OrderStatus::SedangDisiapkan,
                'label' => 'Sedang Disiapkan',
                'desc' => 'Pesanan sedang dimasak & disiapkan di dapur',
                'timestamp' => $order?->prepared_at,
            ],
            [
                'status' => OrderStatus::SiapDiambilDriver,
                'label' => 'Siap Diambil Driver',
                'desc' => $requiresDelivery ? 'Siap diserahkan ke kurir/driver' : 'Siap diambil di outlet',
                'timestamp' => $order?->packed_at,
            ],
        ];

        if ($requiresDelivery) {
            $progressSteps[] = [
                'status' => OrderStatus::DalamPengiriman,
                'label' => 'Dalam Pengiriman',
                'desc' => 'Kurir sedang menuju alamat pengiriman Anda',
                'timestamp' => $order?->dispatched_at,
            ];
        }

        $progressSteps[] = [
            'status' => OrderStatus::Selesai,
            'label' => 'Selesai',
            'desc' => 'Pesanan telah diterima pelanggan',
            'timestamp' => $order?->completed_at,
        ];

        $currentStepIndex = -1;
        if ($order !== null && $order->status !== OrderStatus::Dibatalkan->value) {
            foreach ($progressSteps as $idx => $step) {
                if ($step['status']->value === $order->status) {
                    $currentStepIndex = $idx;
                    break;
                }
            }
        }

        return view('storefront.track-order', [
            'orderNumber' => $orderNumber,
            'order' => $order,
            'notFound' => $notFound,
            'progressSteps' => $progressSteps,
            'currentStepIndex' => $currentStepIndex,
            'waOrderLink' => $waOrderLink,
            'recentOrderNumber' => session('recent_order_number'),
            'qrisConfig' => $qrisGatewayService->config(),
        ]);
    }

    public function downloadReceipt(string $orderNumber): Response
    {
        $normalizedNumber = strtoupper(trim($orderNumber));

        $order = Order::query()
            ->with(['items'])
            ->where('order_number', $normalizedNumber)
            ->firstOrFail();

        $businessName = BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot') ?? 'Mie Jebew Aulia Subkot';

        $pdf = Pdf::loadView('storefront.receipt-pdf', [
            'order' => $order,
            'businessName' => $businessName,
            'businessAddress' => BusinessSetting::getValue('address'),
            'businessWhatsapp' => BusinessSetting::getValue('whatsapp_number'),
        ])->setPaper('a5', 'portrait');

        $filename = 'nota-'.$order->order_number.'.pdf';

        return $pdf->download($filename);
    }
}
