<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $order->order_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #242124;
            margin: 0;
            padding: 18px;
        }
        .header {
            border-bottom: 2px solid #8F1725;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #8F1725;
            margin: 0 0 3px;
        }
        .sub {
            font-size: 10px;
            color: #555;
            margin: 0;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            text-align: right;
            color: #242124;
        }
        .order-no {
            font-size: 12px;
            font-weight: bold;
            color: #8F1725;
            text-align: right;
            margin-top: 2px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 10px;
        }
        .items-table {
            margin-top: 12px;
        }
        .items-table th {
            background: #8F1725;
            color: #fff;
            text-align: left;
            padding: 6px 8px;
            font-size: 10px;
        }
        .items-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e0dc;
            vertical-align: top;
        }
        .right {
            text-align: right;
        }
        .center {
            text-align: center;
        }
        .note {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
        }
        .summary-table {
            margin-top: 10px;
        }
        .summary-table td {
            padding: 3px 8px;
            font-size: 10px;
        }
        .total-row td {
            border-top: 1.5px solid #8F1725;
            padding-top: 6px;
            font-size: 12px;
            font-weight: bold;
            color: #8F1725;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            background: #F8F1E9;
            color: #8F1725;
            border: 1px solid #8F1725;
        }
        .footer {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px dashed #bbb;
            text-align: center;
            font-size: 10px;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: top;">
                    <div class="brand">{{ $businessName }}</div>
                    @if(!empty($businessAddress))
                        <p class="sub">{{ $businessAddress }}</p>
                    @endif
                    @if(!empty($businessWhatsapp))
                        <p class="sub">WhatsApp: {{ $businessWhatsapp }}</p>
                    @endif
                </td>
                <td style="width: 40%; vertical-align: top;">
                    <div class="doc-title">NOTA PESANAN</div>
                    <div class="order-no">{{ $order->order_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 55%;">
                <strong>Pelanggan:</strong> {{ $order->customer_name }}<br>
                <strong>Metode:</strong> {{ $order->fulfillmentLabel() }}<br>
                <strong>Kanal:</strong> {{ $order->channelEnum()->label() }}
            </td>
            <td style="width: 45%; text-align: right;">
                <strong>Waktu:</strong> {{ $order->ordered_at->format('d/m/Y H:i') }} WIB<br>
                <strong>Status:</strong> <span class="badge">{{ $order->statusEnum()->label() }}</span><br>
                <strong>Pembayaran:</strong> {{ $order->paymentMethodEnum()->label() }} ({{ strtoupper($order->payment_status) }})
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Menu</th>
                <th class="center" style="width: 40px;">Qty</th>
                <th class="right" style="width: 75px;">Harga</th>
                <th class="right" style="width: 85px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->notes)
                            <div class="note">Catatan: {{ $item->notes }}</div>
                        @endif
                    </td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format((float) $item->line_total, 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($order->customer_notes)
        <p class="note" style="margin-top: 8px;"><strong>Catatan Pesanan:</strong> {{ $order->customer_notes }}</p>
    @endif

    <table class="summary-table">
        <tr>
            <td style="width: 65%;"></td>
            <td>Subtotal Menu</td>
            <td class="right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td>
        </tr>
        @if((float) $order->delivery_fee > 0)
            <tr>
                <td></td>
                <td>Biaya Pengiriman</td>
                <td class="right">Rp {{ number_format((float) $order->delivery_fee, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if((float) $order->additional_fee > 0)
            <tr>
                <td></td>
                <td>Biaya Tambahan</td>
                <td class="right">Rp {{ number_format((float) $order->additional_fee, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if((float) $order->discount_amount > 0)
            <tr>
                <td></td>
                <td>Diskon</td>
                <td class="right">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr class="total-row">
            <td></td>
            <td>TOTAL</td>
            <td class="right">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer">
        Terima kasih sudah memesan di {{ $businessName }}!<br>
        Simpan nota ini sebagai bukti pemesanan yang sah.
    </div>
</body>
</html>
