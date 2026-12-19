<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { Customer, Invoice, InvoiceInput, Page, Subscription } from '~/types/billing'
import { money, billingDate } from '~/utils/billing'
import { invoiceDate, minorUnits } from '~/utils/invoices'

const props = defineProps<{
  invoice: Invoice | null
  initialCustomer?: number
  initialSubscription?: number
  saving: boolean
  failure: string
}>()
const emit = defineEmits<{ save: [payload: InvoiceInput]; cancel: [] }>()
const { request } = useApi()
const original = props.invoice
const form = reactive({
  user_id: original?.user_id || props.initialCustomer || 0,
  subscription_id: original?.subscription_id || 0,
  customer_name: original?.customer_name || '',
  billing_address: original?.billing_address || '',
  customer_tax_id: original?.customer_tax_id || '',
  invoice_date: original?.invoice_date || invoiceDate(),
  due_date: original?.due_date || invoiceDate(14),
  currency: original?.currency || 'USD',
  items: original?.items.map(item => ({ description: item.description, quantity: item.quantity, unit_price: item.unit_price / 100 })) || [{ description: '', quantity: 1, unit_price: 0 }],
  discount: (original?.discount_amount || 0) / 100,
  tax: (original?.tax_rate || 0) / 100,
  notes: original?.notes || '',
})
const search = ref('')
const customers = ref<Customer[]>([])
const subscriptions = ref<Subscription[]>([])
const customer = ref<Customer | null>(null)
const finding = ref(false)
const loadingCustomer = ref(false)
const lookupError = ref('')
const selectedSubscription = computed(() => subscriptions.value.find(item => item.id === form.subscription_id))
const subtotal = computed(() => form.items.reduce((total, item) => total + item.quantity * minorUnits(item.unit_price), 0))
const net = computed(() => Math.max(0, subtotal.value - minorUnits(form.discount)))
const taxAmount = computed(() => Math.round(net.value * minorUnits(form.tax) / 10000))
const total = computed(() => net.value + taxAmount.value)

async function findCustomers() {
  finding.value = true
  lookupError.value = ''
  try {
    const response = await request<ApiEnvelope<Page<Customer>>>('management/invoices/customers', { query: { search: search.value || undefined } })
    customers.value = response.data.data
    if (customer.value && !customers.value.some(item => item.id === customer.value?.id)) customers.value.unshift(customer.value)
  } catch {
    lookupError.value = 'Unable to find customers. Please try again.'
  } finally {
    finding.value = false
  }
}

async function loadCustomer(preserve = false, prefill = false) {
  const id = form.user_id
  if (!id) return
  loadingCustomer.value = true
  lookupError.value = ''
  if (!preserve) {
    form.subscription_id = 0
    customer.value = null
    subscriptions.value = []
  }
  try {
    const response = await request<ApiEnvelope<{ user: Customer; subscriptions: Subscription[] }>>(`management/invoices/customers/${id}`)
    if (form.user_id !== id) return
    customer.value = response.data.user
    subscriptions.value = response.data.subscriptions
    if (!customers.value.some(item => item.id === id)) customers.value.unshift(customer.value)
    if (!preserve) {
      form.customer_name = customer.value.name
      form.billing_address = ''
      form.customer_tax_id = ''
    }
    if (prefill && !original && props.initialSubscription && subscriptions.value.some(item => item.id === props.initialSubscription)) {
      form.subscription_id = props.initialSubscription
      useSubscription()
    }
  } catch {
    lookupError.value = 'Unable to load the selected customer and subscriptions.'
  } finally {
    if (form.user_id === id) loadingCustomer.value = false
  }
}

function useSubscription() {
  const subscription = selectedSubscription.value
  if (!subscription) return
  form.currency = subscription.currency
  const description = `${subscription.plan.name} subscription · ${billingDate(subscription.starts_at)} – ${billingDate(subscription.ends_at)}`
  const line = { description, quantity: 1, unit_price: subscription.amount / 100 }
  if (form.items.length === 1 && !form.items[0]?.description) form.items = [line]
  else form.items.push(line)
}

function submit() {
  emit('save', {
    user_id: form.user_id,
    subscription_id: form.subscription_id || null,
    customer_name: form.customer_name,
    billing_address: form.billing_address || null,
    customer_tax_id: form.customer_tax_id || null,
    invoice_date: form.invoice_date,
    due_date: form.due_date,
    currency: form.currency,
    items: form.items.map(item => ({ description: item.description, quantity: Number(item.quantity), unit_price: minorUnits(item.unit_price) })),
    discount_amount: minorUnits(form.discount),
    tax_rate: minorUnits(form.tax),
    notes: form.notes || null,
    version: original?.version,
  })
}

onMounted(async () => {
  await findCustomers()
  if (form.user_id) await loadCustomer(Boolean(original), true)
})
</script>

