<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan - {{ $businessName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #242124; }
        h1 { color: #8F1725; margin-bottom: 4px; font-size: 18px; }
        .meta { color: #555; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th { background: #8F1725; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; }
        td { border-bottom: 1px solid #ddd; padding: 6px 8px; }
        .right { text-align: right; }
        .section-title { font-weight: bold; color: #8F1725; margin: 14px 0 6px; font-size: 13px; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan &amp; Keuangan — {{ $businessName }}</h1>
    <div class="meta">
        Periode: {{ $range['start']->format('d M Y') }} s/d {{ $range['end']->format('d M Y') }} ({{ $range['label'] }}) &bull;
        Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </div>

    <div class="section-title">Ringkasan Keuangan</div>
    <table>
        <tr><td>Total Transaksi Valid</td><td class="right"><strong>{{ $report['total_orders'] }} pesanan</strong></td></tr>
        <tr><td>Penjualan Kotor</td><td class="right">Rp {{ number_format($report['gross_sales'], 0, ',', '.') }}</td></tr>
        <tr><td>Komisi Platform</td><td class="right">- Rp {{ number_format($report['total_commission'], 0, ',', '.') }}</td></tr>
        <tr><td>Pendapatan Bersih</td><td class="right"><strong>Rp {{ number_format($report['net_revenue'], 0, ',', '.') }}</strong></td></tr>
        <tr><td>Pengeluaran Operasional</td><td class="right">- Rp {{ number_format($report['total_expenses'], 0, ',', '.') }}</td></tr>
        <tr><td><strong>Keuntungan Bersih</strong></td><td class="right"><strong>Rp {{ number_format($report['net_profit'], 0, ',', '.') }}</strong></td></tr>
    </table>

    <div class="section-title">Performa per Kanal</div>
    <table>
        <thead>
            <tr>
                <th>Kanal</th>
                <th class="right">Order</th>
                <th class="right">Kotor</th>
                <th class="right">Komisi</th>
                <th class="right">Pendapatan Bersih</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['channel_breakdown'] as $ch)
                <tr>
                    <td>{{ $ch['label'] }}</td>
                    <td class="right">{{ $ch['orders_count'] }}</td>
                    <td class="right">Rp {{ number_format($ch['gross'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($ch['commission'], 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($ch['net'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Menu Paling Laris</div>
    <table>
        <thead>
            <tr><th>Menu</th><th class="right">Qty</th><th class="right">Penjualan</th></tr>
        </thead>
        <tbody>
            @forelse($report['top_products'] as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">{{ $item->total_qty }}</td>
                    <td class="right">Rp {{ number_format((float) $item->total_sales, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada data penjualan menu.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
