import type { WorkspaceIconName } from '~/components/WorkspaceIcon.vue'

export type SettingsSection = 'site' | 'branding' | 'stripe' | 'smtp' | 'tracking' | 'feed' | 'hosting' | 'followups'
/** The Settings sub-menu, in order, and the settings sections each sub-page shows. */
export const settingsGroups: { id: string; label: string; description: string; sections: SettingsSection[] }[] = [
  { id: 'appearance', label: 'Appearances', description: 'The logo and favicon used throughout your site.', sections: ['branding'] },
  { id: 'email', label: 'Email (SMTP)', description: 'The SMTP connection used to send account emails.', sections: ['smtp'] },
  { id: 'tracking', label: 'Meta & GTM', description: 'Meta Pixel, Google Tag Manager, Google Ads and TikTok tags for your site.', sections: ['tracking'] },
  { id: 'site', label: 'Site details', description: 'Your site name, support contacts, address and footer.', sections: ['site'] },
  { id: 'stripe', label: 'Stripe payments', description: 'Online payments and webhook credentials.', sections: ['stripe'] },
  { id: 'feed', label: 'Product feed', description: 'Automatic XML and CSV feeds of your subscription packages.', sections: ['feed'] },
  { id: 'followups', label: 'Follow-up emails', description: 'Reminder emails for customers who stalled: unconfirmed email, unfinished setup, unfinished or failed payments.', sections: ['followups'] },
  { id: 'domains', label: 'Custom domains', description: 'Let customers show their page on their own domain.', sections: ['hosting'] },
]
export interface ManagementPage { path: string; label: string; icon: WorkspaceIconName; permission: string; children?: { path: string; label: string }[] }
export const managementPages: ManagementPage[] = [
  { path: '/admin', label: 'Overview', icon: 'overview', permission: 'overview.view' },
  { path: '/admin/customers', label: 'Customers', icon: 'customers', permission: 'customers.view' },
  { path: '/admin/plans', label: 'Plans', icon: 'plans', permission: 'plans.view' },
  { path: '/admin/subscriptions', label: 'Subscriptions', icon: 'subscriptions', permission: 'subscriptions.view' },
  { path: '/admin/payments', label: 'Manual payments', icon: 'billing', permission: 'payments.view' },
  { path: '/admin/invoices', label: 'Invoices', icon: 'invoices', permission: 'invoices.manage' },
  { path: '/admin/moderation', label: 'Moderation', icon: 'moderation', permission: 'moderation.view' },
  { path: '/admin/audit', label: 'Audit log', icon: 'audit', permission: 'audit.view' },
  { path: '/admin/users', label: 'Users & roles', icon: 'staff', permission: 'staff.manage' },
  { path: '/admin/settings', label: 'Settings', icon: 'settings', permission: 'settings.manage', children: settingsGroups.map(group => ({ path: `/admin/settings/${group.id}`, label: group.label })) },
]
/** The admin page that owns a path: an exact match, or the parent of one of its sub-pages. */
export function managementPageFor(path: string) {
  const clean = path.replace(/\/$/, '').toLowerCase()
  return managementPages.find(page => page.path === clean || page.children?.some(child => child.path === clean))
}

export function useAccess() {
  const { user } = useAuth()
  const can = (permission: string) => user.value?.management_permissions?.includes(permission) || false
  const pages = computed(() => managementPages.filter(page => can(page.permission)))
  const home = computed(() => pages.value[0]?.path || '/dashboard')
  return { can, pages, home }
}
