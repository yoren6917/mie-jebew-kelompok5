@extends('layouts.admin')

@section('title', 'Laporan & Analisis Penjualan')
@section('page_title', 'Laporan & Analisis Penjualan')
@section('page_subtitle', 'Periode: ' . $range['label'] . ' (' . $range['start']->format('d M Y') . ' - ' . $range['end']->format('d M Y') . ')')

@section('content')
<!-- Controls & Export -->
<div class="bg-white rounded-2xl p-4 border border-[#8F1725]/10 shadow-xs mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        @foreach(['today' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan'] as $key => $label)
            <a href="{{ route('admin.reports.index', ['period' => $key]) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $range['period'] === $key ? 'brand-gradient text-white' : 'bg-[#F8F1E9] text-[#242124]' }}">
                {{ $label }}
            </a>
        @endforeach

        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-center gap-2 text-xs ml-2">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="start_date" value="{{ $range['start']->toDateString() }}" class="px-2.5 py-2 rounded-xl border border-[#242124]/15">
            <span>s/d</span>
            <input type="date" name="end_date" value="{{ $range['end']->toDateString() }}" class="px-2.5 py-2 rounded-xl border border-[#242124]/15">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#242124] text-white font-bold cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.excel', request()->only(['period', 'start_date', 'end_date'])) }}"
            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
            Export Excel (.xls)
        </a>
        <a href="{{ route('admin.reports.pdf', request()->only(['period', 'start_date', 'end_date'])) }}"
            class="px-4 py-2 rounded-xl bg-[#8F1725] hover:bg-[#C62836] text-white text-xs font-bold transition">
            Export PDF
        </a>
    </div>
</div>

<!-- Metrics Summary -->
<div class="grid grid-cols-2 lg:grid-cols-6 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-4 border border-[#8F1725]/10">
        <p class="text-xs text-[#242124]/60 font-semibold">Transaksi Lunas</p>
        <p class="text-xl font-extrabold mt-1">{{ $report['total_orders'] }}</p>
        @if(($report['pending_orders_count'] ?? 0) > 0)
            <p class="text-[11px] text-amber-700 mt-0.5">+ {{ $report['pending_orders_count'] }} pending</p>
        @endif
    </div>
    <div class="bg-white rounded-2xl p-4 border border-[#8F1725]/10">
        <p class="text-xs text-[#242124]/60 font-semibold">Pendapatan Kotor</p>
        <p class="text-lg font-extrabold mt-1">Rp {{ number_format($report['gross_sales'], 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-rose-200">
        <p class="text-xs text-rose-700 font-semibold">Total Komisi</p>
        <p class="text-lg font-extrabold text-rose-700 mt-1">Rp {{ number_format($report['total_commission'], 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-emerald-200">
        <p class="text-xs text-emerald-700 font-semibold">Pendapatan Bersih</p>
        <p class="text-lg font-extrabold text-emerald-700 mt-1">Rp {{ number_format($report['net_revenue'], 0, ',', '.') }}</p>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-amber-200">
        <p class="text-xs text-amber-800 font-semibold">Pengeluaran</p>
        <p class="text-lg font-extrabold text-amber-800 mt-1">Rp {{ number_format($report['total_expenses'], 0, ',', '.') }}</p>
    </div>
    <div class="brand-gradient rounded-2xl p-4 text-white">
        <p class="text-xs text-white/80 font-semibold">Keuntungan</p>
        <p class="text-lg font-extrabold mt-1">Rp {{ number_format($report['net_profit'], 0, ',', '.') }}</p>
    </div>
</div>

<!-- Highlight Insights -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10">
        <p class="text-xs font-bold uppercase text-[#C62836]">Kanal Penjualan Terbaik</p>
        <p class="text-xl font-extrabold text-[#242124] mt-1">{{ $report['best_channel']['label'] ?? '-' }}</p>
        <p class="text-xs text-[#242124]/65 mt-1">
            {{ $report['best_channel']['orders_count'] ?? 0 }} transaksi &bull; Rp {{ number_format($report['best_channel']['gross'] ?? 0, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10">
        <p class="text-xs font-bold uppercase text-[#C62836]">Jam Paling Ramai</p>
        <p class="text-xl font-extrabold text-[#242124] mt-1">
            {{ ($report['busiest_hour']['orders_count'] ?? 0) > 0 ? $report['busiest_hour']['hour'] . ' WIB' : 'Belum ada data' }}
        </p>
        <p class="text-xs text-[#242124]/65 mt-1">{{ $report['busiest_hour']['orders_count'] ?? 0 }} pesanan tercatat di jam ini</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10">
        <p class="text-xs font-bold uppercase text-[#C62836]">Menu Paling Laris</p>
        @php $topFirst = $report['top_products']->first(); @endphp
        <p class="text-xl font-extrabold text-[#242124] mt-1">{{ $topFirst->product_name ?? 'Belum ada data' }}</p>
        <p class="text-xs text-[#242124]/65 mt-1">{{ $topFirst ? $topFirst->total_qty . ' porsi terjual' : '-' }}</p>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10">
        <h2 class="font-extrabold text-[#242124] mb-4">Tren Pendapatan Bersih vs Pengeluaran</h2>
        <div class="h-72"><canvas id="reportTrendChart"></canvas></div>
    </div>

    <div class="bg-white rounded-2xl p-6 border border-[#8F1725]/10">
        <h2 class="font-extrabold text-[#242124] mb-4">Distribusi Jam Ramai Pemesanan</h2>
        <div class="h-72"><canvas id="peakHoursChart"></canvas></div>
    </div>
</div>

<!-- Top Products Table -->
<div class="bg-white rounded-2xl border border-[#8F1725]/10 overflow-hidden">
    <div class="px-6 py-4 border-b border-[#242124]/10">
        <h2 class="font-extrabold text-[#242124]">Peringkat Penjualan Menu</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F8F1E9]/70 text-xs uppercase font-bold text-[#242124]/70">
                <tr>
                    <th class="px-5 py-3">Peringkat</th>
                    <th class="px-5 py-3">Nama Menu</th>
                    <th class="px-5 py-3 text-right">Qty Terjual</th>
                    <th class="px-5 py-3 text-right">Total Nilai Penjualan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#242124]/10">
                @forelse($report['top_products'] as $idx => $item)
                    <tr>
                        <td class="px-5 py-3 font-bold">#{{ $idx + 1 }}</td>
                        <td class="px-5 py-3 font-bold">{{ $item->product_name }}</td>
                        <td class="px-5 py-3 text-right font-extrabold text-[#8F1725]">{{ $item->total_qty }}</td>
                        <td class="px-5 py-3 text-right font-bold">Rp {{ number_format((float) $item->total_sales, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-[#242124]/60">Belum ada penjualan menu pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.Chart === 'undefined') return;
    const series = @json($report['chart_series']);
    const peakHours = @json($report['peak_hours']);

    new window.Chart(document.getElementById('reportTrendChart'), {
        type: 'bar',
        data: {
            labels: series.labels,
            datasets: [
                { label: 'Pendapatan Bersih', data: series.net, backgroundColor: '#8F1725', borderRadius: 6 },
                { label: 'Pengeluaran', data: series.expenses, backgroundColor: '#F59E0B', borderRadius: 6 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });

    new window.Chart(document.getElementById('peakHoursChart'), {
        type: 'bar',
        data: {
            labels: peakHours.map(h => h.hour),
            datasets: [{
                label: 'Jumlah Pesanan',
                data: peakHours.map(h => h.orders_count),
                backgroundColor: '#C62836',
                borderRadius: 4
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endpush
@endsection
