<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\BillingService;
use App\Services\InvoicePdf;
use App\Services\PlatformSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class InvoiceController extends Controller
{
    public function __construct(private BillingService $billing, private InvoicePdf $pdf) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:180',
            'status' => 'nullable|in:draft,issued,overdue,paid,void',
            'user_id' => 'nullable|integer|min:1',
            'subscription_id' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1',
        ]);
        $query = Invoice::query();
        if ($search = $filters['search'] ?? null) {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_email', 'like', '%'.$search.'%');
            });
        }
        if ($status = $filters['status'] ?? null) {
            if ($status === 'overdue') {
                $query->where('status', 'issued')->where('due_date', '<', today()->toDateString());
            } else {
                $query->where('status', $status);
                if ($status === 'issued') {
                    $query->where('due_date', '>=', today()->toDateString());
                }
            }
        }
        if ($customer = $filters['user_id'] ?? null) {
            $query->where('user_id', $customer);
        }
        if ($subscription = $filters['subscription_id'] ?? null) {
            $query->where('subscription_id', $subscription);
        }

        return response()->json(['data' => $query->latest('id')->paginate(20)]);
    }

    public function show(Invoice $invoice)
    {
        return response()->json(['data' => $invoice]);
    }

    public function recipientsIndex(Request $request)
    {
        $filters = $request->validate(['search' => 'nullable|string|max:180', 'page' => 'nullable|integer|min:1']);
        $recipients = $this->recipients();
        if ($search = $filters['search'] ?? null) {
            $recipients->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }

        return response()->json(['data' => $recipients->latest('id')->paginate(20, ['id', 'name', 'email', 'role', 'status', 'created_at'])]);
    }

    public function recipient(User $user)
    {
        abort_unless($this->recipients()->whereKey($user->id)->exists(), 404);

        return response()->json(['data' => [
            'user' => $user->only(['id', 'name', 'email', 'role', 'status', 'created_at']),
            'subscriptions' => Subscription::with('plan')->where('user_id', $user->id)->latest('id')->get(),
        ]]);
    }

    public function store(Request $request, PlatformSettings $settings)
    {
        $data = $this->invoiceData($request);
        $site = $settings->values('site');
        $invoice = DB::transaction(function () use ($request, $data, $site) {
            $invoice = Invoice::create($data + [
                'created_by' => $request->user()->id,
                'issuer_name' => $site['name'],
                'issuer_email' => $site['support_email'],
                'issuer_address' => $site['address'] ?: null,
            ]);
            $invoice->update(['number' => sprintf('INV-%s-%06d', now()->format('Y'), $invoice->id)]);
            $this->billing->audit($request->user(), 'invoice.created', 'invoice', $invoice->id, ['number' => $invoice->number, 'total' => $invoice->total, 'currency' => $invoice->currency]);

            return $invoice->fresh();
        });

        return response()->json(['data' => $invoice, 'message' => 'Invoice draft created.'], 201);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $request->validate(['version' => 'required|integer|min:1']);
        $data = $this->invoiceData($request);
        $invoice = DB::transaction(function () use ($request, $invoice, $data) {
            $current = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->status === 'draft', 409, 'Issued invoices are retained as financial records. Create a new draft to make corrections.');
            abort_unless($current->version === $request->integer('version'), 409, 'This draft has changed. Refresh it before saving.');
            $before = $current->only(['user_id', 'subscription_id', 'currency', 'subtotal', 'tax_amount', 'discount_amount', 'total']);
            $current->update($data + ['version' => $current->version + 1]);
            $this->billing->audit($request->user(), 'invoice.updated', 'invoice', $current->id, ['before' => $before, 'after' => $current->only(array_keys($before))]);

            return $current->fresh();
        });

        return response()->json(['data' => $invoice, 'message' => 'Invoice draft updated.']);
    }

    public function issue(Request $request, Invoice $invoice)
    {
        $invoice = DB::transaction(function () use ($request, $invoice) {
            $current = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($current->status === 'draft', 409, 'Only a draft can be issued.');
            $this->issueDraft($request->user(), $current);

            return $current->fresh();
        });

        return response()->json(['data' => $invoice, 'message' => 'Invoice issued.']);
    }

    public function send(Request $request, Invoice $invoice)
    {
        abort_if(in_array(config('mail.default'), ['log', 'array'], true), 503, 'Email delivery is disabled. Configure a working mail provider in Settings before sending.');
        $lock = Cache::lock('invoice-send:'.$invoice->id, 120);
        abort_unless($lock->get(), 409, 'An email for this invoice is already being sent.');
        try {
            $invoice = DB::transaction(function () use ($request, $invoice) {
                $current = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                abort_if($current->status === 'void', 409, 'A void invoice cannot be sent.');
                $this->ensureNotSending($current);
                if ($current->status === 'draft') {
                    $this->issueDraft($request->user(), $current);
                }
                $current->update(['last_send_attempt_at' => now(), 'last_delivery_status' => 'pending']);
                $this->billing->audit($request->user(), 'invoice.send_requested', 'invoice', $current->id, []);

                return $current->fresh();
            });

            try {
                $pdf = $this->pdf->render($invoice);
                $sent = Mail::to($invoice->customer_email)->send(new InvoiceMail($invoice, $pdf));
                // Some mailers return null when a sending event cancels delivery.
                if ($sent === null) {
                    throw new \RuntimeException('Email sending was cancelled.');
                }
            } catch (Throwable $exception) {
                DB::transaction(function () use ($request, $invoice, $exception) {
                    $invoice->update(['last_delivery_status' => 'failed']);
                    // Transport exceptions may contain SMTP credentials; keep only the class.
                    $this->billing->audit($request->user(), 'invoice.send_failed', 'invoice', $invoice->id, ['error_type' => $exception::class]);
                });

                return response()->json(['data' => $invoice->fresh(), 'message' => 'Invoice is issued, but the email could not be submitted. Check the mail provider and retry.'], 502);
            }

            DB::transaction(function () use ($request, $invoice) {
                $invoice->update(['last_delivery_status' => 'accepted', 'last_sent_at' => now(), 'send_count' => $invoice->send_count + 1]);
                $this->billing->audit($request->user(), 'invoice.sent', 'invoice', $invoice->id, ['send_count' => $invoice->send_count]);
            });

            return response()->json(['data' => $invoice->fresh(), 'message' => 'Invoice email accepted by the configured mail provider.']);
        } finally {
            $lock->release();
        }
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'paid_at' => 'required|date_format:Y-m-d|before_or_equal:today',
            'payment_reference' => 'required|string|max:150',
        ]);
        $invoice = DB::transaction(function () use ($request, $invoice, $data) {
            $current = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->ensureNotSending($current);
            abort_unless($current->status === 'issued', 409, 'Only an issued invoice can be marked paid.');
            $current->update(['status' => 'paid', 'paid_at' => $data['paid_at'], 'payment_reference' => $data['payment_reference'], 'version' => $current->version + 1]);
            $this->billing->audit($request->user(), 'invoice.paid', 'invoice', $current->id, ['paid_at' => $data['paid_at'], 'payment_reference' => $data['payment_reference']]);

            return $current->fresh();
        });

        return response()->json(['data' => $invoice, 'message' => 'Invoice marked paid. No charge or subscription change was made.']);
    }

    public function void(Request $request, Invoice $invoice)
    {
        $invoice = DB::transaction(function () use ($request, $invoice) {
            $current = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->ensureNotSending($current);
            abort_unless(in_array($current->status, ['draft', 'issued'], true), 409, 'Only a draft or unpaid invoice can be voided.');
            $current->update(['status' => 'void', 'voided_at' => now(), 'version' => $current->version + 1]);
            $this->billing->audit($request->user(), 'invoice.voided', 'invoice', $current->id, []);

            return $current->fresh();
        });

        return response()->json(['data' => $invoice, 'message' => 'Invoice voided. Its record is retained.']);
    }

    public function download(Invoice $invoice)
    {
        return $this->pdfResponse($invoice);
    }

    public function customerIndex(Request $request)
    {
        return response()->json(['data' => Invoice::where('user_id', $request->user()->id)->whereNotNull('issued_at')
            ->latest('id')->paginate(20, ['id', 'number', 'status', 'invoice_date', 'due_date', 'currency', 'total'])]);
    }

    public function customerDownload(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id && $invoice->issued_at, 404);

        return $this->pdfResponse($invoice);
    }

    private function invoiceData(Request $request): array
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'subscription_id' => 'nullable|integer|exists:subscriptions,id',
            'customer_name' => 'required|string|max:120',
            'billing_address' => 'nullable|string|max:1000',
            'customer_tax_id' => 'nullable|string|max:100',
            'invoice_date' => 'required|date_format:Y-m-d',
            'due_date' => 'required|date_format:Y-m-d|after_or_equal:invoice_date',
            'currency' => 'required|in:USD,EUR,GBP,BDT',
            'items' => 'required|array|min:1|max:30',
            'items.*.description' => 'required|string|max:240',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.unit_price' => 'required|integer|min:0|max:100000000',
            'discount_amount' => 'required|integer|min:0|max:100000000',
            'tax_rate' => 'required|integer|min:0|max:10000',
            'notes' => 'nullable|string|max:2000',
        ]);
        $customer = $this->recipients()->whereKey($data['user_id'])->first();
        if (! $customer) {
            throw ValidationException::withMessages(['user_id' => 'Select a customer or an account with existing subscription history.']);
        }
        $subscription = isset($data['subscription_id']) ? Subscription::with('plan')->findOrFail($data['subscription_id']) : null;
        if ($subscription && ($subscription->user_id !== $customer->id || $subscription->currency !== $data['currency'])) {
            throw ValidationException::withMessages(['subscription_id' => 'Select a subscription belonging to the customer with the same invoice currency.']);
        }
        $data['items'] = array_map(fn ($item) => [
            'description' => $item['description'],
            'quantity' => (int) $item['quantity'],
            'unit_price' => (int) $item['unit_price'],
            'amount' => $item['quantity'] * $item['unit_price'],
        ], $data['items']);
        $subtotal = array_sum(array_column($data['items'], 'amount'));
        if ($subtotal > 100000000 || $data['discount_amount'] > $subtotal) {
            throw ValidationException::withMessages(['discount_amount' => 'The subtotal must be at most 1,000,000 and the discount cannot exceed the subtotal.']);
        }
        $net = $subtotal - $data['discount_amount'];
        $tax = intdiv($net * $data['tax_rate'] + 5000, 10000);

        return array_replace($data, [
            'user_id' => $customer->id,
            'subscription_id' => $subscription?->id,
            'subscription_description' => $subscription ? $subscription->plan->name.' ('.$subscription->interval.') · '.$subscription->starts_at->toDateString().' to '.$subscription->ends_at->toDateString() : null,
            'customer_email' => $customer->email,
            'billing_address' => $data['billing_address'] ?? null,
            'customer_tax_id' => $data['customer_tax_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total' => $net + $tax,
        ]);
    }

    private function issueDraft(User $actor, Invoice $invoice): void
    {
        $invoice->update(['status' => 'issued', 'issued_at' => now(), 'version' => $invoice->version + 1]);
        $this->billing->audit($actor, 'invoice.issued', 'invoice', $invoice->id, []);
    }

    private function recipients(): Builder
    {
        // A customer may later become staff while retaining their subscription.
        return User::query()->where(function ($query) {
            $query->where('role', 'user')->orWhereExists(function ($subscriptions) {
                $subscriptions->selectRaw('1')->from('subscriptions')->whereColumn('subscriptions.user_id', 'users.id');
            });
        });
    }

    private function ensureNotSending(Invoice $invoice): void
    {
        abort_if($invoice->last_delivery_status === 'pending' && $invoice->last_send_attempt_at?->gt(now()->subMinutes(2)), 409, 'Wait for the current email attempt to finish.');
    }

    private function pdfResponse(Invoice $invoice)
    {
        return response($this->pdf->render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
