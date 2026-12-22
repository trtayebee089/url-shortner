@php
    $brand = app(\App\Services\PlatformSettings::class)->values('site');
    $siteName = $site ?? $brand['name'];
    $supportEmail = $support_email ?? $brand['support_email'];
    $home = rtrim((string) config('shortener.frontend_url'), '/');
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>@yield('title', $siteName)</title>
</head>
<body style="margin:0;padding:0;background:#f7f7ef;font-family:Inter,'Segoe UI',Helvetica,Arial,sans-serif;color:#252b22;-webkit-text-size-adjust:100%;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#f7f7ef;">@yield('preheader')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7ef;">
<tr><td align="center" style="padding:32px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
    <tr><td style="background:#244f3a;border-radius:20px 20px 0 0;padding:22px 32px;">
        <a href="{{ $home }}" style="font-size:22px;font-weight:800;letter-spacing:-.5px;color:#ffffff;text-decoration:none;">{{ $siteName }}<span style="color:#d8ee96;">&nbsp;&#10033;</span></a>
    </td></tr>
    <tr><td style="background:#fffef9;border:1px solid #e4e6d8;border-top:0;border-radius:0 0 20px 20px;padding:32px 32px 28px;">
        @yield('content')
    </td></tr>
    <tr><td style="padding:20px 32px 0;font-size:12px;line-height:1.7;color:#696c62;text-align:center;">
        @hasSection('footnote')
            @yield('footnote')<br>
        @endif
        <a href="{{ $home }}" style="color:#31573d;font-weight:600;text-decoration:none;">{{ $siteName }}</a> &middot; <a href="mailto:{{ $supportEmail }}" style="color:#696c62;">{{ $supportEmail }}</a><br>
        &copy; {{ date('Y') }} {{ $brand['copyright'] ?: $siteName }}. All rights reserved.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
