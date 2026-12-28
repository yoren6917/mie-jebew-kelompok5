<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $order->order_number }}</title>
    <style>
        body { font-family: 'Courier New', monospace; width: 300px; margin: 0 auto; padding: 16px; color: #111; font-size: 12px; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #333; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 0; vertical-align: top; }
        .right { text-align: right; }
        .no-print { margin-bottom: 12px; text-align: center; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#8F1725;color:#fff;border:none;border-radius:6px;cursor:pointer;font-weight:bold;">Cetak Nota</button>
    </div>

    <div class="center">
        <div class="bold" style="font-size:15px;">{{ \App\Models\BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot') }}</div>
        @if($addr = \App\Models\BusinessSetting::getValue('address'))
            <div>{{ $addr }}</div>
        @endif
        @if($wa = \App\Models\BusinessSetting::getValue('whatsapp_number'))
            <div>WA: {{ $wa }}</div>
        @endif
    </div>

    <div class="line"></div>
    <div>No: <span class="bold">{{ $order->order_number }}</span></div>
    <div>Tgl: {{ $order->ordered_at->format('d/m/Y H:i') }}</div>
    <div>Kanal: {{ $order->channelEnum()->label() }}</div>
    <div>Pelanggan: {{ $order->customer_name }}</div>
    <div>WA: {{ $order->customer_whatsapp }}</div>
    <div class="line"></div>

    <table>
        @foreach($order->items as $item)
            <tr>
                <td colspan="2" class="bold">{{ $item->product_name }}</td>
            </tr>
            <tr>
                <td>{{ $item->quantity }} x {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                <td class="right">{{ number_format((float) $item->line_total, 0, ',', '.') }}</td>
            </tr>
            @if($item->notes)
                <tr><td colspan="2" style="font-size:11px;">* {{ $item->notes }}</td></tr>
            @endif
        @endforeach
    </table>

    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">{{ number_format((float) $order->subtotal, 0, ',', '.') }}</td></tr>
        @if((float) $order->delivery_fee > 0)
            <tr><td>Ongkir</td><td class="right">{{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</td></tr>
        @endif
        @if((float) $order->additional_fee > 0)
            <tr><td>Biaya Tambahan</td><td class="right">{{ number_format((float) $order->additional_fee, 0, ',', '.') }}</td></tr>
        @endif
        @if((float) $order->discount_amount > 0)
            <tr><td>Diskon</td><td class="right">-{{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td></tr>
        @endif
        <tr class="bold" style="font-size:14px;"><td>TOTAL</td><td class="right">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td></tr>
        <tr><td>Bayar</td><td class="right">{{ $order->paymentMethodEnum()->label() }} ({{ strtoupper($order->payment_status) }})</td></tr>
    </table>
    <div class="line"></div>
    <div class="center">Terima kasih sudah memesan!</div>
<script src="https://mcp.figma.com/mcp/html-to-design/capture.js" async></script>
</body>
</html>
