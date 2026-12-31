<?php

namespace App\Mail;

use App\Models\User;
use App\Services\FollowUps\Links;
use App\Services\FollowUps\Messages;
use App\Services\PlatformSettings;
use App\Support\UnsubscribeToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

/** The one email every follow-up message is sent as. */
class FollowUpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 20;

    /** @var list<int> */
    public array $backoff = [60, 300, 1800, 7200];

    /** @param  array<string, string|int>  $params */
    public function __construct(public User $user, public string $key, public array $params, public bool $test = false, public ?int $sendId = null) {}

    public function envelope(): Envelope
    {
        $subject = Messages::line($this->key, 'subject', $this->values());

        return new Envelope(subject: $this->test ? '[Test for '.$this->user->email.'] '.$subject : $subject);
    }

    public function content(): Content
    {
        $values = $this->values();

        return new Content(view: 'emails.followup', text: 'emails.followup-text', with: [
            'site' => $values['site'],
            'name' => $this->user->name,
            'heading' => Messages::line($this->key, 'heading', $values),
            'preheader' => Messages::lines($this->key, $values)[0] ?? '',
            'lines' => Messages::lines($this->key, $values),
            'url' => (string) ($this->params['url'] ?? Links::app()),
            'label' => Messages::line($this->key, 'action', $values),
            'reason' => Messages::line($this->key, 'reason', $values),
            'unsubscribe' => $this->unsubscribeUrl(),
        ]);
    }

    public function headers(): Headers
    {
        // A test copy carries no one-click header: it must never unsubscribe the real customer.
        return $this->test ? new Headers : new Headers(text: [
            'List-Unsubscribe' => '<'.url('/api/v1/unsubscribe').'?t='.UnsubscribeToken::for($this->user).'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /** Called by the queue once every retry has failed: the claim is given back so a later run can try again. */
    public function failed(?Throwable $exception = null): void
    {
        if ($this->sendId !== null) {
            DB::table('followup_sends')->where('id', $this->sendId)->delete();
        }
    }

    private function unsubscribeUrl(): string
    {
        return Links::app('/unsubscribe').($this->test ? '' : '?t='.UnsubscribeToken::for($this->user));
    }

    /** @return array<string, string|int> */
    private function values(): array
    {
        return $this->params + ['site' => app(PlatformSettings::class)->values('site')['name']];
    }
}