<template>
  <form class="surface space-y-6 p-5 sm:p-7" @submit.prevent="submit">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-4">
      <div>
        <h2 class="text-xl font-semibold">{{ invoice ? `Edit ${invoice.number}` : 'Create invoice' }}</h2>
        <p class="mt-1 text-sm text-text-secondary">Save a draft before issuing or emailing it to the customer.</p>
      </div>
      <button type="button" class="btn-ghost" :disabled="saving" @click="emit('cancel')">Cancel</button>
    </div>
    <div class="grid gap-5 lg:grid-cols-2">
      <section class="space-y-4">
        <h3 class="font-semibold">Customer</h3>
        <div class="flex gap-2">
          <input v-model="search" class="input" placeholder="Search name or email" aria-label="Find customer" @keydown.enter.prevent="findCustomers">
          <button type="button" class="btn-secondary" :disabled="finding" @click="findCustomers">Find</button>
        </div>
        <label class="label">Customer
          <select v-model.number="form.user_id" class="input mt-2" required :disabled="loadingCustomer" @change="loadCustomer()">
            <option :value="0" disabled>Select customer</option>
            <option v-for="person in customers" :key="person.id" :value="person.id">{{ person.name }} · {{ person.email }}</option>
          </select>
        </label>
        <p v-if="lookupError" class="text-sm text-danger" role="alert">{{ lookupError }}</p>
        <p v-if="customer" class="text-xs text-text-secondary">Invoice email will be sent to {{ customer.email }}.</p>
        <label class="label">Bill to name<input v-model="form.customer_name" class="input mt-2" required maxlength="120"></label>
        <label class="label">Billing address<textarea v-model="form.billing_address" class="input mt-2" rows="3" maxlength="1000" placeholder="Company and postal address (optional)" /></label>
        <label class="label">Customer tax ID<input v-model="form.customer_tax_id" class="input mt-2" maxlength="100" placeholder="Optional"></label>
      </section>
      <section class="space-y-4">
        <h3 class="font-semibold">Invoice details</h3>
        <label class="label">Subscription (optional)
          <select v-model.number="form.subscription_id" class="input mt-2" :disabled="loadingCustomer || !customer" @change="selectedSubscription && (form.currency = selectedSubscription.currency)">
            <option :value="0">General customer invoice</option>
            <option v-for="subscription in subscriptions" :key="subscription.id" :value="subscription.id">{{ subscription.plan.name }} · {{ subscription.provider }} · {{ billingDate(subscription.ends_at) }} · {{ money(subscription.amount, subscription.currency) }}</option>
          </select>
        </label>
        <div v-if="selectedSubscription" class="space-y-2 rounded-lg bg-surface2 p-3 text-sm">
          <p>{{ selectedSubscription.plan.name }} · {{ selectedSubscription.effective_status }}</p>
          <p v-if="selectedSubscription.provider === 'stripe'" class="text-text-secondary">Stripe generates its own subscription invoices. This invoice is a separate record and will not change Stripe billing.</p>
          <button type="button" class="btn-secondary text-xs" :disabled="form.items.length >= 30" @click="useSubscription">Add subscription amount as a line item</button>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <label class="label">Invoice date<input v-model="form.invoice_date" type="date" class="input mt-2" required></label>
          <label class="label">Due date<input v-model="form.due_date" type="date" class="input mt-2" :min="form.invoice_date" required></label>
        </div>
        <label class="label">Currency
          <select v-model="form.currency" class="input mt-2" :disabled="Boolean(selectedSubscription)">
            <option v-for="currency in ['USD', 'BDT', 'EUR', 'GBP']" :key="currency">{{ currency }}</option>
          </select>
        </label>
        <label class="label">Notes for the customer<textarea v-model="form.notes" class="input mt-2" rows="4" maxlength="2000" placeholder="Payment instructions or service details" /></label>
      </section>
    </div>
    <section class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-semibold">Line items</h3>
        <button type="button" class="btn-secondary" :disabled="form.items.length >= 30" @click="form.items.push({ description: '', quantity: 1, unit_price: 0 })">+ Add item</button>
      </div>
      <div v-for="(item, index) in form.items" :key="index" class="grid items-end gap-3 rounded-lg border border-border p-3 sm:grid-cols-[minmax(0,1fr)_6rem_9rem_9rem_auto]">
        <label class="label">Description<input v-model="item.description" class="input mt-2" required maxlength="240"></label>
        <label class="label">Quantity<input v-model.number="item.quantity" type="number" class="input mt-2" min="1" max="1000" step="1" required></label>
        <label class="label">Unit price<input v-model.number="item.unit_price" type="number" class="input mt-2" min="0" max="1000000" step="0.01" required></label>
        <div class="text-sm"><span class="label">Amount</span><p class="mt-2 py-2 font-semibold">{{ money(item.quantity * minorUnits(item.unit_price), form.currency) }}</p></div>
        <button type="button" class="btn-ghost text-danger" :aria-label="`Remove item ${index + 1}`" :disabled="form.items.length === 1" @click="form.items.splice(index, 1)">×</button>
      </div>
    </section>
    <div class="grid gap-5 border-t border-border pt-5 lg:grid-cols-2">
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="label">Discount amount<input v-model.number="form.discount" class="input mt-2" type="number" min="0" :max="subtotal / 100" step="0.01" required></label>
        <label class="label">Tax rate (%)<input v-model.number="form.tax" class="input mt-2" type="number" min="0" max="100" step="0.01" required></label>
      </div>
      <dl class="space-y-2 rounded-lg bg-surface2 p-4 text-sm">
        <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ money(subtotal, form.currency) }}</dd></div>
        <div class="flex justify-between"><dt>Discount</dt><dd>−{{ money(minorUnits(form.discount), form.currency) }}</dd></div>
        <div class="flex justify-between"><dt>Tax</dt><dd>{{ money(taxAmount, form.currency) }}</dd></div>
        <div class="flex justify-between border-t border-border pt-3 text-lg font-bold"><dt>Total</dt><dd>{{ money(total, form.currency) }}</dd></div>
      </dl>
    </div>
    <p v-if="failure" role="alert" class="rounded-lg bg-danger-bg p-3 text-sm text-danger">{{ failure }}</p>
    <div class="flex justify-end gap-3">
      <button type="button" class="btn-secondary" :disabled="saving" @click="emit('cancel')">Cancel</button>
      <button class="btn-primary" :disabled="saving || !customer || loadingCustomer">{{ saving ? 'Saving…' : 'Save draft' }}</button>
    </div>
  </form>
</template>
