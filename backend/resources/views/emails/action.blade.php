@extends('emails.layout')
@section('title', $heading)
@section('preheader', $preheader)
@section('content')
    <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#31573d;">{{ $eyebrow }}</p>
    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;letter-spacing:-.5px;color:#252b22;">{{ $heading }}</h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">Hello{{ filled($name ?? null) ? ' '.$name : '' }},</p>
    @foreach ($lines as $line)
        <p style="margin:0 0 20px;font-size:15px;line-height:1.65;">{{ $line }}</p>
    @endforeach
    @include('emails.button', ['url' => $url, 'label' => $label])
    <p style="margin:24px 0 0;padding:14px 16px;background:#f1f0e9;border-radius:12px;font-size:13px;line-height:1.6;color:#4d5247;">{{ $note }}</p>
@endsection
@section('footnote', $footnote)
