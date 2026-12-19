Hello {!! $name !!},

Your {!! $site !!} {!! $plan !!} plan expires {{ $when }}, on {{ $expires }}. It will not renew automatically.

Plan: {!! $plan !!}
Price: {{ $price }}
Expires: {{ $expires }}

How to renew
@if ($online && $resume)
Open your billing page and choose "Manage Stripe billing" to keep your subscription:
{!! $billing_url !!}
@elseif ($online)
Pay securely by card through Stripe. Your new period starts when the current one ends:
{!! $billing_url !!}
@endif
Need an invoice or have a billing question? Reply to this email or write to {!! $support_email !!}.

If you do nothing, on {{ $expires }} your account moves to the free {!! $free_plan !!} plan. Your page and links stay in place, but paid features switch off.

Already renewed? You can ignore this message.

{!! $site !!}
