@extends('mail.commerce._layout')
@section('body')
    <p>Hello {{ strtok($request->name, ' ') }},</p>
    <p>Thank you for your quote request <strong>Q-{{ $request->id }}</strong>. Our team will reply with prices and a ready date, usually the same working day.</p>
    @if ($request->items->isNotEmpty())
        <p style="margin-bottom:6px;"><strong>What you asked for</strong></p>
        <ul style="margin-top:0;padding-left:20px;">
            @foreach ($request->items as $item)
                <li>{{ number_format($item->quantity) }} × {{ $item->plant_name }}</li>
            @endforeach
        </ul>
    @endif
    <p>When the quote is ready you'll get it by email, with a link to pay by M-Pesa.</p>
@endsection
