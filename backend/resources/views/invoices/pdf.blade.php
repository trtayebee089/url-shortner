<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->number }}</title>
    <style>
        @page { margin: 30pt; }
        body { font-family: "DejaVu Sans", sans-serif; color: #20232a; font-size: {{ $fontSize }}pt; line-height: 1.25; margin: 0; }
        h1 { font-size: 2.4em; margin: 0; color: #131b33; }
        h2 { margin: 0 0 .35em; font-size: 1.1em; color: #131b33; }
        p { margin: .65em 0; }
        .muted { color: #616978; }
        .brand { max-width: 140pt; max-height: 36pt; margin-bottom: .3em; }
        .header { border-bottom: 1.5pt solid #5835a4; }
        .header td { padding-bottom: .8em; }
        .columns { width: 100%; border-collapse: collapse; margin: .85em 0; }
        .columns td { vertical-align: top; width: 50%; }
        .right { text-align: right; }
        .status { color: #5835a4; font-weight: bold; }
        .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th { background: #ede8f8; text-align: left; }
        .items th, .items td { padding: .35em .55em; border-bottom: .5pt solid #e4e5eb; vertical-align: top; overflow-wrap: break-word; }
        .items th.right, .items td.right { text-align: right; }
        .items tr { page-break-inside: avoid; }
        .totals { width: 46%; margin: .75em 0 .6em auto; border-collapse: collapse; }
        .totals td { padding: .3em .55em; }
        .grand { border-top: 1.5pt solid #5835a4; font-weight: bold; font-size: 1.2em; }
        .notes { background: #f5f4fa; padding: .65em; margin-top: .6em; }
        .wrap { white-space: pre-wrap; overflow-wrap: break-word; }
        .footer { color: #616978; font-size: .9em; border-top: .5pt solid #e4e5eb; margin-top: .8em; padding-top: .6em; }
        @if($fontSize < 10)
        .items th, .items td { padding-top: .12em; padding-bottom: .12em; line-height: 1.1; }
        .columns { margin: .6em 0; }
        .totals td { padding-top: .15em; padding-bottom: .15em; }
        @endif
    </style>
</head>
<body>
@php($format = fn ($amount) => $invoice->currency.' '.number_format($amount / 100, 2))
    <table class="columns header" style="margin-top:0">
        <tr>
            <td><img class="brand" src="{{ $logo }}" alt="{{ $invoice->issuer_name }}"><div class="muted">{{ $invoice->issuer_email }}</div></td>
            <td class="right"><h1>INVOICE</h1><strong>{{ $invoice->number }}</strong><div class="status">{{ strtoupper($invoice->effective_status) }}</div></td>
        </tr>
    </table>
    <table class="columns">
        <tr>
            <td><h2>From</h2><strong>{{ $invoice->issuer_name }}</strong><div class="wrap">{{ $invoice->issuer_address }}</div>{{ $invoice->issuer_email }}</td>
            <td><h2>Bill to</h2><strong>{{ $invoice->customer_name }}</strong><div>{{ $invoice->customer_email }}</div><div class="wrap">{{ $invoice->billing_address }}</div>@if($invoice->customer_tax_id)<div>Tax ID {{ $invoice->customer_tax_id }}</div>@endif</td>
        </tr>
    </table>
    <table class="columns" style="background:#f5f4fa">
        <tr>
            <td style="padding:.55em"><span class="muted">Invoice date</span><br><strong>{{ $invoice->invoice_date->format('M j, Y') }}</strong></td>
            <td style="padding:.55em"><span class="muted">Due date</span><br><strong>{{ $invoice->due_date->format('M j, Y') }}</strong></td>
        </tr>
    </table>
    @if($invoice->subscription_description)
        <p><strong>Subscription:</strong> {{ $invoice->subscription_description }}</p>
    @endif
    <table class="items">
        <thead><tr><th style="width:44%">Description</th><th style="width:10%">Qty</th><th class="right" style="width:23%">Unit price</th><th class="right" style="width:23%">Amount</th></tr></thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr><td>{{ $item['description'] }}</td><td>{{ $item['quantity'] }}</td><td class="right">{{ $format($item['unit_price']) }}</td><td class="right">{{ $format($item['amount']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ $format($invoice->subtotal) }}</td></tr>
        @if($invoice->discount_amount)<tr><td>Discount</td><td class="right">-{{ $format($invoice->discount_amount) }}</td></tr>@endif
        @if($invoice->tax_rate)<tr><td>Tax ({{ number_format($invoice->tax_rate / 100, 2) }}%)</td><td class="right">{{ $format($invoice->tax_amount) }}</td></tr>@endif
        <tr class="grand"><td>Total</td><td class="right">{{ $format($invoice->total) }}</td></tr>
    </table>
    @if($invoice->paid_at)
        <p><strong>Paid:</strong> {{ $invoice->paid_at->format('M j, Y') }} · {{ $invoice->payment_reference }}</p>
    @endif
    @if($invoice->notes)<div class="notes"><strong>Notes</strong><div class="wrap">{{ $invoice->notes }}</div></div>@endif
    <div class="footer">Questions about this invoice? Contact {{ $invoice->issuer_email }}.</div>
</body>
</html>
