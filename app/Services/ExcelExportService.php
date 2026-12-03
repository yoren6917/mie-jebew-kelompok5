<?php

namespace App\Services;

use App\Models\BusinessSetting;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * Stream an Excel-compatible SpreadsheetML (.xls) multi-worksheet workbook.
     *
     * @param  array<string, mixed>  $report
     */
    public function downloadSalesReport(array $report, Carbon $start, Carbon $end): StreamedResponse
    {
        $filename = 'laporan-penjualan-mie-jebew-'.$start->format('Ymd').'-'.$end->format('Ymd').'.xls';
        $businessName = BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot');

        return response()->streamDownload(function () use ($report, $start, $end, $businessName): void {
            echo $this->buildWorkbookXml($report, $start, $end, $businessName);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function buildWorkbookXml(array $report, Carbon $start, Carbon $end, string $businessName): string
    {
        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $summaryRows = [
            ['Bisnis', $businessName],
            ['Periode Laporan', $start->format('d/m/Y').' - '.$end->format('d/m/Y')],
            ['Total Transaksi Valid', (int) $report['total_orders']],
            ['Pesanan Dibatalkan', (int) $report['cancelled_count']],
            ['Total Penjualan Kotor (Rp)', (float) $report['gross_sales']],
            ['Total Komisi Platform (Rp)', (float) $report['total_commission']],
            ['Total Pendapatan Bersih (Rp)', (float) $report['net_revenue']],
            ['Total Pengeluaran Operasional (Rp)', (float) $report['total_expenses']],
            ['Keuntungan Bersih (Rp)', (float) $report['net_profit']],
        ];

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<?mso-application progid=\"Excel.Sheet\"?>\n";
        $xml .= "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
        $xml .= "<Styles>\n";
        $xml .= "<Style ss:ID=\"Header\"><Font ss:Bold=\"1\" ss:Color=\"#FFFFFF\"/><Interior ss:Color=\"#8F1725\" ss:Pattern=\"Solid\"/></Style>\n";
        $xml .= "<Style ss:ID=\"Bold\"><Font ss:Bold=\"1\"/></Style>\n";
        $xml .= "<Style ss:ID=\"Currency\"><NumberFormat ss:Format=\"#,##0\"/></Style>\n";
        $xml .= "</Styles>\n";

        // Sheet 1: Ringkasan
        $xml .= "<Worksheet ss:Name=\"Ringkasan\"><Table>\n";
        $xml .= $this->row(['Metrik', 'Nilai'], true);
        foreach ($summaryRows as $r) {
            $xml .= $this->row($r);
        }
        $xml .= "</Table></Worksheet>\n";

        // Sheet 2: Performa Kanal
        $xml .= "<Worksheet ss:Name=\"Performa Kanal\"><Table>\n";
        $xml .= $this->row(['Kanal', 'Jumlah Pesanan', 'Penjualan Kotor', 'Komisi Platform', 'Pendapatan Bersih'], true);
        foreach ($report['channel_breakdown'] as $ch) {
            $xml .= $this->row([
                $ch['label'],
                (int) $ch['orders_count'],
                (float) $ch['gross'],
                (float) $ch['commission'],
                (float) $ch['net'],
            ]);
        }
        $xml .= "</Table></Worksheet>\n";

        // Sheet 3: Menu Terlaris
        $xml .= "<Worksheet ss:Name=\"Menu Terlaris\"><Table>\n";
        $xml .= $this->row(['Nama Menu', 'Qty Terjual', 'Total Penjualan'], true);
        foreach ($report['top_products'] as $item) {
            $xml .= $this->row([
                (string) $item->product_name,
                (int) $item->total_qty,
                (float) $item->total_sales,
            ]);
        }
        $xml .= "</Table></Worksheet>\n";

        // Sheet 4: Transaksi
        $xml .= "<Worksheet ss:Name=\"Daftar Transaksi\"><Table>\n";
        $xml .= $this->row(['No Pesanan', 'Waktu', 'Pelanggan', 'WhatsApp', 'Kanal', 'Metode Bayar', 'Status', 'Total Kotor', 'Komisi', 'Pendapatan Bersih'], true);
        foreach ($report['valid_orders'] as $order) {
            $xml .= $this->row([
                $order->order_number,
                $order->ordered_at->format('d/m/Y H:i'),
                $order->customer_name,
                $order->customer_whatsapp,
                $order->channelEnum()->label(),
                $order->paymentMethodEnum()->label(),
                $order->statusEnum()->label(),
                (float) $order->total_amount,
                (float) $order->commission_amount,
                (float) $order->net_revenue,
            ]);
        }
        $xml .= "</Table></Worksheet>\n";

        unset($esc);
        $xml .= "</Workbook>\n";

        return $xml;
    }

    /**
     * @param  array<int, string|int|float>  $cells
     */
    private function row(array $cells, bool $isHeader = false): string
    {
        $style = $isHeader ? ' ss:StyleID="Header"' : '';
        $out = "<Row>\n";
        foreach ($cells as $cell) {
            if (is_int($cell) || is_float($cell)) {
                $cellStyle = $isHeader ? ' ss:StyleID="Header"' : ' ss:StyleID="Currency"';
                $out .= "<Cell{$cellStyle}><Data ss:Type=\"Number\">{$cell}</Data></Cell>\n";
            } else {
                $escaped = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $out .= "<Cell{$style}><Data ss:Type=\"String\">{$escaped}</Data></Cell>\n";
            }
        }
        $out .= "</Row>\n";

        return $out;
    }
}
