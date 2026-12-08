@extends('mail.commerce._layout')
@section('body')
    <p>Hello {{ strtok($invoice->customer_name, ' ') }},</p>
    <p>We've received your payment of <strong>{{ money($invoice->amount_paid) }}</strong>{{ $invoice->payment_reference ? ' (M-Pesa '.$invoice->payment_reference.')' : '' }}. Thank you.</p>
    <p>Your invoice <strong>{{ $invoice->number }}</strong> is attached. We'll be in touch about collection or delivery.</p>
@endsection
