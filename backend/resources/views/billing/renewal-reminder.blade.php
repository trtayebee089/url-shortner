@extends('emails.layout')
@section('title', $plan.' plan expires '.$when)
@section('preheader', 'Your '.$plan.' plan ends on '.$expires.'. Renew to keep your paid features.')
@section('content')
    <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:{{ $urgent ? '#b42318' : '#31573d' }};">Subscription reminder</p>
    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.25;letter-spacing:-.5px;color:#252b22;">Your {{ $plan }} plan expires {{ $when }}</h1>
    <p style="margin:0 0 14px;font-size:15px;line-height:1.65;">Hello {{ $name }},</p>
    <p style="margin:0 0 20px;font-size:15px;line-height:1.65;">
        @if ($resume)
            Your {{ $plan }} subscription is set to end on <strong>{{ $expires }}</strong> and will not renew automatically.
        @else
            Your {{ $plan }} subscription ends on <strong>{{ $expires }}</strong>. It does not renew automatically, so a payment is needed to continue.
        @endif
    </p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7ef;border:1px solid #e4e6d8;border-radius:12px;font-size:14px;line-height:1.5;">
        <tr><td style="padding:12px 16px;color:#696c62;">Plan</td><td style="padding:12px 16px;text-align:right;font-weight:700;">{{ $plan }}</td></tr>
        <tr><td style="padding:12px 16px;color:#696c62;border-top:1px solid #e4e6d8;">Price</td><td style="padding:12px 16px;text-align:right;font-weight:700;border-top:1px solid #e4e6d8;">{{ $price }}</td></tr>
        <tr><td style="padding:12px 16px;color:#696c62;border-top:1px solid #e4e6d8;">Expires</td><td style="padding:12px 16px;text-align:right;font-weight:700;border-top:1px solid #e4e6d8;">{{ $expires }}</td></tr>
    </table>
    <h2 style="margin:26px 0 12px;font-size:17px;color:#252b22;">{{ $online ? 'How to renew' : 'Renew by email' }}</h2>
    @if ($online)
        <p style="margin:0 0 16px;font-size:15px;line-height:1.65;">
            @if ($resume)
                Open your billing page and choose <strong>Manage Stripe billing</strong> to keep your subscription. Your saved card is charged on the renewal date.
            @else
                Pay securely by card through Stripe. Your new period starts when the current one ends, so you lose no time by renewing early.
            @endif
        </p>
        @include('emails.button', ['url' => $billing_url, 'label' => $resume ? 'Keep my subscription' : 'Renew now'])
        <p style="margin:18px 0 0;font-size:15px;line-height:1.65;">Need an invoice first, or have a billing question? Reply to this email or write to <a href="mailto:{{ $support_email }}" style="color:#31573d;">{{ $support_email }}</a>.</p>
    @else
        <p style="margin:0;font-size:15px;line-height:1.65;">Reply to this email or write to <a href="mailto:{{ $support_email }}" style="color:#31573d;">{{ $support_email }}</a> and we will send you an invoice and arrange your renewal. You can review your plan on your <a href="{{ $billing_url }}" style="color:#31573d;">billing page</a>.</p>
    @endif
    <p style="margin:24px 0 0;padding:14px 16px;background:#f1f0e9;border-radius:12px;font-size:14px;line-height:1.6;color:#4d5247;"><strong>If you do nothing:</strong> on {{ $expires }} your account moves to the free {{ $free_plan }} plan. Your page and links stay in place, but paid features switch off.</p>
@endsection
@section('footnote', 'You are receiving this because you have a paid '.$site.' subscription. Already renewed? You can ignore this message.')
