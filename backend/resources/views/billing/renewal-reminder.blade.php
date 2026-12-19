<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $plan }} plan expires {{ $when }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#20232a;">
<div style="display:none;max-height:0;overflow:hidden;">Your {{ $plan }} plan ends on {{ $expires }}. Renew to keep your paid features.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:32px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e4e6eb;border-radius:12px;">
    <tr><td style="padding:24px 32px;border-bottom:1px solid #e4e6eb;font-size:20px;font-weight:bold;color:#20232a;">{{ $site }}</td></tr>
    <tr><td style="padding:32px 32px 8px;">
        <p style="margin:0 0 8px;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:{{ $urgent ? '#b42318' : '#6b7280' }};">Subscription reminder</p>
        <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#20232a;">Your {{ $plan }} plan expires {{ $when }}</h1>
        <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Hello {{ $name }},</p>
        <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
            @if ($resume)
                Your {{ $plan }} subscription is set to end on <strong>{{ $expires }}</strong> and will not renew automatically.
            @else
                Your {{ $plan }} subscription ends on <strong>{{ $expires }}</strong>. It does not renew automatically, so a payment is needed to continue.
            @endif
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8f9fb;border:1px solid #e4e6eb;border-radius:8px;font-size:14px;line-height:1.5;">
            <tr><td style="padding:12px 16px;color:#6b7280;">Plan</td><td style="padding:12px 16px;text-align:right;font-weight:bold;">{{ $plan }}</td></tr>
            <tr><td style="padding:12px 16px;color:#6b7280;border-top:1px solid #e4e6eb;">Price</td><td style="padding:12px 16px;text-align:right;font-weight:bold;border-top:1px solid #e4e6eb;">{{ $price }}</td></tr>
            <tr><td style="padding:12px 16px;color:#6b7280;border-top:1px solid #e4e6eb;">Expires</td><td style="padding:12px 16px;text-align:right;font-weight:bold;border-top:1px solid #e4e6eb;">{{ $expires }}</td></tr>
        </table>
    </td></tr>
    <tr><td style="padding:20px 32px 8px;">
        <h2 style="margin:0 0 12px;font-size:16px;color:#20232a;">{{ $online ? 'How to renew' : 'Renew by email' }}</h2>
        @if ($online)
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">
                @if ($resume)
                    Open your billing page and choose <strong>Manage Stripe billing</strong> to keep your subscription. Your saved card is charged on the renewal date.
                @else
                    Pay securely by card through Stripe. Your new period starts when the current one ends, so you lose no time by renewing early.
                @endif
            </p>
            <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="border-radius:999px;background:#6d28d9;">
                <a href="{{ $billing_url }}" style="display:inline-block;padding:12px 28px;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;">{{ $resume ? 'Keep my subscription' : 'Renew now' }}</a>
            </td></tr></table>
            <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#6b7280;">Button not working? Copy this address into your browser:<br><a href="{{ $billing_url }}" style="color:#6d28d9;word-break:break-all;">{{ $billing_url }}</a></p>
            <p style="margin:16px 0 0;font-size:15px;line-height:1.6;">Need an invoice first, or have a billing question? Reply to this email or write to <a href="mailto:{{ $support_email }}" style="color:#6d28d9;">{{ $support_email }}</a>.</p>
        @else
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Reply to this email or write to <a href="mailto:{{ $support_email }}" style="color:#6d28d9;">{{ $support_email }}</a> and we will send you an invoice and arrange your renewal. You can review your plan on your <a href="{{ $billing_url }}" style="color:#6d28d9;">billing page</a>.</p>
        @endif
    </td></tr>
    <tr><td style="padding:16px 32px 28px;">
        <p style="margin:0;font-size:14px;line-height:1.6;color:#4b5563;"><strong>If you do nothing:</strong> on {{ $expires }} your account moves to the free {{ $free_plan }} plan. Your page and links stay in place, but paid features switch off.</p>
    </td></tr>
    <tr><td style="padding:20px 32px;border-top:1px solid #e4e6eb;font-size:12px;line-height:1.6;color:#6b7280;">
        You are receiving this because you have a paid {{ $site }} subscription. Already renewed? You can ignore this message.<br>{{ $site }} · <a href="mailto:{{ $support_email }}" style="color:#6b7280;">{{ $support_email }}</a>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
