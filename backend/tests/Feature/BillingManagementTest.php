<?php

namespace Tests\Feature;

use App\Mail\RenewalReminderMail;
use App\Models\AdminAuditLog;
use App\Models\Link;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_portal_uses_the_site_configuration_when_available(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['stripe_customer_id' => 'cus_site_customer'])->save();
        Sanctum::actingAs($user, ['*']);
        config(['services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_example', 'services.stripe.webhook_secret' => 'whsec_example']);
        Http::preventStrayRequests();
        Http::fake(['api.stripe.com/*' => Http::response(['url' => 'https://billing.stripe.com/portal'])]);
        foreach ([null, 'bpc_247bd'] as $configuration) {
            config(['services.stripe.portal_configuration_id' => $configuration]);
            $this->postJson('/api/v1/billing/portal')->assertOk()->assertJsonPath('data.url', 'https://billing.stripe.com/portal');
            $request = Http::recorded()->last()[0];
            $this->assertSame('cus_site_customer', $request['customer']);
            $this->assertSame($configuration, $request['configuration'] ?? null);
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'superadmin']);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    private function agreement(User $user): array
    {
        return ['user_id' => $user->id, 'plan_id' => Plan::where('slug', 'pro')->value('id'), 'interval' => 'month', 'status' => 'active', 'amount' => 1200, 'starts_at' => now()->subDay()->toIso8601String(), 'ends_at' => now()->addMonth()->toIso8601String(), 'notes' => 'Internal agreement'];
    }

    public function test_management_requires_superadmin_active_verified_account_and_token_scope(): void
    {
        $this->getJson('/api/v1/management/overview')->assertUnauthorized();
        foreach (['user'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]), ['*']);
            foreach (['overview', 'customers', 'plans', 'subscriptions', 'payments', 'audit'] as $route) {
                $this->getJson('/api/v1/management/'.$route)->assertForbidden();
            }
            $this->postJson('/api/v1/management/subscriptions', [])->assertForbidden();
        }
        $admin = $this->admin();
        $this->getJson('/api/v1/management/overview')->assertOk();
        Sanctum::actingAs($admin, ['links:read']);
        $this->getJson('/api/v1/management/overview')->assertForbidden();
        Sanctum::actingAs(User::factory()->unverified()->create(['role' => 'superadmin']), ['*']);
        $this->getJson('/api/v1/management/overview')->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin', 'status' => 'suspended']), ['*']);
        $this->getJson('/api/v1/management/overview')->assertForbidden();
    }

    public function test_pricing_catalog_roundtrip_validates_rows_and_derives_upcoming_status(): void
    {
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $payload = $plan->toArray();
        $payload['monthly_price'] = 900;
        $payload['comparison_features'] = [
            ['key' => 'bio_page', 'label' => 'My page', 'group' => 'Create', 'value' => '', 'included' => true],
            ['key' => 'ai_tools', 'label' => 'AI assistant', 'group' => 'Grow', 'value' => '', 'included' => true, 'status' => 'available'],
            ['key' => 'custom_integration', 'label' => 'Custom integration', 'group' => 'Grow', 'value' => '', 'included' => false],
        ];
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->putJson('/api/v1/management/plans/'.$plan->id, $payload)->assertForbidden();
        $this->admin();
        $this->putJson('/api/v1/management/plans/'.$plan->id, $payload)->assertOk();
        $this->assertArrayNotHasKey('status', $plan->fresh()->comparison_features[1]);
        $public = collect($this->getJson('/api/v1/plans')->assertOk()->json('data'))->firstWhere('id', $plan->id);
        $this->assertSame(900, $public['monthly_price']);
        $this->assertSame('available', $public['comparison_features'][0]['status']);
        $this->assertSame('upcoming', $public['comparison_features'][1]['status']);
        $this->assertSame('unavailable', $public['comparison_features'][2]['status']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'plan.saved', 'subject_id' => $plan->id]);
        $payload['comparison_features'][1]['key'] = 'bio_page';
        $this->putJson('/api/v1/management/plans/'.$plan->id, $payload)->assertUnprocessable();
        $payload['comparison_features'][1]['key'] = 'invalid key';
        $this->putJson('/api/v1/management/plans/'.$plan->id, $payload)->assertUnprocessable();
        $this->getJson('/api/v1/management/plans')->assertOk()->assertJsonPath('meta.feature_catalog.ai_tools.implemented', false);
    }

    public function test_requested_pricing_preserves_plan_ids_limits_and_existing_subscription_amounts(): void
    {
        $this->admin();
        $customer = User::factory()->create();
        $agreement = $this->agreement($customer);
        $subscription = $this->postJson('/api/v1/management/subscriptions', $agreement)->assertCreated()->json('data.id');
        $free = Plan::where('is_default', true)->first();
        $pro = Plan::where('slug', 'pro')->first();
        $business = Plan::where('slug', 'business')->first();
        $this->artisan('pricing:initialize', ['--force' => true])->assertSuccessful();
        $this->assertSame('Starter', $free->fresh()->name);
        $this->assertSame(0, $free->fresh()->monthly_price);
        $this->assertSame(900, $pro->fresh()->monthly_price);
        $this->assertSame('Premium', $business->fresh()->name);
        $this->assertSame(1900, $business->fresh()->monthly_price);
        $this->assertSame($business->id, Plan::where('slug', 'premium')->value('id'));
        $this->assertSame(1200, Subscription::find($subscription)->amount);
        $this->assertSame($free->link_limit, $free->fresh()->link_limit);
        $this->artisan('pricing:initialize', ['--force' => true])->assertSuccessful();
        $this->assertSame(4, Plan::count());
        $lite = Plan::where('slug', 'lite')->firstOrFail();
        $this->assertSame([300, 3000, 3], [$lite->monthly_price, $lite->yearly_price, $lite->tracking_limit]);
        $this->assertSame(9000, $pro->fresh()->yearly_price);
        $this->assertSame(19000, $business->fresh()->yearly_price);
        $this->assertSame(['starter', 'lite', 'pro', 'premium'], Plan::orderBy('sort_order')->get()->map(fn ($plan) => $plan->is_default ? 'starter' : $plan->slug)->all());
    }

    public function test_manual_subscription_payment_history_expiry_and_cancellation(): void
    {
        $this->admin();
        $customer = User::factory()->create();
        $payload = $this->agreement($customer);
        $response = $this->postJson('/api/v1/management/subscriptions', $payload)->assertCreated();
        $id = $response->json('data.id');
        $this->postJson('/api/v1/management/subscriptions', $payload)->assertUnprocessable();
        Plan::whereKey($payload['plan_id'])->update(['monthly_price' => 9900]);
        $this->assertSame(1200, Subscription::find($id)->amount);
        $payment = ['subscription_id' => $id, 'amount' => 1200, 'method' => 'bank_transfer', 'reference' => 'BANK-001', 'paid_at' => now()->subHour()->toIso8601String()];
        $paid = $this->postJson('/api/v1/management/payments', $payment)->assertCreated();
        $this->postJson('/api/v1/management/payments', $payment)->assertUnprocessable();
        $this->postJson('/api/v1/management/payments/'.$paid->json('data.id').'/void')->assertOk();
        $this->assertDatabaseHas('manual_payments', ['reference' => 'BANK-001', 'status' => 'void']);
        $this->postJson('/api/v1/management/subscriptions/'.$id.'/cancel')->assertOk();
        $this->assertSame('cancelled', Subscription::find($id)->effective_status);
        $this->assertGreaterThanOrEqual(4, AdminAuditLog::count());
        $this->travel(40)->days();
        $this->assertSame('cancelled', Subscription::find($id)->effective_status);
    }

    public function test_customers_list_shows_each_customers_current_plan(): void
    {
        $free = User::factory()->create(['email' => 'free@example.test']);
        $paid = User::factory()->create(['email' => 'paid@example.test']);
        $lapsed = User::factory()->create(['email' => 'lapsed@example.test']);
        $pro = Plan::where('slug', 'pro')->firstOrFail();
        Subscription::create(['user_id' => $paid->id, 'plan_id' => $pro->id, 'status' => 'active', 'interval' => 'year', 'amount' => 9000, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);
        Subscription::create(['user_id' => $lapsed->id, 'plan_id' => $pro->id, 'status' => 'active', 'interval' => 'month', 'amount' => 900, 'currency' => 'USD', 'starts_at' => now()->subMonths(2), 'ends_at' => now()->subMonth()]);
        $this->admin();
        $default = Plan::where('is_default', true)->value('name');
        $rows = collect($this->getJson('/api/v1/management/customers')->assertOk()->json('data.data'))->keyBy('email');
        $this->assertSame(['name' => $pro->name, 'paid' => true, 'interval' => 'year', 'renews' => false], \Illuminate\Support\Arr::only($rows['paid@example.test']['current_plan'], ['name', 'paid', 'interval', 'renews']));
        $this->assertNotNull($rows['paid@example.test']['current_plan']['ends_at']);
        // No subscription, or one that has ended, means the default plan.
        foreach (['free@example.test', 'lapsed@example.test'] as $email) {
            $this->assertSame(['name' => $default, 'paid' => false, 'interval' => null, 'ends_at' => null, 'renews' => false], $rows[$email]['current_plan']);
        }
    }

    public function test_customers_export_as_csv_and_excel_with_filters_permission_and_audit(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer, ['*']);
        $this->getJson('/api/v1/management/customers/export?format=csv')->assertForbidden();

        $this->admin();
        User::factory()->create(['name' => '=HYPERLINK("https://evil.test")', 'email' => 'formula@example.test']);
        User::factory()->create(['name' => 'Suspended <Person> & Co', 'email' => 'held@example.test', 'status' => 'suspended']);
        $this->getJson('/api/v1/management/customers/export?format=pdf')->assertUnprocessable();

        $csv = $this->get('/api/v1/management/customers/export?format=csv')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename="247bd-customers-', $csv->headers->get('Content-Disposition'));
        $content = $csv->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFID,Name,Email,Status,\"Email verified\",\"Short links\",Joined", $content);
        $this->assertStringContainsString($customer->email, $content);
        // A name that looks like a formula is exported as text.
        $this->assertStringContainsString('"\'=HYPERLINK(""https://evil.test"")"', $content);
        $this->assertSame(4, substr_count(trim($content), "\n") + 1);

        $filtered = $this->get('/api/v1/management/customers/export?format=csv&status=suspended&search=held')->assertOk()->getContent();
        $this->assertStringContainsString('held@example.test', $filtered);
        $this->assertStringNotContainsString($customer->email, $filtered);

        $xlsx = $this->get('/api/v1/management/customers/export?format=xlsx')->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($path, $xlsx->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('xl/workbook.xml'));
        $zip->close();
        unlink($path);
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString('Suspended &lt;Person&gt; &amp; Co', $sheet);
        $this->assertStringContainsString('formula@example.test', $sheet);
        $this->assertSame(4, substr_count($sheet, '<row>'));

        $log = AdminAuditLog::where('action', 'customers.exported')->latest('id')->first();
        $this->assertSame(3, AdminAuditLog::where('action', 'customers.exported')->count());
        $this->assertSame(['format' => 'xlsx', 'rows' => 3, 'filters' => []], $log->changes);
    }

    public function test_renewal_reminders_go_once_on_the_set_days_to_subscriptions_that_will_lapse(): void
    {
        // Midday in Dhaka, so day counts do not depend on the server's time zone.
        $this->travelTo('2027-01-10 06:00:00');
        // The real array mailer is used: the command treats a cancelled send as a failure, which a fake cannot report.
        $outbox = fn () => collect(Mail::mailer()->getSymfonyTransport()->messages())->map(fn ($sent) => $sent->getOriginalMessage());
        $plan = Plan::where('slug', 'pro')->first();
        $make = fn (int $daysLeft, array $extra = [], array $user = []) => Subscription::create($extra + [
            'user_id' => User::factory()->create($user)->id, 'plan_id' => $plan->id, 'status' => 'active', 'interval' => 'year', 'amount' => 9000, 'currency' => 'USD',
            'starts_at' => now()->addDays($daysLeft)->subYear(), 'ends_at' => now()->addDays($daysLeft),
        ]);
        $due = [];
        foreach ([30, 14, 7, 3, 1] as $days) {
            $due[$days] = $make($days);
        }
        $cancelling = $make(7, ['provider' => 'stripe', 'stripe_subscription_id' => 'sub_ending', 'cancel_at_period_end' => true]);
        $make(6);
        $make(7, ['provider' => 'stripe', 'stripe_subscription_id' => 'sub_auto']);
        $make(7, [], ['status' => 'suspended']);
        $make(7, ['status' => 'cancelled']);
        $make(30, ['interval' => 'month', 'starts_at' => now()->subDay(), 'amount' => 900]);
        $renewed = $make(3);
        Subscription::create(['user_id' => $renewed->user_id, 'plan_id' => $plan->id, 'status' => 'active', 'interval' => 'year', 'amount' => 9000, 'currency' => 'USD', 'starts_at' => now(), 'ends_at' => now()->addYear()]);

        $this->artisan('billing:send-renewal-reminders --dry-run')->assertSuccessful();
        $this->assertCount(0, $outbox());
        $this->artisan('billing:send-renewal-reminders')->expectsOutputToContain('sent: 6; failed: 0')->assertSuccessful();
        $this->artisan('billing:send-renewal-reminders')->expectsOutputToContain('sent: 0; failed: 0')->assertSuccessful();

        $this->assertCount(6, $outbox());
        $find = fn (Subscription $subscription) => $outbox()->first(fn ($message) => $message->getTo()[0]->getAddress() === $subscription->user->email);
        foreach ($due as $days => $subscription) {
            $this->assertSame('Your 247.bd Pro plan expires '.($days === 1 ? 'tomorrow' : "in $days days"), $find($subscription)->getSubject());
            $this->assertStringContainsString('Renew by email', $find($subscription)->getHtmlBody());
        }
        $this->assertStringContainsString('set to end on', $find($cancelling)->getHtmlBody());
        $this->assertSame(6, DB::table('subscription_reminders')->count());
        $this->assertSame(6, AdminAuditLog::where('action', 'subscription.reminder_sent')->count());

        $mail = new RenewalReminderMail($due[1]->load(['user', 'plan']), 1, ['site' => '247.bd', 'support_email' => 'support@247.bd', 'billing_url' => 'https://247.bd/dashboard/billing?renew=1', 'free_plan' => 'Starter', 'online' => true, 'resume' => false]);
        $mail->assertHasSubject('Your 247.bd Pro plan expires tomorrow');
        $mail->assertSeeInHtml('Renew now');
        $mail->assertSeeInHtml('https://247.bd/dashboard/billing?renew=1');
        $mail->assertSeeInHtml('USD 90.00 / year');
        $mail->assertSeeInHtml('11 January 2027');
        $mail->assertSeeInText('support@247.bd');

        // The next day brings no new reminder for the 7-day group, and an extended period is reminded afresh.
        $this->travel(1)->days();
        $due[7]->update(['ends_at' => now()->addDays(14)]);
        $this->artisan('billing:send-renewal-reminders')->assertSuccessful();
        $this->assertCount(7, $outbox());
        $this->assertSame('Your 247.bd Pro plan expires in 14 days', $outbox()->last()->getSubject());
        $this->assertSame($due[7]->user->email, $outbox()->last()->getTo()[0]->getAddress());
    }

    public function test_a_manual_subscription_near_its_end_can_be_renewed_through_stripe_from_the_end_of_the_paid_period(): void
    {
        config(['services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_example', 'services.stripe.webhook_secret' => 'whsec_example']);
        $plan = Plan::where('slug', 'pro')->first();
        $plan->update(['stripe_monthly_price_id' => 'price_pro_month']);
        $user = User::factory()->create(['stripe_customer_id' => 'cus_renew']);
        Sanctum::actingAs($user, ['*']);
        $subscription = Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => 'active', 'interval' => 'year', 'amount' => 9000, 'currency' => 'USD', 'starts_at' => now()->subMonths(6), 'ends_at' => now()->addMonths(6)]);
        Http::preventStrayRequests();
        Http::fake(['api.stripe.com/v1/subscriptions*' => Http::response(['data' => []]), 'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_renew', 'url' => 'https://checkout.stripe.com/renew'])]);

        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.renewal_available', false);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $plan->id, 'interval' => 'month'])->assertUnprocessable();

        $subscription->update(['ends_at' => now()->addDays(7)]);
        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.renewal_available', true);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $plan->id, 'interval' => 'month'])->assertOk()->assertJsonPath('data.url', 'https://checkout.stripe.com/renew');
        $request = Http::recorded()->last()[0];
        $this->assertSame((string) $subscription->fresh()->ends_at->getTimestamp(), (string) $request['subscription_data']['trial_end']);
    }

    public function test_an_unverified_customer_can_pay_and_is_reminded_of_an_unfinished_checkout(): void
    {
        config(['services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_example', 'services.stripe.webhook_secret' => 'whsec_example']);
        $plan = Plan::where('slug', 'pro')->first();
        $plan->update(['stripe_monthly_price_id' => 'price_pro_month', 'monthly_price' => 900]);
        $user = User::factory()->unverified()->create(['stripe_customer_id' => 'cus_unverified']);
        Sanctum::actingAs($user, ['*']);
        Http::preventStrayRequests();
        Http::fake([
            'api.stripe.com/v1/subscriptions*' => Http::response(['data' => []]),
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_pending', 'url' => 'https://checkout.stripe.com/pending']),
        ]);

        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.pending_checkout', null);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $plan->id, 'interval' => 'month'])->assertOk()->assertJsonPath('data.url', 'https://checkout.stripe.com/pending');
        // Paying does not unlock the workspace: that still waits for a confirmed email address.
        $this->getJson('/api/v1/dashboard')->assertForbidden();

        $this->getJson('/api/v1/billing')->assertOk()
            ->assertJsonPath('data.pending_checkout.plan_id', $plan->id)
            ->assertJsonPath('data.pending_checkout.interval', 'month')
            ->assertJsonPath('data.pending_checkout.amount', 900);

        // Once a subscription follows the checkout there is nothing left to remind about.
        $subscription = Subscription::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'status' => 'active', 'interval' => 'month', 'amount' => 900, 'currency' => 'USD', 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.pending_checkout', null);
        $this->deleteJson('/api/v1/billing/checkout')->assertOk();
        $this->assertDatabaseHas('billing_checkouts', ['user_id' => $user->id]);

        $subscription->delete();
        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.pending_checkout.plan_name', $plan->name);
        $this->deleteJson('/api/v1/billing/checkout')->assertOk();
        $this->assertDatabaseMissing('billing_checkouts', ['user_id' => $user->id]);
        $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.pending_checkout', null);
    }

    public function test_a_paid_plan_without_a_linked_stripe_price_gets_one_at_checkout(): void
    {
        config(['services.stripe.enabled' => true, 'services.stripe.secret' => 'sk_test_example', 'services.stripe.webhook_secret' => 'whsec_example']);
        $plan = Plan::where('slug', 'pro')->first();
        $plan->update(['stripe_monthly_price_id' => 'price_pro_month', 'stripe_yearly_price_id' => null, 'monthly_price' => 900, 'yearly_price' => 9000]);
        $free = Plan::where('is_default', true)->first();
        $listed = collect($this->getJson('/api/v1/plans')->assertOk()->json('data'))->keyBy('id');
        $this->assertTrue($listed[$plan->id]['checkout_yearly']);
        $this->assertFalse($listed[$free->id]['checkout_monthly']);

        Sanctum::actingAs(User::factory()->create(['stripe_customer_id' => 'cus_new']), ['*']);
        Http::preventStrayRequests();
        Http::fake([
            'api.stripe.com/v1/subscriptions*' => Http::response(['data' => []]),
            'api.stripe.com/v1/prices/price_pro_month' => Http::response(['id' => 'price_pro_month', 'product' => 'prod_pro']),
            'api.stripe.com/v1/prices' => Http::response(['id' => 'price_pro_year']),
            'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_year', 'url' => 'https://checkout.stripe.com/year']),
        ]);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $plan->id, 'interval' => 'year'])->assertOk()->assertJsonPath('data.url', 'https://checkout.stripe.com/year');

        $this->assertSame('price_pro_year', $plan->fresh()->stripe_yearly_price_id);
        $created = Http::recorded(fn ($request) => $request->url() === 'https://api.stripe.com/v1/prices' && $request->method() === 'POST');
        $this->assertCount(1, $created);
        $this->assertSame(['currency' => 'usd', 'unit_amount' => 9000, 'recurring' => ['interval' => 'year'], 'metadata' => ['plan_id' => $plan->id], 'product' => 'prod_pro'], $created->first()[0]->data());
        $this->assertSame('price_pro_year', Http::recorded()->last()[0]['line_items'][0]['price']);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => $free->id, 'interval' => 'month'])->assertUnprocessable();
    }

    public function test_developer_api_and_branding_removal_follow_the_customers_plan(): void
    {
        $billing = app(\App\Services\BillingService::class);
        $free = User::factory()->create();
        $paid = User::factory()->create();
        $pro = Plan::where('slug', 'pro')->first();
        Subscription::create(['user_id' => $paid->id, 'plan_id' => $pro->id, 'status' => 'active', 'interval' => 'month', 'amount' => 900, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
        $this->assertFalse($billing->allows($free, 'api_access'));
        $this->assertFalse($billing->allows($free, 'remove_branding'));
        $this->assertTrue($billing->allows($paid, 'api_access'));
        $this->assertTrue($billing->allows($paid, 'remove_branding'));
        // Features that are not built yet are never granted, whatever the plan lists.
        $this->assertFalse($billing->allows($paid, 'custom_domain'));
        $this->assertTrue($billing->allows(User::factory()->create(['role' => 'superadmin']), 'api_access'));

        // Signed-in sessions: only the paid plan can create tokens.
        Sanctum::actingAs($free, ['*']);
        $this->getJson('/api/v1/api-tokens')->assertOk()->assertJsonPath('meta.api_access', false);
        $this->postJson('/api/v1/api-tokens', ['name' => 'Blocked'])->assertForbidden();
        $this->getJson('/api/v1/links')->assertOk();
        Sanctum::actingAs($paid, ['*']);
        $this->getJson('/api/v1/api-tokens')->assertOk()->assertJsonPath('meta.api_access', true);
        $this->postJson('/api/v1/api-tokens', ['name' => 'Automation'])->assertCreated();

        // Real developer tokens: a free account's existing token stops working, a paid one keeps working.
        $this->app['auth']->forgetGuards();
        $freeToken = $free->createToken('Old', ['links:read', 'links:write', 'analytics:read'])->plainTextToken;
        $paidToken = $paid->createToken('Live', ['links:read', 'links:write', 'analytics:read'])->plainTextToken;
        $this->withToken($freeToken)->getJson('/api/v1/links')->assertForbidden()->assertJsonPath('message', 'API access is not included in your plan. Upgrade to use API tokens.');
        $this->app['auth']->forgetGuards();
        $this->withToken($paidToken)->getJson('/api/v1/links')->assertOk();
    }

    public function test_customer_cannot_edit_admins_and_suspension_revokes_tokens(): void
    {
        $admin = $this->admin();
        $this->patchJson('/api/v1/management/customers/'.$admin->id, ['name' => 'Changed', 'status' => 'suspended'])->assertUnprocessable();
        $customer = User::factory()->create();
        $customer->createToken('web');
        $this->patchJson('/api/v1/management/customers/'.$customer->id, ['name' => 'Member', 'status' => 'suspended', 'role' => 'superadmin'])->assertOk();
        $this->assertSame('user', $customer->fresh()->role);
        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_public_pricing_hides_private_and_archived_plans_and_checkout_is_disabled(): void
    {
        Plan::where('slug', 'business')->update(['is_public' => false]);
        Plan::where('slug', 'pro')->update(['is_active' => false]);
        $response = $this->getJson('/api/v1/plans')->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.checkout_monthly', false);
        $this->assertArrayNotHasKey('stripe_monthly_price_id', $response->json('data.0'));
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/v1/billing/checkout', ['plan_id' => Plan::first()->id, 'interval' => 'month'])->assertStatus(503);
    }

    public function test_default_plan_is_protected_and_link_limit_is_enforced_without_deleting_links(): void
    {
        $customer = User::factory()->create();
        $plan = Plan::where('is_default', true)->first();
        $plan->update(['link_limit' => 1]);
        Link::factory()->for($customer)->create();
        Sanctum::actingAs($customer, ['*']);
        $this->postJson('/api/v1/links', ['destination_url' => 'https://example.com/new'])->assertUnprocessable()->assertJsonValidationErrors('plan');
        $this->assertSame(1, $customer->links()->count());
        $this->admin();
        $data = $plan->toArray();
        $data['is_active'] = false;
        $this->putJson('/api/v1/management/plans/'.$plan->id, $data)->assertUnprocessable();
    }

    public function test_billing_history_is_scoped_and_internal_notes_are_hidden(): void
    {
        $this->admin();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->postJson('/api/v1/management/subscriptions', $this->agreement($first))->assertCreated();
        $this->postJson('/api/v1/management/subscriptions', $this->agreement($second))->assertCreated();
        Sanctum::actingAs($first, ['*']);
        $response = $this->getJson('/api/v1/billing')->assertOk()->assertJsonCount(1, 'data.history');
        $response->assertJsonPath('data.history.0.user_id', $first->id);
        $this->assertArrayNotHasKey('notes', $response->json('data.history.0'));
    }

    public function test_stripe_webhook_rejects_forged_and_expired_signatures_and_is_idempotent(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_test');
        config()->set('services.stripe.secret', 'sk_test_example');
        $customer = User::factory()->create(['stripe_customer_id' => 'cus_test']);
        $plan = Plan::where('slug', 'pro')->first();
        $plan->update(['stripe_monthly_price_id' => 'price_test']);
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'sub_test', 'customer' => 'cus_test', 'status' => 'active', 'current_period_start' => time() - 60, 'current_period_end' => time() + 3600, 'cancel_at_period_end' => false, 'items' => ['data' => [['quantity' => 1, 'price' => ['id' => 'price_test', 'unit_amount' => 1200, 'currency' => 'usd', 'recurring' => ['interval' => 'month']]]]]])]);
        $payload = json_encode(['id' => 'evt_test', 'type' => 'customer.subscription.updated', 'data' => ['object' => ['id' => 'sub_test', 'customer' => 'cus_test']]]);
        $this->call('POST', '/api/v1/billing/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.time().',v1=forged'], $payload)->assertStatus(400);
        $old = time() - 600;
        $this->call('POST', '/api/v1/billing/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't='.$old.',v1='.hash_hmac('sha256', $old.'.'.$payload, 'whsec_test')], $payload)->assertStatus(400);
        $header = 't='.time().',v1='.hash_hmac('sha256', time().'.'.$payload, 'whsec_test');
        for ($i = 0; $i < 2; $i++) {
            $this->call('POST', '/api/v1/billing/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $header], $payload)->assertOk();
        }
        $this->assertSame(1, Subscription::where('user_id', $customer->id)->count());
        $this->assertSame(1, DB::table('stripe_events')->count());
        Http::assertSentCount(1);
    }

    public function test_console_provisions_owner_without_replacing_existing_password(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $hash = $user->password;
        $this->artisan('admin:provision', ['email' => $user->email])->assertSuccessful();
        $this->assertSame('superadmin', $user->fresh()->role);
        $this->assertSame($hash, $user->fresh()->password);
    }
}
