<!doctype html>
<html lang="en">
<body style="font-family:Arial,sans-serif;color:#20232a;line-height:1.6">
    <p>Hello {{ $invoice->customer_name }},</p>
    <p>Please find invoice {{ $invoice->number }} from {{ $invoice->issuer_name }} attached.</p>
    <p><strong>Total:</strong> {{ $invoice->currency }} {{ number_format($invoice->total / 100, 2) }}<br>
        <strong>Due date:</strong> {{ $invoice->due_date->format('M j, Y') }}<br>
        <strong>Status:</strong> {{ ucfirst($invoice->status) }}</p>
    @if ($invoice->notes)
        <p>{{ $invoice->notes }}</p>
    @endif
    <p>If you have any questions about your invoice, please contact {{ $invoice->issuer_email }}.</p>
    <p>Thank you,<br>{{ $invoice->issuer_name }}</p>
</body>
</html>
