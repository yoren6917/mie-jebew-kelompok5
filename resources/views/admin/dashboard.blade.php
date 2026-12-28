@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Analitik & Operasional')
@section('page_subtitle', 'Periode aktif: ' . $range['label'] . ' (' . $range['start']->format('d M Y') . ' - ' . $range['end']->format('d M Y') . ')')

@section('content')
<!-- Filter Bar -->
<div class="bg-white rounded-2xl p-4 border border-[#8F1725]/10 shadow-xs mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        @foreach(['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini'] as $key => $label)
            <a href="{{ route('admin.dashboard', ['period' => $key]) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $range['period'] === $key ? 'brand-gradient text-white shadow-sm' : 'bg-[#F8F1E9] text-[#242124] hover:bg-[#8F1725]/10' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="hidden" name="period" value="custom">
        <input type="date" name="start_date" value="{{ $range['start']->toDateString() }}" class="px-3 py-2 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40">
        <span class="font-semibold text-[#242124]/60">s/d</span>
        <input type="date" name="end_date" value="{{ $range['end']->toDateString() }}" class="px-3 py-2 rounded-xl border border-[#242124]/15 bg-[#F8F1E9]/40">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#242124] text-white font-bold hover:bg-[#8F1725] transition cursor-pointer">Terapkan</button>
    </form>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs">
        <p class="text-xs font-semibold text-[#242124]/60">Penjualan Hari Ini (Lunas)</p>
        <p class="text-xl font-extrabold text-[#8F1725] mt-1">Rp {{ number_format($metrics['today_sales'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">{{ $metrics['today_paid_orders_count'] }} pesanan lunas hari ini</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs">
        <p class="text-xs font-semibold text-[#242124]/60">Pesanan Hari Ini</p>
        <p class="text-xl font-extrabold text-[#242124] mt-1">{{ $metrics['today_orders_count'] }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Lunas periode: {{ $metrics['total_orders'] }}@if(($metrics['pending_orders_count'] ?? 0) > 0) &bull; Pending: {{ $metrics['pending_orders_count'] }}@endif</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-xs">
        <p class="text-xs font-semibold text-amber-700">Pesanan Baru</p>
        <p class="text-xl font-extrabold text-amber-700 mt-1">{{ $metrics['new_count'] }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Menunggu diproses dapur</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-sky-200 shadow-xs">
        <p class="text-xs font-semibold text-sky-700">Sedang Diproses</p>
        <p class="text-xl font-extrabold text-sky-700 mt-1">{{ $metrics['processing_count'] }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Dapur &amp; kurir</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-xs">
        <p class="text-xs font-semibold text-emerald-700">Pesanan Selesai</p>
        <p class="text-xl font-extrabold text-emerald-700 mt-1">{{ $metrics['completed_count'] }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Dibatalkan: {{ $metrics['cancelled_count'] }}</p>
    </div>

    <div class="brand-gradient rounded-2xl p-5 text-white shadow-md">
        <p class="text-xs font-semibold text-white/80">Pendapatan Bersih ({{ $range['label'] }})</p>
        <p class="text-xl font-extrabold mt-1">Rp {{ number_format($metrics['net_revenue'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-white/80 mt-1">Setelah komisi Rp {{ number_format($metrics['total_commission'], 0, ',', '.') }}</p>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    <div class="lg:col-span-8 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-extrabold text-[#242124]">Grafik Penjualan Aktual</h2>
                <p class="text-xs text-[#242124]/60">Perbandingan penjualan kotor vs pendapatan bersih ({{ $range['label'] }})</p>
            </div>
        </div>
        <div class="h-72">
            <canvas id="salesTrendChart"></canvas>
        </div>
    </div>

    <div class="lg:col-span-4 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
        <h2 class="font-extrabold text-[#242124]">Menu Terlaris</h2>
        <p class="text-xs text-[#242124]/60 mb-4">Berdasarkan total porsi terjual</p>

        @if($metrics['top_products']->isEmpty())
            <div class="py-12 text-center text-sm text-[#242124]/55">
                Belum ada penjualan menu pada periode ini.
            </div>
        @else
            <div class="space-y-3">
                @foreach($metrics['top_products']->take(6) as $idx => $item)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-[#F8F1E9]/60">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-[#8F1725] text-white text-xs font-bold flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                            <div class="truncate">
                                <p class="text-xs font-bold text-[#242124] truncate">{{ $item->product_name }}</p>
                                <p class="text-[11px] text-[#242124]/60">Rp {{ number_format((float) $item->total_sales, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-[#C62836] shrink-0">{{ $item->total_qty }} pcs</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Recent Orders Table -->
<div class="bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-[#242124]/10 flex items-center justify-between">
        <div>
            <h2 class="font-extrabold text-[#242124]">Ringkasan Transaksi Terbaru</h2>
            <p class="text-xs text-[#242124]/60">10 pesanan terakhir pada periode terpilih</p>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-[#8F1725] hover:underline">Lihat Semua &rarr;</a>
    </div>

    @if($recentOrders->isEmpty())
        <div class="p-10 text-center text-sm text-[#242124]/60">
            Belum ada transaksi pada periode ini. Pesanan dari Website maupun POS akan muncul di sini secara otomatis.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F8F1E9]/70 text-xs uppercase text-[#242124]/70 font-bold">
                    <tr>
                        <th class="px-5 py-3">No. Pesanan</th>
                        <th class="px-5 py-3">Pelanggan</th>
                        <th class="px-5 py-3">Kanal</th>
                        <th class="px-5 py-3">Total Kotor</th>
                        <th class="px-5 py-3">Pendapatan Bersih</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#242124]/10">
                    @foreach($recentOrders as $order)
                        <tr class="hover:bg-[#F8F1E9]/30">
                            <td class="px-5 py-3 font-mono font-bold text-[#8F1725]">
                                <a href="{{ route('admin.orders.show', $order) }}" class="hover:underline">{{ $order->order_number }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-semibold">{{ $order->customer_name }}</p>
                                <p class="text-xs text-[#242124]/55">{{ $order->customer_whatsapp }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $order->channelEnum()->badgeClasses() }}">{{ $order->channelEnum()->label() }}</span>
                            </td>
                            <td class="px-5 py-3 font-semibold">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 font-bold text-emerald-700">Rp {{ number_format((float) $order->net_revenue, 0, ',', '.') }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border {{ $order->statusEnum()->badgeClasses() }}">{{ $order->statusEnum()->label() }}</span>
                            </td>
                            <td class="px-5 py-3 text-xs text-[#242124]/65">{{ $order->ordered_at->format('d/m H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('salesTrendChart');
    if (!ctx || typeof window.Chart === 'undefined') return;

    const series = @json($metrics['chart_series']);
    new window.Chart(ctx, {
        type: 'line',
        data: {
            labels: series.labels,
            datasets: [
                {
                    label: 'Penjualan Kotor (Rp)',
                    data: series.gross,
                    borderColor: '#C62836',
                    backgroundColor: 'rgba(198, 40, 54, 0.12)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5
                },
                {
                    label: 'Pendapatan Bersih (Rp)',
                    data: series.net,
                    borderColor: '#8F1725',
                    backgroundColor: 'rgba(143, 23, 37, 0.04)',
                    borderDash: [5, 5],
                    tension: 0.35,
                    borderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val)
                    }
                }
            }
        }
    });
});
</script>
@endpush
@endsection
