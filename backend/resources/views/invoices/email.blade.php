@extends('emails.layout', ['site' => $invoice->issuer_name, 'support_email' => $invoice->issuer_email])
@section('title', 'Invoice '.$invoice->number)
@section('preheader', 'Invoice '.$invoice->number.' for '.$invoice->currency.' '.number_format($invoice->total / 100, 2).' is attached.')
@section('content')
    <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#31573d;">Invoice</p>
    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;letter-spacing:-.5px;color:#252b22;">Invoice {{ $invoice->number }}</h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">Hello {{ $invoice->customer_name }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;">Please find invoice {{ $invoice->number }} from {{ $invoice->issuer_name }} attached as a PDF.</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7ef;border:1px solid #e4e6d8;border-radius:12px;font-size:14px;line-height:1.5;">
        <tr><td style="padding:12px 16px;color:#696c62;">Total</td><td style="padding:12px 16px;text-align:right;font-weight:700;">{{ $invoice->currency }} {{ number_format($invoice->total / 100, 2) }}</td></tr>
        <tr><td style="padding:12px 16px;color:#696c62;border-top:1px solid #e4e6d8;">Due date</td><td style="padding:12px 16px;text-align:right;font-weight:700;border-top:1px solid #e4e6d8;">{{ $invoice->due_date->format('M j, Y') }}</td></tr>
        <tr><td style="padding:12px 16px;color:#696c62;border-top:1px solid #e4e6d8;">Status</td><td style="padding:12px 16px;text-align:right;font-weight:700;border-top:1px solid #e4e6d8;">{{ ucfirst($invoice->status) }}</td></tr>
    </table>
    @if ($invoice->notes)
        <p style="margin:20px 0 0;padding:14px 16px;background:#f1f0e9;border-radius:12px;font-size:14px;line-height:1.6;color:#4d5247;">{{ $invoice->notes }}</p>
    @endif
    <p style="margin:20px 0 0;font-size:15px;line-height:1.65;">Questions about this invoice? Reply to this email or write to <a href="mailto:{{ $invoice->issuer_email }}" style="color:#31573d;">{{ $invoice->issuer_email }}</a>.</p>
    <p style="margin:20px 0 0;font-size:15px;line-height:1.65;">Thank you,<br>{{ $invoice->issuer_name }}</p>
@endsection
@section('footnote', 'You are receiving this because an invoice was issued to this address.')
