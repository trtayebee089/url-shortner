<?php

namespace App\Notifications;

use App\Services\PlatformSettings;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    public array $backoff = [10, 30, 120];

    public function __construct()
    {
        $this->onQueue('default')->afterCommit();
    }

    protected function buildMailMessage($url): MailMessage
    {
        $site = app(PlatformSettings::class)->values('site')['name'];
        $minutes = (int) config('auth.verification.expire', 60);

        return (new MailMessage)->subject('Confirm your email for '.$site)->action('Confirm email address', $url)->view(['emails.action', 'emails.action-text'], [
            'site' => $site,
            'eyebrow' => 'Welcome to '.$site,
            'heading' => 'Confirm your email address',
            'preheader' => 'One click confirms your email and finishes setting up your account.',
            'lines' => ['Thanks for signing up. Confirm this email address to finish setting up your '.$site.' account.'],
            'url' => $url,
            'label' => 'Confirm email address',
            'note' => 'This link works for '.$minutes.' minutes. If you did not create an account, you can ignore this email and nothing will happen.',
            'footnote' => 'You are receiving this because this address was used to sign up for '.$site.'.',
        ]);
    }

    public function toMail($notifiable)
    {
        $message = parent::toMail($notifiable);
        $message->viewData['name'] = $notifiable->name ?? null;

        return $message;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return ! $notifiable->hasVerifiedEmail();
    }
}
