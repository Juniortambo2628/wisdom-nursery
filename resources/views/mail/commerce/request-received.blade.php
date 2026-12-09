@extends('mail.commerce._layout')
@section('preheader', "We've received your quote request and will reply with prices, usually the same working day.")
@section('eyebrow', 'Quote request Q-'.$request->id)
@section('headline', 'Request received.')
@section('accent', "We're on it.")
@section('body')
    <p style="margin:0 0 16px;">Hello {{ strtok($request->name, ' ') }},</p>
    <p style="margin:0 0 16px;">Thank you for your quote request. Our team will reply with prices and a ready date, usually the same working day.</p>
    @if ($request->items->isNotEmpty())
        @include('mail.partials.lines', ['rows' => $request->items->map(fn ($i) => [number_format($i->quantity).' × '.$i->plant_name, null])])
    @endif
    @include('mail.partials.steps', ['current' => 1])
@endsection
