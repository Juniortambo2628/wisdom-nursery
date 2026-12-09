@extends('mail.commerce._layout')
@php $quote = $delivery->quote; @endphp
@section('preheader', 'We have your '.($delivery->isDelivery() ? 'delivery' : 'collection').' details and will call to confirm the date.')
@section('eyebrow', 'Quote '.$quote->number)
@section('headline', ($delivery->isDelivery() ? 'Delivery' : 'Collection').' details saved.')
@section('accent', "We'll call to confirm.")
@section('body')
    <p style="margin:0 0 16px;">Hello {{ strtok($quote->customer_name, ' ') }},</p>
    @if ($delivery->isDelivery())
        <p style="margin:0 0 12px;">Thank you. We'll deliver quote <strong>{{ $quote->number }}</strong> here:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px;background:#F8F7F1;border-radius:14px;">
            <tr><td style="padding:16px;font-size:15px;">
                <strong>{{ $delivery->place ?: 'The pin you dropped on the map' }}</strong>@if ($delivery->address_details)<br>{{ $delivery->address_details }}@endif
                @if ($delivery->mapUrl())<br><a href="{{ $delivery->mapUrl() }}" style="color:#2D6A3E;font-weight:600;">See it on the map</a>@endif
            </td></tr>
        </table>
    @else
        <p style="margin:0 0 16px;">Thank you. You'll collect quote <strong>{{ $quote->number }}</strong> at the nursery{{ setting('address') ? ' ('.setting('address').')' : '' }}.</p>
    @endif
    @if ($delivery->preferred_date)<p style="margin:0 0 16px;">Preferred date: <strong>{{ $delivery->preferred_date->format('l j F Y') }}</strong>.</p>@endif
    <p style="margin:0;">We'll call {{ \App\Support\Phone::display($delivery->contact_phone) }} to confirm the date. To change anything, use the same page:</p>
    @include('mail.partials.button', ['url' => $quote->payUrl(), 'label' => 'Open quote '.$quote->number])
@endsection
