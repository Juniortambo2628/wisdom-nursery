{{-- Shared A4 layout for quotes and invoices. Expects: $title, $number, $meta (label => value), $customer (lines), $lines, $doc (subtotal, tax_total, total, tax_breakdown), $settings, $qr, $qrCaption, $footer --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 16mm 15mm; }
    body { font-family: DejaVu Sans, sans-serif; color: #14211A; font-size: 9.5pt; line-height: 1.4; }
    .top { width: 100%; border-bottom: 0.6mm solid #2D6A3E; padding-bottom: 4mm; }
    .top td { vertical-align: top; }
    .brand { font-size: 13pt; font-weight: bold; color: #2D6A3E; }
    .muted { color: #5B6B60; }
    h1 { font-size: 18pt; margin: 0; letter-spacing: 1pt; color: #2D6A3E; text-align: right; }
    .meta { text-align: right; margin-top: 2mm; }
    .parties { width: 100%; margin: 6mm 0 4mm; }
    .parties td { vertical-align: top; width: 50%; }
    .label { font-size: 7.5pt; letter-spacing: 1pt; text-transform: uppercase; color: #4F8A4B; margin-bottom: 1mm; }
    table.lines { width: 100%; border-collapse: collapse; margin-top: 2mm; }
    table.lines th { background: #EEF4EC; text-align: left; font-size: 8pt; padding: 2mm; border-bottom: 0.3mm solid #C9D8C6; }
    table.lines td { padding: 2mm; border-bottom: 0.2mm solid #E3EAE1; vertical-align: top; }
    .r { text-align: right; }
    .totals { width: 45%; margin-left: 55%; margin-top: 3mm; border-collapse: collapse; }
    .totals td { padding: 1.2mm 2mm; }
    .totals .grand td { font-size: 11pt; font-weight: bold; border-top: 0.4mm solid #2D6A3E; }
    .box { margin-top: 6mm; padding: 3mm 4mm; background: #F6F9F5; border: 0.3mm solid #DCE7D9; }
    .qr { width: 30mm; height: 30mm; }
    .foot { margin-top: 8mm; font-size: 8pt; color: #5B6B60; border-top: 0.2mm solid #DCE7D9; padding-top: 2mm; }
</style>
</head>
<body>
@php
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/logo-mark.png')));
    $phones = collect(site_phones())->pluck('number')->filter()->implode(' · ');
@endphp
<table class="top">
    <tr>
        <td>
            <img src="{{ $logo }}" alt="" style="width:12mm;height:12mm;vertical-align:middle"> <span class="brand">{{ $settings->businessName() }}</span>
            <div class="muted" style="margin-top:2mm">
                @if (setting('address')){{ setting('address') }}<br>@endif
                @if ($phones){{ $phones }}<br>@endif
                @if (setting('email')){{ setting('email') }}<br>@endif
                @if ($settings->kraPin())KRA PIN {{ $settings->kraPin() }}@endif
            </div>
        </td>
        <td>
            <h1>{{ $title }}</h1>
            <div class="meta">
                <strong>{{ $number }}</strong><br>
                @foreach ($meta as $k => $v)
                    @if ($v){{ $k }}: {{ $v }}<br>@endif
                @endforeach
            </div>
        </td>
    </tr>
</table>

<table class="parties">
    <tr>
        <td>
            <div class="label">For</div>
            @foreach ($customer as $line)
                @if ($line){{ $line }}<br>@endif
            @endforeach
        </td>
        <td>{{ $aside ?? '' }}</td>
    </tr>
</table>

<table class="lines">
    <thead>
        <tr><th style="width:44%">Item</th><th class="r">Qty</th><th class="r">Unit price</th>@if ($doc['tax_total'] > 0)<th class="r">VAT</th>@endif<th class="r">Amount</th></tr>
    </thead>
    <tbody>
        @foreach ($lines as $l)
            <tr>
                <td>{{ $l['description'] }}@if ($l['code']) <span class="muted">({{ $l['code'] }})</span>@endif
                    @if ($l['unit'])<br><span class="muted">{{ $l['unit'] }}</span>@endif</td>
                <td class="r">{{ number_format($l['quantity']) }}</td>
                <td class="r">{{ money($l['unit_price'], false) }}</td>
                @if ($doc['tax_total'] > 0)<td class="r">{{ $l['tax_rate'] === null ? 'Exempt' : rtrim(rtrim(number_format($l['tax_rate'] / 100, 2), '0'), '.').'%' }}</td>@endif
                <td class="r">{{ money($l['line_subtotal'], false) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td>Subtotal</td><td class="r">{{ money($doc['subtotal']) }}</td></tr>
    @foreach ($doc['tax_breakdown'] ?? [] as $t)
        <tr><td>{{ $t['label'] }} on {{ money($t['taxable'], false) }}</td><td class="r">{{ money($t['tax']) }}</td></tr>
    @endforeach
    @if (empty($doc['tax_breakdown']))
        <tr><td class="muted" colspan="2">No VAT charged</td></tr>
    @endif
    <tr class="grand"><td>Total</td><td class="r">{{ money($doc['total']) }}</td></tr>
    @isset($doc['paid'])
        <tr><td>Paid</td><td class="r">{{ money($doc['paid']) }}</td></tr>
    @endisset
</table>

{{ $slot ?? '' }}
@yield('extra')

<div class="foot">{{ $footer }}</div>
</body>
</html>
