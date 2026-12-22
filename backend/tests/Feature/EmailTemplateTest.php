<?php

namespace Tests\Feature;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_uses_the_branded_layout(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Maya']);
        $message = (new VerifyEmail)->toMail($user);
        $html = (string) $message->render();

        $this->assertSame('Confirm your email for 247.bd', $message->subject);
        $this->assertStringContainsString('Hello Maya,', $html);
        $this->assertStringContainsString('Confirm email address', $html);
        $this->assertStringContainsString('/email/verify/'.$user->id.'/', $html);
        $this->assertStringContainsString('background:#244f3a', $html);
        $this->assertStringContainsString('support@247.bd', $html);
        $this->assertStringNotContainsString('Laravel', $html);
    }

    public function test_password_reset_email_uses_the_branded_layout(): void
    {
        config(['shortener.frontend_url' => 'https://247.bd']);
        $user = User::factory()->create(['name' => 'Maya', 'email' => 'maya@example.test']);
        $message = (new ResetPassword('reset-token'))->toMail($user);
        $html = (string) $message->render();

        $this->assertSame('Reset your 247.bd password', $message->subject);
        $this->assertStringContainsString('Choose a new password', $html);
        $this->assertStringContainsString('https://247.bd/reset-password?token=reset-token&amp;email=maya%40example.test', $html);
        $this->assertStringContainsString('background:#244f3a', $html);
    }

    public function test_invoice_email_uses_the_branded_layout(): void
    {
        $invoice = (new Invoice)->forceFill(['number' => 'INV-0007', 'customer_name' => 'Maya', 'customer_email' => 'maya@example.test', 'issuer_name' => '247.bd', 'issuer_email' => 'billing@247.bd', 'currency' => 'USD', 'total' => 9000, 'due_date' => '2027-01-11', 'status' => 'sent', 'notes' => 'Thank you for your business.']);
        $mail = new InvoiceMail($invoice, '%PDF-1.4');

        $mail->assertHasSubject('Invoice INV-0007 from 247.bd');
        $mail->assertSeeInHtml('USD 90.00');
        $mail->assertSeeInHtml('Jan 11, 2027');
        $mail->assertSeeInHtml('Thank you for your business.');
        $mail->assertSeeInHtml('billing@247.bd');
        $this->assertStringContainsString('background:#244f3a', $mail->render());
    }
}
