@extends('layouts.admin')

@section('title', 'Keuangan & Komisi Platform')
@section('page_title', 'Keuangan, Komisi Platform & Pengeluaran')
@section('page_subtitle', 'Periode: ' . $range['label'] . ' (' . $range['start']->format('d M Y') . ' - ' . $range['end']->format('d M Y') . ')')

@section('content')
<!-- Period Filter -->
<div class="bg-white rounded-2xl p-4 border border-[#8F1725]/10 shadow-xs mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap gap-2">
        @foreach(['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini'] as $key => $label)
            <a href="{{ route('admin.finance.index', ['period' => $key]) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $range['period'] === $key ? 'brand-gradient text-white' : 'bg-[#F8F1E9] text-[#242124]' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('admin.finance.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="hidden" name="period" value="custom">
        <input type="date" name="start_date" value="{{ $range['start']->toDateString() }}" class="px-3 py-2 rounded-xl border border-[#242124]/15">
        <span>s/d</span>
        <input type="date" name="end_date" value="{{ $range['end']->toDateString() }}" class="px-3 py-2 rounded-xl border border-[#242124]/15">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#242124] text-white font-bold cursor-pointer">Terapkan</button>
    </form>
</div>

<!-- Financial Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs">
        <p class="text-xs font-semibold text-[#242124]/60">Penjualan Kotor</p>
        <p class="text-lg font-extrabold text-[#242124] mt-1">Rp {{ number_format($metrics['gross_sales'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Subtotal + biaya tambahan</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-rose-200 shadow-xs">
        <p class="text-xs font-semibold text-rose-700">Komisi Platform</p>
        <p class="text-lg font-extrabold text-rose-700 mt-1">- Rp {{ number_format($metrics['total_commission'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Potongan GoFood/Grab/Shopee</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-[#8F1725]/10 shadow-xs">
        <p class="text-xs font-semibold text-[#242124]/60">Biaya Tambahan &amp; Ongkir</p>
        <p class="text-lg font-extrabold text-[#242124] mt-1">Rp {{ number_format($metrics['total_delivery_fees'] + $metrics['total_additional_fees'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Diskon: Rp {{ number_format($metrics['total_discounts'], 0, ',', '.') }}</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-xs">
        <p class="text-xs font-semibold text-emerald-700">Pendapatan Bersih</p>
        <p class="text-lg font-extrabold text-emerald-700 mt-1">Rp {{ number_format($metrics['net_revenue'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">Kotor - Komisi Platform</p>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-xs">
        <p class="text-xs font-semibold text-amber-800">Pengeluaran Operasional</p>
        <p class="text-lg font-extrabold text-amber-800 mt-1">- Rp {{ number_format($metrics['total_expenses'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-[#242124]/55 mt-1">{{ $metrics['expenses']->count() }} catatan biaya</p>
    </div>

    <div class="brand-gradient rounded-2xl p-5 text-white shadow-md">
        <p class="text-xs font-semibold text-white/80">Keuntungan Bersih</p>
        <p class="text-lg font-extrabold mt-1">Rp {{ number_format($metrics['net_profit'], 0, ',', '.') }}</p>
        <p class="text-[11px] text-white/80 mt-1">Pendapatan Bersih - Pengeluaran</p>
    </div>
</div>

<!-- Formula Note -->
<div class="mb-6 p-4 rounded-2xl bg-white border border-[#8F1725]/15 text-xs text-[#242124]/80">
    <strong>Rumus Perhitungan Transparan:</strong>
    <code>Komisi Platform = (Subtotal Menu &times; % Komisi Platform) + Biaya Tetap</code> &bull;
    <code>Pendapatan Bersih = Total Kotor - Komisi Platform</code> &bull;
    <code>Keuntungan = Pendapatan Bersih - Pengeluaran Operasional</code>.
    Pesanan GoFood/GrabFood/ShopeeFood tidak langsung dianggap uang bersih sebelum potongan komisi diperhitungkan.
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    <!-- Channel Breakdown -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-[#242124]/10">
            <h2 class="font-extrabold text-[#242124]">Rincian Pendapatan &amp; Komisi per Kanal</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F8F1E9]/70 text-xs uppercase text-[#242124]/70 font-bold">
                    <tr>
                        <th class="px-4 py-3">Kanal</th>
                        <th class="px-4 py-3 text-right">Order</th>
                        <th class="px-4 py-3 text-right">Kotor</th>
                        <th class="px-4 py-3 text-right">Komisi</th>
                        <th class="px-4 py-3 text-right">Bersih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#242124]/10">
                    @foreach($metrics['channel_breakdown'] as $ch)
                        <tr>
                            <td class="px-4 py-3 font-bold">{{ $ch['label'] }}</td>
                            <td class="px-4 py-3 text-right">{{ $ch['orders_count'] }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($ch['gross'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">- Rp {{ number_format($ch['commission'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-extrabold text-emerald-700">Rp {{ number_format($ch['net'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Method Split -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-[#8F1725]/10 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-[#242124]/10">
            <h2 class="font-extrabold text-[#242124]">Pemisahan Metode Pembayaran</h2>
        </div>
        <div class="p-5 space-y-3">
            @foreach($metrics['payment_breakdown'] as $pm)
                <div class="p-3.5 rounded-xl bg-[#F8F1E9]/60 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-sm text-[#242124]">{{ $pm['label'] }}</p>
                        <p class="text-xs text-[#242124]/60">{{ $pm['orders_count'] }} transaksi</p>
                    </div>
                    <div class="text-right">
                        <p class="font-extrabold text-sm text-[#8F1725]">Rp {{ number_format($pm['net'], 0, ',', '.') }}</p>
                        <p class="text-[11px] text-[#242124]/60">Kotor: Rp {{ number_format($pm['gross'], 0, ',', '.') }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Commission Settings (Owner) & Operational Expenses -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Expenses -->
    <div class="lg:col-span-7 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs space-y-5">
        <h2 class="font-extrabold text-[#242124]">Catat &amp; Daftar Pengeluaran Operasional</h2>

        <form method="POST" action="{{ route('admin.finance.expenses.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-[#F8F1E9]/60">
            @csrf
            <input type="text" name="title" required placeholder="Nama pengeluaran (contoh: Belanja Cabai & Ayam)" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
            <select name="category" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
                @foreach($expenseCategories as $slug => $label)
                    <option value="{{ $slug }}">{{ $label }}</option>
                @endforeach
            </select>
            <input type="number" name="amount" min="1" step="500" required placeholder="Nominal (Rp)" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm font-bold">
            <input type="date" name="expense_date" required value="{{ now()->toDateString() }}" class="px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
            <input type="text" name="notes" placeholder="Catatan tambahan (opsional)" class="sm:col-span-2 px-3.5 py-2.5 rounded-xl border border-[#242124]/15 bg-white text-sm">
            <button type="submit" class="sm:col-span-2 py-2.5 rounded-xl brand-gradient text-white font-bold text-sm cursor-pointer">
                + Simpan Pengeluaran
            </button>
        </form>

        <div class="divide-y divide-[#242124]/10">
            @forelse($metrics['expenses'] as $exp)
                <div class="py-3 flex items-center justify-between gap-4 text-sm">
                    <div>
                        <p class="font-bold text-[#242124]">{{ $exp->title }}</p>
                        <p class="text-xs text-[#242124]/60">{{ $expenseCategories[$exp->category] ?? $exp->category }} &bull; {{ $exp->expense_date->format('d M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-extrabold text-rose-700">Rp {{ number_format((float) $exp->amount, 0, ',', '.') }}</span>
                        <form method="POST" action="{{ route('admin.finance.expenses.destroy', $exp) }}" data-confirm="Hapus catatan pengeluaran ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#242124]/60 py-4 text-center">Belum ada pengeluaran tercatat pada periode ini.</p>
            @endforelse
        </div>
    </div>

    <!-- Platform Commission Config -->
    <div class="lg:col-span-5 bg-white rounded-2xl p-6 border border-[#8F1725]/10 shadow-xs">
        <h2 class="font-extrabold text-[#242124] mb-1">Pengaturan Komisi Platform</h2>
        <p class="text-xs text-[#242124]/60 mb-4">Hanya Owner yang dapat mengubah tarif komisi.</p>

        <form method="POST" action="{{ route('admin.finance.commissions.update') }}" class="space-y-3">
            @csrf
            @method('PUT')
            @foreach($platforms as $p)
                <div class="p-3.5 rounded-xl bg-[#F8F1E9]/60 grid grid-cols-12 gap-2 items-center">
                    <div class="col-span-5">
                        <p class="font-bold text-xs">{{ $p->display_name }}</p>
                    </div>
                    <div class="col-span-3">
                        <label class="block text-[10px] text-[#242124]/60">Komisi (%)</label>
                        <input type="number" step="0.1" min="0" max="100" name="commissions[{{ $p->id }}][commission_percentage]"
                            value="{{ $p->commission_percentage }}" {{ auth()->user()->isExactRole('owner') ? '' : 'disabled' }}
                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15 bg-white text-xs font-bold">
                    </div>
                    <div class="col-span-4">
                        <label class="block text-[10px] text-[#242124]/60">Biaya Tetap (Rp)</label>
                        <input type="number" step="100" min="0" name="commissions[{{ $p->id }}][fixed_fee]"
                            value="{{ $p->fixed_fee }}" {{ auth()->user()->isExactRole('owner') ? '' : 'disabled' }}
                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#242124]/15 bg-white text-xs font-bold">
                    </div>
                </div>
            @endforeach

            @if(auth()->user()->isExactRole('owner'))
                <button type="submit" class="w-full py-3 rounded-xl bg-[#242124] hover:bg-[#8F1725] text-white font-bold text-sm transition cursor-pointer">
                    Simpan Tarif Komisi
                </button>
            @endif
        </form>
    </div>
</div>
@endsection
