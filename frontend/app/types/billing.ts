export interface PricingFeature {
  key: string; label: string; group: string; value: string | null; included: boolean
  status?: 'available' | 'upcoming' | 'unavailable'
}
export interface FeatureDefinition { label: string; group: string; implemented: boolean }
export interface Plan {
  id: number; name: string; slug: string; description: string | null; currency: string
  monthly_price: number | null; yearly_price: number | null; link_limit: number | null
  comparison_features?: PricingFeature[] | null
  features: string[]; is_default: boolean; is_active: boolean; is_public: boolean; sort_order: number
  stripe_monthly_price_id?: string | null; stripe_yearly_price_id?: string | null
  checkout_monthly?: boolean; checkout_yearly?: boolean
  tracking_limit?: number; tracking_limit_automatic?: boolean; feed_image_url?: string | null
}
export interface PendingCheckout { plan_id: number; plan_name: string; interval: 'month' | 'year'; amount: number | null; currency: string }
export interface CustomerPlan { name: string; paid: boolean; interval: 'month' | 'year' | null; ends_at: string | null; renews: boolean }
export interface Customer { id: number; name: string; email: string; role: string; status: string; email_verified_at?: string | null; links_count?: number; created_at: string; current_plan?: CustomerPlan | null }
export interface StaffRole { id: number; name: string; slug: string; is_system: boolean; is_active: boolean; permissions: string[]; users_count: number }
export interface Subscription { id: number; user_id: number; plan_id: number; user?: Customer; plan: Plan; status: string; effective_status: string; interval: string; amount: number; currency: string; starts_at: string; ends_at: string; provider: string; cancel_at_period_end: boolean }
export interface Payment { id: number; amount: number; currency: string; status: string; method: string; reference: string; paid_at: string; subscription: Subscription }
export interface InvoiceItem {
  description: string
  quantity: number
  unit_price: number
  amount: number
}
export interface InvoiceSummary {
  id: number
  number: string
  status: 'draft' | 'issued' | 'paid' | 'void'
  effective_status: 'draft' | 'issued' | 'overdue' | 'paid' | 'void'
  invoice_date: string
  due_date: string
  currency: string
  total: number
}
export interface Invoice extends InvoiceSummary {
  user_id: number
  subscription_id: number | null
  customer_name: string
  customer_email: string
  billing_address: string | null
  customer_tax_id: string | null
  issuer_name: string
  issuer_email: string
  issuer_address: string | null
  subscription_description: string | null
  items: InvoiceItem[]
  subtotal: number
  discount_amount: number
  tax_rate: number
  tax_amount: number
  notes: string | null
  issued_at: string | null
  paid_at: string | null
  payment_reference: string | null
  voided_at: string | null
  last_sent_at: string | null
  last_send_attempt_at: string | null
  last_delivery_status: 'pending' | 'accepted' | 'failed' | null
  send_count: number
  version: number
}
export interface InvoiceInput {
  user_id: number
  subscription_id: number | null
  customer_name: string
  billing_address: string | null
  customer_tax_id: string | null
  invoice_date: string
  due_date: string
  currency: string
  items: Omit<InvoiceItem, 'amount'>[]
  discount_amount: number
  tax_rate: number
  notes: string | null
  version?: number
}
export interface Audit { id: number; action: string; subject_type: string; subject_id: number; actor: Customer | null; created_at: string; changes: Record<string, unknown> }
export interface Page<T> { data: T[]; current_page: number; last_page: number; total: number }
