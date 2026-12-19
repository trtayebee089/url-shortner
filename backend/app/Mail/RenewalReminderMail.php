<?php

namespace App\Mail;

use App\Models\Subscription;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RenewalReminderMail extends Mailable
{
    /** @param  array{site:string,support_email:string,billing_url:string,online:bool,resume:bool,free_plan:string}  $context */
    public function __construct(public Subscription $subscription, public int $daysLeft, public array $context) {}

    public function envelope(): Envelope
    {
        $when = $this->daysLeft === 1 ? 'tomorrow' : 'in '.$this->daysLeft.' days';

        return new Envelope(subject: 'Your '.$this->context['site'].' '.$this->subscription->plan->name.' plan expires '.$when);
    }

    public function content(): Content
    {
        $subscription = $this->subscription;

        return new Content(view: 'billing.renewal-reminder', text: 'billing.renewal-reminder-text', with: [
            'name' => $subscription->user->name,
            'plan' => $subscription->plan->name,
            'when' => $this->daysLeft === 1 ? 'tomorrow' : 'in '.$this->daysLeft.' days',
            'expires' => $subscription->ends_at->copy()->timezone(config('shortener.reminder_timezone', 'Asia/Dhaka'))->format('j F Y'),
            'price' => $subscription->currency.' '.number_format($subscription->amount / 100, 2).' / '.($subscription->interval === 'year' ? 'year' : 'month'),
            'urgent' => $this->daysLeft <= 3,
        ] + $this->context);
    }
}
