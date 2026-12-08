@extends('mail.commerce._layout')
@section('body')
    <p>Hello {{ strtok($quote->customer_name, ' ') }},</p>
    @if ($reminder)
        <p>A reminder that your quote <strong>{{ $quote->number }}</strong> expires on <strong>{{ $quote->valid_until?->format('l j F') }}</strong>. Pay before then to reserve your plants.</p>
    @else
        <p>Here is your quote <strong>{{ $quote->number }}</strong>. The PDF is attached.</p>
    @endif
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:12px 0;font-size:14px;">
        @foreach ($quote->lines as $line)
            <tr>
                <td style="padding:6px 0;border-bottom:1px solid #E3EAE1;">{{ number_format($line->quantity) }} × {{ $line->description }}</td>
                <td style="padding:6px 0;border-bottom:1px solid #E3EAE1;text-align:right;white-space:nowrap;">{{ money($line->line_subtotal) }}</td>
            </tr>
        @endforeach
        @foreach ($quote->tax_breakdown ?? [] as $t)
            <tr><td style="padding:6px 0;">{{ $t['label'] }}</td><td style="padding:6px 0;text-align:right;">{{ money($t['tax']) }}</td></tr>
        @endforeach
        <tr><td style="padding:8px 0;font-weight:bold;">Total</td><td style="padding:8px 0;text-align:right;font-weight:bold;">{{ money($quote->total) }}</td></tr>
    </table>
    @if ($quote->notes)<p style="color:#5B6B60;">{!! nl2br(e($quote->notes)) !!}</p>@endif
    <p style="text-align:center;margin:24px 0;">
        <a href="{{ $quote->payUrl() }}" style="background:#2D6A3E;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:999px;font-weight:bold;display:inline-block;">Pay {{ ksh($quote->payableAmount()) }} with M-Pesa</a>
    </p>
    <p style="font-size:13px;color:#5B6B60;">Valid until {{ $quote->valid_until?->format('j F Y') }}. Open the link, enter your M-Pesa number and confirm the prompt on your phone. Your invoice comes by email as soon as the payment goes through.</p>
@endsection
