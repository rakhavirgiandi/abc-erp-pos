<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk - {{ $data['ref_number'] }}</title>
    <style>
    @php
        $paper = isset($paper_size) ? (int) $paper_size : (int) localSettings('printer.paper_size', 80);
        if (!in_array($paper, [58, 75, 80])) $paper = 80;

        // lebar area cetak (mm), sesuaikan dengan printer klien
        $printable = [58 => 48, 75 => 65, 80 => 72][$paper];
        $fs        = [58 => 9,  75 => 11, 80 => 12][$paper];
    @endphp

    @page { margin: 0; }
    * { margin: 0; padding: 0; }

    body {
        font-family: "Courier", monospace;
        font-weight: bold;
        color: #000;
        background: #fff;
        font-size: {{ $fs }}px;
        line-height: 1.35;
        margin: 0;
        padding: 0 0mm;
        width: {{ $printable }}mm; 
    }

    .receipt { margin: 0; padding-right: {{ localSettings('receipts.layouts.padding.right', 0) }}mm; padding-left: {{ localSettings('receipts.layouts.padding.left', 0) }}mm; padding-top: {{ localSettings('receipts.layouts.padding.top', 0) }}mm; padding-bottom: {{ localSettings('receipts.layouts.padding.bottom', 0) }}mm }

    .text-center { text-align: center; }
    .store-name  { font-size: {{ $fs + 2 }}px; }

    .line { border-bottom: 0.5mm dashed #000; margin: 1.5mm 0; height: 0; }

    table { width: 100%; border-collapse: collapse; table-layout: fixed;  }
    td { padding: 0.3mm 0; vertical-align: top; }
    table tr:first-child td { padding-top: 2mm; }

    .meta td.k { width: 25%; }

    .items thead td { border-bottom: 2px dashed #000; padding: 2mm 0;  }
    .items .c-qty   { width: 26%; text-align: left; }
    .items .c-price { width: 23%; text-align: right; }
    .items .c-disc  { width: 21%; text-align: right; }
    .items .c-total { width: 30%; text-align: right; }
    .items .note td { padding-left: 3mm; }

    .summary .s-label { text-align: left; }
    .summary .s-value { text-align: right; }
    .summary .row-total td { font-size: {{ $fs + 1 }}px; }

    .footer-text { padding-top: 2mm; padding-bottom: 4mm; }
    
    </style>
</head>
<body>
    <div class="receipt">
    @php
        if (!function_exists('rcpt_fmt')) {
            function rcpt_fmt($n) {
                return fmod($n, 1) == 0
                    ? number_format($n, 0, '.', ',')
                    : number_format($n, 2, '.', ',');
            }
        }

        $calcDisc = fn ($i) => $i['discount_amount'] > 0
            ? ($i['discount_type'] == 'percentage'
                ? floatval($i['unit_price']) * ($i['discount_amount'] / 100)
                : floatval($i['discount_amount']))
            : 0;

        $groupedItems = [];
        foreach ($data['sales_invoice_details'] as $item) {
            if (isset($groupedItems[$item['product_id']])) {
                $groupedItems[$item['product_id']]['child'][] = $item;
            } else {
                $item['child'] = [];
                $groupedItems[$item['product_id']] = $item;
            }
        }
    @endphp

    <div class="text-center store-name">{{ $headers['company_name'] }}</div>
    <div class="text-center">{{ $headers['company_address'] }}</div>
    <div class="text-center">{{ $headers['company_phone'] }}</div>

    <div class="line"></div>

    <table class="meta">
        <tr><td class="k">No</td><td>: {{ $data['ref_number'] }}</td></tr>
        <tr><td class="k">Kasir</td><td>: {{ $data['created_by_name'] }}</td></tr>
        <tr><td class="k">Tgl</td><td>: {{ date('d/m/Y H:i:s', strtotime($data['created_at'])) }}</td></tr>
        <tr><td class="k">Tgl Print</td><td>: {{ date('d/m/Y H:i:s') }}</td></tr>
        <tr><td class="k">Cust</td><td>: {{ $data['customer_name'] }}</td></tr>
        <tr><td class="k">Alamat</td><td>: {{ $data['customer_address'] }}</td></tr>
    </table>

    <div class="line" style="margin-bottom: 0 !important"></div>

    <table class="items">
        <thead>
            <tr>
                <td class="c-qty">Qty</td>
                <td class="c-price">Harga</td>
                <td class="c-disc">Disc</td>
                <td class="c-total">Total</td>
            </tr>
        </thead>
        <tbody>
        @foreach ($groupedItems as $item)
            @php
                $price = floatval($item['unit_price']);
                $qty   = floatval($item['qty']);
                $disc  = $calcDisc($item);
            @endphp
            <tr><td colspan="4">{{ $item['product_name'] }}</td></tr>
            <tr>
                <td class="c-qty">{{ rcpt_fmt($qty) }} {{ $item['unit_name'] }}</td>
                <td class="c-price">{{ rcpt_fmt($price) }}</td>
                <td class="c-disc">{{ $disc > 0 ? '-'.rcpt_fmt($disc) : '-' }}</td>
                <td class="c-total">{{ rcpt_fmt(($price * $qty) - $disc) }}</td>
            </tr>
            @if (!empty($item['note']))
                <tr class="note"><td colspan="4">{{ $item['note'] }}</td></tr>
            @endif
            
            @foreach ($item['child'] as $child)
                @php
                    $cPrice = floatval($child['unit_price']);
                    $cQty   = floatval($child['qty']);
                    $cDisc  = $calcDisc($child);
                @endphp
                <tr>
                    <td class="c-qty">{{ rcpt_fmt($cQty) }} {{ $child['unit_name'] }}</td>
                    <td class="c-price">{{ rcpt_fmt($cPrice) }}</td>
                    <td class="c-disc">{{ $cDisc > 0 ? '-'.rcpt_fmt($cDisc) : '-' }}</td>
                    <td class="c-total">{{ rcpt_fmt(($cPrice * $cQty) - $cDisc) }}</td>
                </tr>
                @if (!empty($child['note']))
                    <tr class="note"><td colspan="4">{{ $child['note'] }}</td></tr>
                @endif
            @endforeach
        @endforeach
        </tbody>
    </table>

    <div class="line"></div>

    <table class="summary">
        <tr><td class="s-label">Subtotal</td><td class="s-value">{{ rcpt_fmt($data['subtotal']) }}</td></tr>
        <tr><td class="s-label">Diskon</td><td class="s-value">-{{ rcpt_fmt($data['discount_amount']) }}</td></tr>
        <tr class="row-total"><td class="s-label">Total</td><td class="s-value">{{ rcpt_fmt($data['total']) }}</td></tr>
        <tr><td class="s-label">Bayar</td><td class="s-value">{{ rcpt_fmt($data['total_payment']) }}</td></tr>
        <tr><td class="s-label">Kembali</td><td class="s-value">{{ rcpt_fmt($data['total_change']) }}</td></tr>
    </table>

    <div class="line"></div>

    <div class="text-center footer-text">{{ config('general_settings.pos_receipt_footer_text') }}</div>
    </div>
</body>
</html>