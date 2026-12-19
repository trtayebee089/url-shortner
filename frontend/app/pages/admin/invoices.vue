<script setup lang="ts">
import type { Invoice, InvoiceInput } from '~/types/billing'
import { money, billingDate } from '~/utils/billing'
import { invoiceBadge, invoiceDate, invoiceDateLabel, saveInvoicePdf } from '~/utils/invoices'

definePageMeta({ layout: 'admin', middleware: 'management' })
const route = useRoute()
const { requestBlob } = useApi()
const { rows, pagination, pending, error, refresh, page, search, status, message, failure, saving, mutate } = await useManagement<Invoice>('invoices')
const searchInput = ref('')
const editing = ref(Boolean(Number(route.query.customer)))
const draft = ref<Invoice | null>(null)
const initialCustomer = ref(Number(route.query.customer) || 0)
const initialSubscription = ref(Number(route.query.subscription) || 0)
const viewing = ref<Invoice | null>(null)
const action = ref<{ type: 'issue' | 'send' | 'paid' | 'void'; invoice: Invoice } | null>(null)
const paymentReference = ref('')
const paidDate = ref(invoiceDate())
const downloading = ref<number | null>(null)

function edit(invoice: Invoice | null) {
  failure.value = ''
  message.value = ''
  draft.value = invoice
  initialCustomer.value = 0
  initialSubscription.value = 0
  viewing.value = null
  editing.value = true
  if (import.meta.client) window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function save(payload: InvoiceInput) {
  const path = draft.value ? `management/invoices/${draft.value.id}` : 'management/invoices'
  if (await mutate(path, payload, draft.value ? 'PUT' : 'POST')) await closeEditor()
}

async function closeEditor() {
  editing.value = false
  failure.value = ''
  if (route.query.customer || route.query.subscription) await navigateTo('/admin/invoices', { replace: true })
}

function begin(type: 'issue' | 'send' | 'paid' | 'void', invoice: Invoice) {
  failure.value = ''
  viewing.value = null
  action.value = { type, invoice }
  paymentReference.value = ''
  paidDate.value = invoiceDate()
}

async function confirm() {
  if (!action.value) return
  const { type, invoice } = action.value
  const body = type === 'paid' ? { paid_at: paidDate.value, payment_reference: paymentReference.value } : undefined
  if (await mutate(`management/invoices/${invoice.id}/${type}`, body)) action.value = null
  else if (type === 'send') await refresh()
}

async function download(invoice: Invoice) {
  downloading.value = invoice.id
  failure.value = ''
  try {
    const blob = await requestBlob(`management/invoices/${invoice.id}/download`)
    saveInvoicePdf(blob, invoice)
  } catch {
    failure.value = 'Unable to download this invoice. Try again.'
  } finally {
    downloading.value = null
  }
}

const actionTitle = computed(() => {
  if (!action.value) return ''
  const labels = { issue: 'Issue invoice', send: 'Send invoice', paid: 'Mark invoice paid', void: 'Void invoice' }
  return labels[action.value.type]
})
</script>

<template>
  <div>
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="page-title">Invoices</h1>
        <p class="mt-2 text-text-secondary">Create and issue customer invoices, send PDFs, and track payment status.</p>
      </div>
      <button v-if="!editing" class="btn-primary" @click="edit(null)">+ Create invoice</button>
    </div>
    <p v-if="message" class="mt-5 rounded-lg bg-success-bg p-3 text-sm text-success" role="status">{{ message }}</p>
    <p v-if="failure && !editing && !action" class="mt-5 rounded-lg bg-danger-bg p-3 text-sm text-danger" role="alert">{{ failure }}</p>
    <InvoiceForm v-if="editing" :key="draft?.id || 'new'" class="mt-6" :invoice="draft" :initial-customer="initialCustomer" :initial-subscription="initialSubscription" :saving="saving" :failure="failure" @save="save" @cancel="closeEditor" />
    <template v-else>
      <form class="my-6 flex flex-wrap gap-3" @submit.prevent="search=searchInput;page=1">
        <input v-model="searchInput" class="input max-w-sm" placeholder="Invoice number, customer name or email" aria-label="Search invoices">
        <select v-model="status" class="input w-auto" aria-label="Invoice status" @change="page=1">
          <option value="">All statuses</option>
          <option v-for="item in ['draft', 'issued', 'overdue', 'paid', 'void']" :key="item" :value="item">{{ item }}</option>
        </select>
        <button class="btn-secondary">Search</button>
      </form>
      <div class="surface overflow-hidden">
        <LoadingState v-if="pending" />
        <p v-else-if="error" class="p-8" role="alert">Unable to load invoices. <button class="text-brand" @click="refresh()">Retry</button></p>
        <div v-else class="overflow-x-auto">
          <table class="admin-table">
            <thead><tr><th>Invoice</th><th>Customer</th><th>Subscription</th><th>Due date</th><th>Total</th><th>Status</th><th>Email</th><th>Actions</th></tr></thead>
            <tbody>
              <tr v-for="invoice in rows" :key="invoice.id">
                <td><button class="font-semibold text-brand" @click="viewing=invoice">{{ invoice.number }}</button><p class="mt-1 text-xs text-text-muted">{{ invoiceDateLabel(invoice.invoice_date) }}</p></td>
                <td><p class="font-medium">{{ invoice.customer_name }}</p><p class="text-xs text-text-muted">{{ invoice.customer_email }}</p></td>
                <td class="min-w-40 text-xs">{{ invoice.subscription_description || '—' }}</td>
                <td>{{ invoiceDateLabel(invoice.due_date) }}</td>
                <td class="whitespace-nowrap font-semibold">{{ money(invoice.total, invoice.currency) }}</td>
                <td><span :class="invoiceBadge(invoice.effective_status)">{{ invoice.effective_status }}</span></td>
                <td>
                  <span v-if="invoice.last_delivery_status === 'failed'" class="text-xs text-danger">Last attempt failed</span>
                  <span v-else-if="invoice.last_delivery_status === 'pending'" class="text-xs text-warning">Unconfirmed attempt</span>
                  <span v-else-if="invoice.last_sent_at" class="text-xs text-success">Accepted {{ billingDate(invoice.last_sent_at) }}</span>
                  <span v-else class="text-xs text-text-muted">—</span>
                </td>
                <td>
                  <div class="flex min-w-40 flex-wrap gap-x-3 gap-y-2 text-xs">
                    <button class="text-brand" @click="viewing=invoice">View</button>
                    <button v-if="invoice.status==='draft'" class="text-brand" @click="edit(invoice)">Edit</button>
                    <button v-if="invoice.status==='draft'" class="text-brand" @click="begin('issue', invoice)">Issue</button>
                    <button v-if="invoice.status!=='void'" class="text-brand" @click="begin('send', invoice)">{{ invoice.send_count ? 'Resend' : 'Send' }}</button>
                    <button class="text-brand" :disabled="downloading===invoice.id" @click="download(invoice)">{{ downloading===invoice.id ? 'Downloading…' : 'PDF' }}</button>
                    <button v-if="invoice.status==='issued'" class="text-success" @click="begin('paid', invoice)">Mark paid</button>
                    <button v-if="['issued', 'draft'].includes(invoice.status)" class="text-danger" @click="begin('void', invoice)">Void</button>
                  </div>
                </td>
              </tr>
              <tr v-if="!rows.length"><td colspan="8" class="py-12 text-center">No invoices match your filters.</td></tr>
            </tbody>
          </table>
        </div>
        <AdminPagination v-if="pagination" :current="pagination.current_page" :last="pagination.last_page" :total="pagination.total" :pending="pending" @change="page=$event" />
      </div>
    </template>

    <AdminDialog v-if="viewing" :title="viewing.number" @close="viewing=null">
      <div class="space-y-4 text-sm">
        <div class="flex justify-between gap-3"><span :class="invoiceBadge(viewing.effective_status)">{{ viewing.effective_status }}</span><strong>{{ money(viewing.total, viewing.currency) }}</strong></div>
        <dl class="grid grid-cols-2 gap-3 rounded-lg bg-surface2 p-4">
          <div><dt class="text-text-muted">Customer</dt><dd>{{ viewing.customer_name }}</dd><dd class="break-all">{{ viewing.customer_email }}</dd></div>
          <div><dt class="text-text-muted">Subscription</dt><dd>{{ viewing.subscription_description || 'General invoice' }}</dd></div>
          <div><dt class="text-text-muted">Invoice date</dt><dd>{{ invoiceDateLabel(viewing.invoice_date) }}</dd></div>
          <div><dt class="text-text-muted">Due date</dt><dd>{{ invoiceDateLabel(viewing.due_date) }}</dd></div>
          <div v-if="viewing.billing_address"><dt class="text-text-muted">Billing address</dt><dd class="whitespace-pre-wrap">{{ viewing.billing_address }}</dd></div>
          <div v-if="viewing.customer_tax_id"><dt class="text-text-muted">Tax ID</dt><dd>{{ viewing.customer_tax_id }}</dd></div>
          <div><dt class="text-text-muted">Email accepted</dt><dd>{{ viewing.send_count }} time(s)</dd><dd>{{ billingDate(viewing.last_sent_at) }}</dd></div>
          <div v-if="viewing.paid_at"><dt class="text-text-muted">Payment</dt><dd>{{ billingDate(viewing.paid_at) }} · {{ viewing.payment_reference }}</dd></div>
        </dl>
        <table class="w-full text-left">
          <thead class="border-b border-border"><tr><th class="py-2">Description</th><th>Qty</th><th class="text-right">Amount</th></tr></thead>
          <tbody><tr v-for="(item, index) in viewing.items" :key="index" class="border-b border-border"><td class="py-3">{{ item.description }}</td><td>{{ item.quantity }}</td><td class="text-right">{{ money(item.amount, viewing.currency) }}</td></tr></tbody>
        </table>
        <dl class="ml-auto max-w-xs space-y-2">
          <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ money(viewing.subtotal, viewing.currency) }}</dd></div>
          <div class="flex justify-between"><dt>Discount</dt><dd>{{ money(viewing.discount_amount, viewing.currency) }}</dd></div>
          <div class="flex justify-between"><dt>Tax ({{ viewing.tax_rate / 100 }}%)</dt><dd>{{ money(viewing.tax_amount, viewing.currency) }}</dd></div>
          <div class="flex justify-between border-t border-border pt-2 font-bold"><dt>Total</dt><dd>{{ money(viewing.total, viewing.currency) }}</dd></div>
        </dl>
        <p v-if="viewing.notes" class="whitespace-pre-wrap rounded-lg bg-surface2 p-3">{{ viewing.notes }}</p>
        <p v-if="failure" role="alert" class="text-danger">{{ failure }}</p>
        <div class="flex flex-wrap justify-end gap-2">
          <button v-if="viewing.status==='draft'" class="btn-secondary" @click="edit(viewing)">Edit draft</button>
          <button class="btn-secondary" :disabled="downloading!==null" @click="download(viewing)">Download PDF</button>
          <button v-if="viewing.status!=='void'" class="btn-primary" @click="begin('send', viewing)">Send invoice</button>
        </div>
      </div>
    </AdminDialog>
    <AdminDialog v-if="action" :title="actionTitle" @close="!saving && (action=null)">
      <form class="space-y-4" @submit.prevent="confirm">
        <p class="text-sm font-semibold">{{ action.invoice.number }} · {{ money(action.invoice.total, action.invoice.currency) }}</p>
        <p v-if="action.type==='issue'" class="text-sm text-text-secondary">Issue the invoice so the customer can view and download it. Issuing locks the financial details.</p>
        <p v-if="action.type==='send'" class="text-sm text-text-secondary">Send this invoice as a PDF attachment to {{ action.invoice.customer_email }}. A draft will be issued first.</p>
        <template v-if="action.type==='paid'">
          <p class="text-sm text-text-secondary">Record the payment status of this invoice. This does not charge the customer or change their subscription.</p>
          <label class="label">Payment received on<input v-model="paidDate" class="input mt-2" type="date" :max="invoiceDate()" required></label>
          <label class="label">Payment reference<input v-model="paymentReference" class="input mt-2" required maxlength="150" placeholder="Bank transfer, manual payment, or Stripe reference"></label>
        </template>
        <p v-if="action.type==='void'" class="text-sm text-text-secondary">Void this unpaid invoice and retain its history. No refund or subscription change will be made.</p>
        <p v-if="failure" class="text-sm text-danger" role="alert">{{ failure }}</p>
        <div class="flex justify-end gap-3">
          <button type="button" class="btn-secondary" :disabled="saving" @click="action=null">Cancel</button>
          <button :class="action.type==='void'?'btn-danger':'btn-primary'" :disabled="saving">{{ saving ? 'Processing…' : actionTitle }}</button>
        </div>
      </form>
    </AdminDialog>
  </div>
</template>
