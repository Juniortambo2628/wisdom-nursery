@extends('mail.commerce._layout')
@section('body')
    @php $quote = $delivery->quote; @endphp
    <p>Hello {{ strtok($quote->customer_name, ' ') }},</p>
    @if ($delivery->isDelivery())
        <p>Thank you. We have your delivery details for quote <strong>{{ $quote->number }}</strong>:</p>
        <p style="margin-left:12px;">{{ $delivery->place ?: 'The pin you dropped on the map' }}@if ($delivery->address_details)<br>{{ $delivery->address_details }}@endif
            @if ($delivery->mapUrl())<br><a href="{{ $delivery->mapUrl() }}" style="color:#2D6A3E;">See it on the map</a>@endif</p>
    @else
        <p>Thank you. You'll collect quote <strong>{{ $quote->number }}</strong> at the nursery.</p>
    @endif
    @if ($delivery->preferred_date)<p>Preferred date: <strong>{{ $delivery->preferred_date->format('l j F Y') }}</strong>.</p>@endif
    <p>We'll call {{ \App\Support\Phone::display($delivery->contact_phone) }} to confirm the date. To change anything, use the same page:</p>
    <p style="text-align:center;margin:24px 0;">
        <a href="{{ $quote->payUrl() }}" style="background:#2D6A3E;color:#ffffff;text-decoration:none;padding:13px 26px;border-radius:999px;font-weight:bold;display:inline-block;">Open quote {{ $quote->number }}</a>
    </p>
@endsection
