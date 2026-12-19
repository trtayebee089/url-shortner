<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        Sanctum::actingAs($admin, ['*']);

        return $admin;
    }

    private function payload(User $customer, ?Subscription $subscription = null): array
    {
        return [
            'user_id' => $customer->id,
            'subscription_id' => $subscription?->id,
            'customer_name' => $customer->name,
            'billing_address' => '123 Test Street',
            'customer_tax_id' => 'TEST-123',
            'invoice_date' => today()->toDateString(),
            'due_date' => today()->addDays(14)->toDateString(),
            'currency' => $subscription?->currency ?? 'USD',
            'items' => [
                ['description' => 'Subscription service', 'quantity' => 2, 'unit_price' => 1200, 'amount' => 1],
                ['description' => 'Setup', 'quantity' => 1, 'unit_price' => 1000],
            ],
            'discount_amount' => 400,
            'tax_rate' => 750,
            'notes' => 'Thank you.',
            'total' => 1,
        ];
    }

    private function subscription(User $customer): Subscription
    {
        return Subscription::create([
            'user_id' => $customer->id,
            'plan_id' => Plan::where('slug', 'pro')->value('id'),
            'status' => 'active',
            'interval' => 'month',
            'currency' => 'USD',
            'amount' => 1200,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'provider' => 'manual',
        ]);
    }

    public function test_only_active_verified_superadmins_can_manage_invoices(): void
    {
        $url = '/api/v1/management/invoices';
        $this->getJson($url)->assertUnauthorized();
        foreach (['user', 'admin', 'billing'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]), ['*']);
            $this->getJson($url)->assertForbidden();
            $this->postJson($url, [])->assertForbidden();
        }
        Sanctum::actingAs(User::factory()->unverified()->create(['role' => 'superadmin']), ['*']);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin', 'status' => 'suspended']), ['*']);
        $this->getJson($url)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin']), ['account:manage']);
        $this->getJson($url)->assertForbidden();
        $this->admin();
        $this->getJson($url)->assertOk();
    }

    public function test_invoice_lifecycle_calculates_amounts_and_protects_customer_access(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $subscription = $this->subscription($customer);
        $admin = $this->admin();
        $url = '/api/v1/management/invoices';
        $payload = $this->payload($customer, $subscription);

        $this->postJson($url, $payload + ['unused' => true])->assertCreated()
            ->assertJsonPath('data.subtotal', 3400)->assertJsonPath('data.tax_amount', 225)
            ->assertJsonPath('data.total', 3225)->assertJsonPath('data.items.0.amount', 2400)
            ->assertJsonPath('data.status', 'draft');
        $invoice = Invoice::firstOrFail();
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{6,}$/', $invoice->number);
        $this->assertSame($customer->email, $invoice->customer_email);
        $this->postJson($url, array_replace($payload, ['user_id' => $other->id]))->assertUnprocessable();
        $this->postJson($url, array_replace($payload, ['currency' => 'BDT']))->assertUnprocessable();
        $this->postJson($url, array_replace($payload, ['discount_amount' => 3500]))->assertUnprocessable();

        $this->putJson($url.'/'.$invoice->id, array_replace($payload, ['version' => 1, 'discount_amount' => 200]))
            ->assertOk()->assertJsonPath('data.total', 3440)->assertJsonPath('data.version', 2);
        $this->putJson($url.'/'.$invoice->id, $payload + ['version' => 1])->assertConflict();
        Sanctum::actingAs($customer, ['*']);
        $this->getJson('/api/v1/billing/invoices')->assertOk()->assertJsonPath('data.total', 0);
        $this->get('/api/v1/billing/invoices/'.$invoice->id.'/download')->assertNotFound();
        Sanctum::actingAs($admin, ['*']);
        $this->postJson($url.'/'.$invoice->id.'/issue')->assertOk()->assertJsonPath('data.status', 'issued');
        $this->putJson($url.'/'.$invoice->id, $payload + ['version' => 3])->assertConflict();
        $pdf = $this->get($url.'/'.$invoice->id.'/download')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdf->getContent()));
        $this->assertMatchesRegularExpression('/\/Subtype\s*\/Image\b/', $pdf->getContent());
        Sanctum::actingAs($other, ['*']);
        $this->get('/api/v1/billing/invoices/'.$invoice->id.'/download')->assertNotFound();
        Sanctum::actingAs($customer, ['*']);
        $this->getJson('/api/v1/billing/invoices')->assertOk()->assertJsonPath('data.total', 1);
        $this->get('/api/v1/billing/invoices/'.$invoice->id.'/download')->assertOk();
        Sanctum::actingAs($admin, ['*']);
        $this->postJson($url.'/'.$invoice->id.'/paid', ['paid_at' => today()->toDateString(), 'payment_reference' => 'BANK-001'])->assertOk()->assertJsonPath('data.status', 'paid');
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertDatabaseCount('manual_payments', 0);
        $this->postJson($url.'/'.$invoice->id.'/void')->assertConflict();
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'invoice.paid', 'subject_id' => $invoice->id]);
        $this->getJson('/api/v1/management/audit')->assertOk()->assertJsonPath('data.data.0.action', 'invoice.paid');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']), ['*']);
        $this->getJson('/api/v1/management/audit')->assertOk()->assertJsonMissing(['subject_type' => 'invoice']);
        $this->getJson('/api/v1/management/overview')->assertOk()->assertJsonMissing(['subject_type' => 'invoice']);
    }

    public function test_sending_records_provider_acceptance_and_failures_without_claiming_delivery(): void
    {
        $customer = User::factory()->create();
        $this->admin();
        $url = '/api/v1/management/invoices';
        $id = $this->postJson($url, $this->payload($customer))->assertCreated()->json('data.id');

        config(['mail.default' => 'log']);
        $this->postJson($url.'/'.$id.'/send')->assertServiceUnavailable();
        $this->assertSame('draft', Invoice::find($id)->status);

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'array']);
        Mail::purge('smtp');
        $this->postJson($url.'/'.$id.'/send')->assertOk()->assertJsonPath('data.last_delivery_status', 'accepted')
            ->assertJsonPath('data.send_count', 1)->assertJsonPath('data.status', 'issued');
        $messages = Mail::mailer('smtp')->getSymfonyTransport()->messages();
        $message = $messages->last()->getOriginalMessage();
        $this->assertSame($customer->email, $message->getTo()[0]->getAddress());
        $this->assertCount(1, $message->getAttachments());
        $this->assertStringEndsWith('.pdf', $message->getAttachments()[0]->getFilename());

        Mail::shouldReceive('to')->once()->with($customer->email)->andThrow(new TransportException('SMTP error with secret data'));
        $this->postJson($url.'/'.$id.'/send')->assertStatus(502)->assertJsonPath('data.last_delivery_status', 'failed')
            ->assertJsonPath('data.send_count', 1);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'invoice.send_failed', 'subject_id' => $id]);
        $this->postJson($url.'/'.$id.'/void')->assertOk()->assertJsonPath('data.status', 'void');
    }

    public function test_staff_with_historical_subscriptions_remain_eligible_invoice_recipients(): void
    {
        $staff = User::factory()->create(['role' => 'admin']);
        $otherStaff = User::factory()->create(['role' => 'admin']);
        $subscription = $this->subscription($staff);
        $url = '/api/v1/management/invoices';
        $this->admin();
        $this->getJson($url.'/customers')->assertOk()->assertJsonFragment(['email' => $staff->email])
            ->assertJsonMissing(['email' => $otherStaff->email]);
        $this->getJson($url.'/customers/'.$staff->id)->assertOk()->assertJsonPath('data.subscriptions.0.id', $subscription->id);
        $this->getJson($url.'/customers/'.$otherStaff->id)->assertNotFound();
        $this->postJson($url, $this->payload($staff, $subscription))->assertCreated()->assertJsonPath('data.user_id', $staff->id);
        $this->postJson($url, $this->payload($otherStaff))->assertUnprocessable();
        Sanctum::actingAs($staff, ['*']);
        $this->getJson($url.'/customers')->assertForbidden();
    }
}
