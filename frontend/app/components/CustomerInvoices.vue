<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { InvoiceSummary, Page } from '~/types/billing'
import { money } from '~/utils/billing'
import { invoiceBadge, invoiceDateLabel, saveInvoicePdf } from '~/utils/invoices'

const { request, requestBlob } = useApi()
const { user } = useAuth()
const page = ref(1)
const key = computed(() => `customer-invoices-${user.value?.id || 'guest'}`)
const { data, pending, error, refresh } = await useAsyncData(key, () => request<ApiEnvelope<Page<InvoiceSummary>>>('billing/invoices', { query: { page: page.value } }), { watch: [page] })
const downloading = ref<number | null>(null)
const failure = ref('')
async function download(invoice: InvoiceSummary) {
  downloading.value = invoice.id
  failure.value = ''
  try {
    saveInvoicePdf(await requestBlob(`billing/invoices/${invoice.id}/download`), invoice)
  } catch {
    failure.value = 'Unable to download the invoice. Please try again.'
  } finally {
    downloading.value = null
  }
}
</script>

<template>
  <section class="surface mt-6 overflow-hidden">
    <h2 class="p-5 font-semibold">Invoices</h2>
    <p v-if="failure" class="px-5 pb-3 text-sm text-danger" role="alert">{{ failure }}</p>
    <LoadingState v-if="pending" />
    <p v-else-if="error" class="px-5 pb-5 text-sm text-danger" role="alert">Unable to load invoices. <button class="text-brand" @click="refresh()">Retry</button></p>
    <template v-else>
      <div class="overflow-x-auto">
        <table class="admin-table">
          <thead><tr><th>Invoice</th><th>Date</th><th>Due date</th><th>Total</th><th>Status</th><th>Download</th></tr></thead>
          <tbody>
            <tr v-for="invoice in data?.data.data" :key="invoice.id">
              <td class="font-medium">{{ invoice.number }}</td><td>{{ invoiceDateLabel(invoice.invoice_date) }}</td><td>{{ invoiceDateLabel(invoice.due_date) }}</td>
              <td>{{ money(invoice.total, invoice.currency) }}</td><td><span :class="invoiceBadge(invoice.effective_status)">{{ invoice.effective_status }}</span></td>
              <td><button class="text-brand" :disabled="downloading===invoice.id" @click="download(invoice)">{{ downloading===invoice.id?'Downloading…':'Download PDF' }}</button></td>
            </tr>
            <tr v-if="!data?.data.data.length"><td colspan="6" class="py-8 text-center">No invoices have been issued to your account.</td></tr>
          </tbody>
        </table>
      </div>
      <div v-if="data && data.data.last_page > 1" class="flex justify-between border-t border-border p-4 text-sm">
        <button class="btn-secondary" :disabled="page<=1" @click="page--">Previous</button>
        <span class="self-center">Page {{ page }} of {{ data.data.last_page }}</span>
        <button class="btn-secondary" :disabled="page>=data.data.last_page" @click="page++">Next</button>
      </div>
    </template>
  </section>
</template>
