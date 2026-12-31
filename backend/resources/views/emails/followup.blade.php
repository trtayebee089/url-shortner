@extends('emails.layout')
@section('title', $heading)
@section('preheader', $preheader)
@section('content')
    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;letter-spacing:-.5px;color:#252b22;">{{ $heading }}</h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">Hello{{ filled($name ?? null) ? ' '.$name : '' }},</p>
    @foreach ($lines as $line)
        <p style="margin:0 0 20px;font-size:15px;line-height:1.65;">{{ $line }}</p>
    @endforeach
    @include('emails.button', ['url' => $url, 'label' => $label])
@endsection
@section('footnote')
    {{ $reason }} <a href="{{ $unsubscribe }}" style="color:#696c62;">Stop these reminders</a>
@endsection
