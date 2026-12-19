export type TrackingProvider = 'meta' | 'google_ads' | 'tiktok' | 'google_tag_manager'
export interface TrackingEntry {
  name?: string
  provider: TrackingProvider
  tag_id: string
  enabled?: boolean
  conversion_label?: string | null
  conversion_event?: string | null
}
export interface TrackingConfig { enabled: boolean; entries: TrackingEntry[] }
export interface CustomerTracking { values: TrackingConfig; version: number; limit: number; plan_name: string }
export const trackingProviders = [
  { value: 'meta', label: 'Meta / Facebook Pixel', placeholder: '123456789012345' },
  { value: 'google_ads', label: 'Google Ads', placeholder: 'AW-123456789' },
  { value: 'tiktok', label: 'TikTok Pixel', placeholder: 'C1234567890ABCDEFGHIJ' },
  { value: 'google_tag_manager', label: 'Google Tag Manager', placeholder: 'GTM-ABC1234' },
] as const
