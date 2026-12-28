<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Resolve start & end Carbon bounds from preset filter.
     *
     * @return array{period: string, start: Carbon, end: Carbon, label: string}
     */
    public function resolveDateRange(string $period = 'today', ?string $startDate = null, ?string $endDate = null): array
    {
        $now = now();

        return match ($period) {
            'week' => [
                'period' => 'week',
                'start' => $now->copy()->startOfWeek(),
                'end' => $now->copy()->endOfWeek(),
                'label' => 'Minggu Ini',
            ],
            'month' => [
                'period' => 'month',
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Bulan Ini',
            ],
            'custom' => [
                'period' => 'custom',
                'start' => $startDate ? Carbon::parse($startDate)->startOfDay() : $now->copy()->startOfMonth(),
                'end' => $endDate ? Carbon::parse($endDate)->endOfDay() : $now->copy()->endOfDay(),
                'label' => 'Rentang Khusus',
            ],
            default => [
                'period' => 'today',
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'label' => 'Hari Ini',
            ],
        };
    }

    /**
     * Build comprehensive actual-database metrics for Dashboard, Finance, and Reports.
     *
     * @return array<string, mixed>
     */
    public function summaryForRange(Carbon $start, Carbon $end): array
    {
        $nonCancelledQuery = Order::query()
            ->whereBetween('ordered_at', [$start, $end])
            ->where('status', '!=', OrderStatus::Dibatalkan->value);

        // Only orders that are paid (or completed) count as realized financial revenue.
        $validOrders = (clone $nonCancelledQuery)
            ->where(function ($query): void {
                $query->where('payment_status', 'paid')
                    ->orWhere('status', OrderStatus::Selesai->value);
            })
            ->orderBy('ordered_at')
            ->get();

        $pendingOrders = (clone $nonCancelledQuery)
            ->where('payment_status', '!=', 'paid')
            ->where('status', '!=', OrderStatus::Selesai->value)
            ->get();

        $allOrdersCount = Order::query()
            ->whereBetween('ordered_at', [$start, $end])
            ->count();

        $cancelledCount = Order::query()
            ->whereBetween('ordered_at', [$start, $end])
            ->where('status', OrderStatus::Dibatalkan->value)
            ->count();

        $expenses = Expense::query()
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->orderByDesc('expense_date')
            ->get();

        $grossSales = (float) $validOrders->sum('total_amount');
        $subtotalSales = (float) $validOrders->sum('subtotal');
        $totalDeliveryFees = (float) $validOrders->sum('delivery_fee');
        $totalAdditionalFees = (float) $validOrders->sum('additional_fee');
        $totalDiscounts = (float) $validOrders->sum('discount_amount');
        $totalCommission = (float) $validOrders->sum('commission_amount');
        $netRevenue = (float) $validOrders->sum('net_revenue');
        $totalExpenses = (float) $expenses->sum('amount');
        $netProfit = $netRevenue - $totalExpenses;

        $pendingSales = (float) $pendingOrders->sum('total_amount');
        $pendingOrdersCount = $pendingOrders->count();

        // Today specific operational & financial snapshot
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $todayNonCancelled = Order::query()
            ->whereBetween('ordered_at', [$todayStart, $todayEnd])
            ->where('status', '!=', OrderStatus::Dibatalkan->value)
            ->get();

        $todayPaid = $todayNonCancelled->filter(
            fn (Order $o): bool => $o->payment_status === 'paid' || $o->status === OrderStatus::Selesai->value
        );

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->whereBetween('ordered_at', [$start, $end])
            ->groupBy('status')
            ->pluck('total', 'status');

        $newCount = (int) ($statusCounts[OrderStatus::BaruMasuk->value] ?? 0);
        $processingCount = (int) (
            ($statusCounts[OrderStatus::SedangDisiapkan->value] ?? 0)
            + ($statusCounts[OrderStatus::SiapDiambilDriver->value] ?? 0)
            + ($statusCounts[OrderStatus::DalamPengiriman->value] ?? 0)
        );
        $completedCount = (int) ($statusCounts[OrderStatus::Selesai->value] ?? 0);

        // Channel breakdown (internal channels + any historical channel with orders)
        $channelBreakdown = collect(OrderChannel::cases())->map(function (OrderChannel $channel) use ($validOrders): array {
            $subset = $validOrders->where('channel', $channel->value);

            return [
                'channel' => $channel->value,
                'label' => $channel->label(),
                'orders_count' => $subset->count(),
                'gross' => (float) $subset->sum('total_amount'),
                'commission' => (float) $subset->sum('commission_amount'),
                'net' => (float) $subset->sum('net_revenue'),
            ];
        })->filter(function (array $row): bool {
            return in_array($row['channel'], [OrderChannel::Website->value, OrderChannel::Direct->value], true)
                || $row['orders_count'] > 0;
        })->values();

        // Payment method breakdown
        $paymentBreakdown = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($validOrders): array {
            $subset = $validOrders->where('payment_method', $method->value);

            return [
                'method' => $method->value,
                'label' => $method->label(),
                'orders_count' => $subset->count(),
                'gross' => (float) $subset->sum('total_amount'),
                'net' => (float) $subset->sum('net_revenue'),
            ];
        })->values();

        // Top-selling menus from actual paid/completed order_items
        $topProducts = OrderItem::query()
            ->select(
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.line_total) as total_sales')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.ordered_at', [$start, $end])
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->where(function ($query): void {
                $query->where('orders.payment_status', 'paid')
                    ->orWhere('orders.status', OrderStatus::Selesai->value);
            })
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        // Sales chart series (hourly when <= 1 day, daily otherwise)
        $isSingleDay = $start->isSameDay($end);
        $chartSeries = $this->buildTrendSeries($validOrders, $expenses, $start, $end, $isSingleDay);

        // Peak hours 00..23
        $hourlyBuckets = array_fill(0, 24, 0);
        foreach ($validOrders as $order) {
            if ($order->ordered_at !== null) {
                $hour = (int) $order->ordered_at->format('G');
                $hourlyBuckets[$hour]++;
            }
        }

        $peakHours = collect($hourlyBuckets)->map(fn (int $count, int $hour): array => [
            'hour' => sprintf('%02d:00', $hour),
            'orders_count' => $count,
        ])->values();

        $busiestHour = $peakHours->sortByDesc('orders_count')->first();
        $bestChannel = $channelBreakdown->sortByDesc('gross')->first();

        return [
            'today_sales' => (float) $todayPaid->sum('total_amount'),
            'today_paid_orders_count' => $todayPaid->count(),
            'today_orders_count' => $todayNonCancelled->count(),
            'total_orders' => $validOrders->count(),
            'pending_orders_count' => $pendingOrdersCount,
            'pending_sales' => $pendingSales,
            'all_orders_count' => $allOrdersCount,
            'cancelled_count' => $cancelledCount,
            'new_count' => $newCount,
            'processing_count' => $processingCount,
            'completed_count' => $completedCount,
            'gross_sales' => $grossSales,
            'subtotal_sales' => $subtotalSales,
            'total_delivery_fees' => $totalDeliveryFees,
            'total_additional_fees' => $totalAdditionalFees,
            'total_discounts' => $totalDiscounts,
            'total_commission' => $totalCommission,
            'net_revenue' => $netRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'channel_breakdown' => $channelBreakdown,
            'payment_breakdown' => $paymentBreakdown,
            'top_products' => $topProducts,
            'chart_series' => $chartSeries,
            'peak_hours' => $peakHours,
            'busiest_hour' => $busiestHour,
            'best_channel' => $bestChannel,
            'expenses' => $expenses,
            'valid_orders' => $validOrders,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  Collection<int, Expense>  $expenses
     * @return array{labels: array<int, string>, gross: array<int, float>, net: array<int, float>, expenses: array<int, float>, orders: array<int, int>}
     */
    private function buildTrendSeries(Collection $orders, Collection $expenses, Carbon $start, Carbon $end, bool $hourly): array
    {
        $labels = [];
        $gross = [];
        $net = [];
        $expenseSeries = [];
        $orderCounts = [];

        if ($hourly) {
            $groupedOrders = $orders->groupBy(fn (Order $o) => $o->ordered_at->format('H'));
            $dayExpenses = (float) $expenses->sum('amount');

            for ($h = 0; $h < 24; $h++) {
                $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
                $bucket = $groupedOrders->get($key, collect());
                $labels[] = "{$key}:00";
                $gross[] = (float) $bucket->sum('total_amount');
                $net[] = (float) $bucket->sum('net_revenue');
                $orderCounts[] = $bucket->count();
                $expenseSeries[] = $h === 0 ? $dayExpenses : 0.0;
            }
        } else {
            $groupedOrders = $orders->groupBy(fn (Order $o) => $o->ordered_at->toDateString());
            $groupedExpenses = $expenses->groupBy(fn (Expense $e) => $e->expense_date->toDateString());

            foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $day) {
                $dateKey = $day->toDateString();
                $bucket = $groupedOrders->get($dateKey, collect());
                $expBucket = $groupedExpenses->get($dateKey, collect());

                $labels[] = $day->translatedFormat('d M');
                $gross[] = (float) $bucket->sum('total_amount');
                $net[] = (float) $bucket->sum('net_revenue');
                $expenseSeries[] = (float) $expBucket->sum('amount');
                $orderCounts[] = $bucket->count();
            }
        }

        return [
            'labels' => $labels,
            'gross' => $gross,
            'net' => $net,
            'expenses' => $expenseSeries,
            'orders' => $orderCounts,
        ];
    }
}
