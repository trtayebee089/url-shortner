import type { CustomCode, TrackingConfig } from '~/types/tracking'
export interface PublicSiteSettings {
  name: string
  tagline: string
  support_email: string
  abuse_email: string
  phone: string
  address: string
  copyright: string
  logo_url: string | null
  favicon_url: string | null
  tracking: TrackingConfig
  custom_code?: CustomCode | null
}

export function useSiteSettings() {
  const config = useRuntimeConfig()
  return useState<PublicSiteSettings>('site-settings', () => ({
    name: '247.bd', tagline: 'Everything you are. One place to share it.',
    support_email: config.public.supportEmail, abuse_email: config.public.abuseEmail,
    phone: '', address: '', copyright: '247.bd', logo_url: null, favicon_url: null, tracking: { enabled: false, entries: [] },
  }))
}
