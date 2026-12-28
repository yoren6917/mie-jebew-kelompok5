<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $period = (string) $request->string('period', 'today');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $range = $this->analytics->resolveDateRange($period, $startDate, $endDate);
        $metrics = $this->analytics->summaryForRange($range['start'], $range['end']);

        $recentOrders = Order::query()
            ->with('items')
            ->whereBetween('ordered_at', [$range['start'], $range['end']])
            ->orderByDesc('ordered_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'range' => $range,
            'metrics' => $metrics,
            'recentOrders' => $recentOrders,
        ]);
    }
}
