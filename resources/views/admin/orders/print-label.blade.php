<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label Pengiriman {{ $order->order_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; color: #242124; }
        .label-box { max-width: 480px; margin: 0 auto; border: 2px solid #8F1725; border-radius: 12px; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px dashed #ccc; padding-bottom: 10px; margin-bottom: 12px; }
        .brand { font-weight: 800; font-size: 16px; color: #8F1725; }
        .badge { background: #8F1725; color: #fff; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: bold; }
        .section { margin-bottom: 12px; font-size: 13px; }
        .items { background: #F8F1E9; padding: 10px 14px; border-radius: 8px; font-size: 12px; }
        .no-print { text-align: center; margin-bottom: 14px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 18px;background:#8F1725;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:bold;">Cetak Label Pengiriman</button>
    </div>

    <div class="label-box">
        <div class="header">
            <div class="brand">{{ \App\Models\BusinessSetting::getValue('business_name', 'Mie Jebew Aulia Subkot') }}</div>
            <div class="badge">{{ $order->channelEnum()->label() }}</div>
        </div>

        <div class="section">
            <strong>No. Pesanan:</strong> {{ $order->order_number }}<br>
            <strong>Tanggal:</strong> {{ $order->ordered_at->format('d/m/Y H:i') }} WIB<br>
            <strong>Metode:</strong> {{ $order->fulfillmentLabel() }}
        </div>

        <div class="section">
            <strong>Penerima:</strong> {{ $order->customer_name }} ({{ $order->customer_whatsapp }})<br>
            <strong>Alamat Tujuan:</strong><br>
            {{ $order->delivery_address ?: 'Ambil langsung di outlet' }}
        </div>

        <div class="section items">
            <strong>Isi Paket:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;">
                @foreach($order->items as $item)
                    <li><strong>{{ $item->quantity }}x</strong> {{ $item->product_name }} @if($item->notes) <em>({{ $item->notes }})</em> @endif</li>
                @endforeach
            </ul>
            @if($order->customer_notes)
                <p style="margin-top:8px;"><strong>Catatan Pesanan:</strong> {{ $order->customer_notes }}</p>
            @endif
        </div>

        <div class="section" style="margin-bottom:0;display:flex;justify-content:space-between;font-weight:bold;">
            <span>Pembayaran: {{ $order->paymentMethodEnum()->label() }}</span>
            <span>{{ $order->payment_status === 'paid' ? 'LUNAS' : 'TAGIHAN: Rp '.number_format((float) $order->total_amount, 0, ',', '.') }}</span>
        </div>
    </div>
<script src="https://mcp.figma.com/mcp/html-to-design/capture.js" async></script>
</body>
</html>
