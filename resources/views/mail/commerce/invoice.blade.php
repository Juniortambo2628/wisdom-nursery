@extends('mail.commerce._layout')
@section('body')
    <p>Hello {{ strtok($invoice->customer_name, ' ') }},</p>
    <p>We've received your payment of <strong>{{ money($invoice->amount_paid) }}</strong>{{ $invoice->payment_reference ? ' (M-Pesa '.$invoice->payment_reference.')' : '' }}. Thank you.</p>
    <p>Your invoice <strong>{{ $invoice->number }}</strong> is attached.</p>
    @if ($invoice->quote)
        <p>Next, tell us whether you'll collect at the nursery or where to deliver. It takes a minute on the map:</p>
        <p style="text-align:center;margin:24px 0;">
            <a href="{{ $invoice->quote->payUrl() }}" style="background:#2D6A3E;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:999px;font-weight:bold;display:inline-block;">Add delivery details</a>
        </p>
    @else
        <p>We'll be in touch about collection or delivery.</p>
    @endif
@endsection
