<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\AnalyticsService;
use App\Services\ExcelExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly ExcelExportService $excelExporter
    ) {}

    public function index(Request $request): View
    {
        $period = (string) $request->string('period', 'month');
        $range = $this->analytics->resolveDateRange(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $report = $this->analytics->summaryForRange($range['start'], $range['end']);

        return view('admin.reports.index', [
            'range' => $range,
            'report' => $report,
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $period = (string) $request->string('period', 'month');
        $range = $this->analytics->resolveDateRange(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $report = $this->analytics->summaryForRange($range['start'], $range['end']);

        return $this->excelExporter->downloadSalesReport($report, $range['start'], $range['end']);
    }

    public function exportPdf(Request $request): Response
    {
        $period = (string) $request->string('period', 'month');
        $range = $this->analytics->resolveDateRange(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $report = $this->analytics->summaryForRange($range['start'], $range['end']);
        $businessName = BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot');

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'range' => $range,
            'report' => $report,
            'businessName' => $businessName,
        ])->setPaper('a4', 'portrait');

        $filename = 'laporan-penjualan-mie-jebew-'.$range['start']->format('Ymd').'-'.$range['end']->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }
}
