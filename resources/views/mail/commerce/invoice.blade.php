@extends('mail.commerce._layout')
@section('preheader', 'We received '.money($invoice->amount_paid).'. Your invoice '.$invoice->number.' is attached.')
@section('eyebrow', 'Invoice '.$invoice->number)
@section('headline', 'Payment received.')
@section('accent', 'Thank you.')
@section('body')
    <p style="margin:0 0 16px;">Hello {{ strtok($invoice->customer_name, ' ') }},</p>
    <p style="margin:0 0 16px;">We've received your payment of <strong>{{ money($invoice->amount_paid) }}</strong>{{ $invoice->payment_reference ? ' (M-Pesa '.$invoice->payment_reference.')' : '' }}. Your invoice <strong>{{ $invoice->number }}</strong> is attached.</p>
    @if ($invoice->quote)
        <p style="margin:0;">Next, tell us whether you'll collect at the nursery or where to deliver. It takes a minute on the map.</p>
        @include('mail.partials.button', ['url' => $invoice->quote->payUrl(), 'label' => 'Add delivery details'])
        @include('mail.partials.steps', ['current' => 4])
    @else
        <p style="margin:0;">We'll be in touch about collection or delivery.</p>
    @endif
@endsection
