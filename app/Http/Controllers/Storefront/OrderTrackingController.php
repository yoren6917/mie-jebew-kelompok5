<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(Request $request): View
    {
        $orderNumber = strtoupper(trim((string) $request->string('order_number')));
        $order = null;
        $notFound = false;

        if ($orderNumber !== '') {
            $order = Order::query()
                ->with(['items', 'statusLogs'])
                ->where('order_number', $orderNumber)
                ->first();

            if ($order === null) {
                $notFound = true;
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

        $progressSteps = [
            [
                'status' => OrderStatus::BaruMasuk,
                'label' => 'Pesanan Diterima',
                'desc' => 'Menunggu konfirmasi & antrean dapur',
                'timestamp' => $order?->ordered_at,
            ],
            [
                'status' => OrderStatus::SedangDisiapkan,
                'label' => 'Sedang Dimasak',
                'desc' => 'Menu sedang diracik segar di dapur',
                'timestamp' => $order?->prepared_at,
            ],
            [
                'status' => OrderStatus::SiapDipacking,
                'label' => 'Proses Packing',
                'desc' => 'Pesanan sedang dikemas rapi',
                'timestamp' => $order?->packed_at,
            ],
            [
                'status' => OrderStatus::SiapDiambilDriver,
                'label' => 'Siap Diambil',
                'desc' => 'Menunggu kurir / pengambilan pelanggan',
                'timestamp' => null,
            ],
            [
                'status' => OrderStatus::DalamPengiriman,
                'label' => 'Dalam Pengiriman',
                'desc' => 'Kurir sedang menuju lokasi Anda',
                'timestamp' => $order?->dispatched_at,
            ],
            [
                'status' => OrderStatus::Selesai,
                'label' => 'Selesai',
                'desc' => 'Pesanan telah diterima pelanggan',
                'timestamp' => $order?->completed_at,
            ],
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
