@extends('mail.commerce._layout')
@section('preheader', $reminder ? "Your quote {$quote->number} expires on ".$quote->valid_until?->format('j F').'.' : "Your quote {$quote->number} is ready: ".money($quote->total).'. Pay with M-Pesa in a minute.')
@section('eyebrow', 'Quote '.$quote->number)
@section('headline', $reminder ? 'Your quote expires soon.' : 'Your quote is ready.')
@section('accent', $reminder ? 'Pay by '.$quote->valid_until?->format('j F').'.' : 'Pay in a minute.')
@section('body')
    <p style="margin:0 0 16px;">Hello {{ strtok($quote->customer_name, ' ') }},</p>
    @if ($reminder)
        <p style="margin:0 0 16px;">A reminder that your quote <strong>{{ $quote->number }}</strong> expires on <strong>{{ $quote->valid_until?->format('l j F') }}</strong>. Pay before then to reserve your plants.</p>
    @else
        <p style="margin:0 0 16px;">Here is your quote <strong>{{ $quote->number }}</strong>. The PDF is attached.</p>
    @endif
    @include('mail.partials.lines', [
        'rows' => $quote->lines->map(fn ($l) => [number_format($l->quantity).' × '.$l->description, money($l->line_subtotal)]),
        'extra' => collect($quote->tax_breakdown ?? [])->map(fn ($t) => [$t['label'], money($t['tax'])]),
        'total' => money($quote->total),
    ])
    @if ($quote->notes)<p style="margin:0 0 16px;color:#4A5A50;">{!! nl2br(e($quote->notes)) !!}</p>@endif
    @include('mail.partials.button', ['url' => $quote->payUrl(), 'label' => 'Pay '.ksh($quote->payableAmount()).' with M-Pesa', 'mpesa' => true])
    <p style="margin:0;font-size:14px;color:#4A5A50;text-align:center;">Valid until {{ $quote->valid_until?->format('j F Y') }}. Open the link, enter your M-Pesa number and confirm the prompt on your phone. Your invoice comes by email as soon as the payment goes through.</p>
    @include('mail.partials.steps', ['current' => 3])
@endsection
