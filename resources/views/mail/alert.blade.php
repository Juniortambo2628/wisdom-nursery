@extends('mail.commerce._layout')
@section('eyebrow', 'Team alert')
@section('headline', $heading)
@section('body')
    <p style="margin:0;font-size:15px;">{!! nl2br(e($body)) !!}</p>
@endsection
