import type { BioAppearance, BioDocument, Platform } from '../types/bio'

export const platforms: Platform[] = ['facebook', 'messenger', 'instagram', 'tiktok', 'youtube', 'whatsapp', 'website']
export const themes: Record<BioAppearance['theme'], BioAppearance> = {
  minimal: { theme: 'minimal', background: '#f8fafc', text: '#172033', accent: '#6d28d9', button: '#ffffff', button_text: '#172033', shape: 'rounded', font: 'sans', gradient: false },
  creator: { theme: 'creator', background: '#f3e8ff', text: '#3b0764', accent: '#7e22ce', button: '#6b21a8', button_text: '#ffffff', shape: 'pill', font: 'bangla', gradient: true },
  business: { theme: 'business', background: '#0f172a', text: '#f8fafc', accent: '#93c5fd', button: '#f8fafc', button_text: '#0f172a', shape: 'square', font: 'serif', gradient: false },
  bold: { theme: 'bold', background: '#fef08a', text: '#18181b', accent: '#991b1b', button: '#18181b', button_text: '#ffffff', shape: 'rounded', font: 'sans', gradient: false },
}
export function newBioDocument(): BioDocument {
  return { schema_version: 1, profile: { name: '', bio: '', avatar: null, socials: [] }, appearance: { ...themes.minimal }, blocks: [] }
}
export function whatsappUrl(number: string): string {
  const digits = number.replace(/[\s()+-]/g, '')
  if (!/^[1-9]\d{7,14}$/.test(digits)) throw new Error('Use an international number, for example +8801712345678.')
  return `https://wa.me/${digits}`
}
export function urlSuggestion(value: string): { platform: Platform; title: string } | null {
  try {
    const host = new URL(value).hostname.replace(/^www\./, '')
    const provider: Record<string, Platform> = { 'facebook.com': 'facebook', 'fb.com': 'facebook', 'm.me': 'messenger', 'instagram.com': 'instagram', 'tiktok.com': 'tiktok', 'youtube.com': 'youtube', 'youtu.be': 'youtube', 'wa.me': 'whatsapp' }
    const platform = provider[host]
    return platform ? { platform, title: platform.charAt(0).toUpperCase() + platform.slice(1) } : null
  }
  catch { return null }
}
export function safeBioUrl(value: string): boolean {
  try { const u = new URL(value); return ['http:', 'https:'].includes(u.protocol) && !u.username && !u.password && value.length <= 4096 && ![...value].some(c => c.charCodeAt(0) < 32 || c.charCodeAt(0) === 127) }
  catch { return false }
}
export function validateBio(doc: BioDocument): string | null {
  if (doc.schema_version !== 1) return 'This document version is unsupported.'
  if (doc.profile.name.length > 60 || doc.profile.bio.length > 160) return 'Profile text is too long.'
  if (doc.blocks.length > 50 || doc.profile.socials.length > 10) return 'Use up to 50 blocks and 10 social links.'
  const keys = [...doc.blocks, ...doc.profile.socials].map(b => b.id)
  if (new Set(keys).size !== keys.length) return 'Each item must have its own ID.'
  for (const b of doc.blocks) {
    if (b.type === 'link' && (!b.data.title?.trim() || b.data.title.length > 160 || !safeBioUrl(b.data.url || ''))) return 'Each link needs a title and a valid HTTP/HTTPS URL.'
    if (['heading', 'text'].includes(b.type) && (!b.data.text?.trim() || b.data.text.length > (b.type === 'heading' ? 160 : 1000))) return 'Each text block needs text within its limit.'
  }
  for (const s of doc.profile.socials) {
    if (!safeBioUrl(s.url)) return 'Each social profile needs a valid HTTP/HTTPS URL.'
    if (s.platform === 'whatsapp' && !/^https:\/\/wa\.me\/[1-9]\d{7,14}$/.test(s.url)) return 'Enter a valid international WhatsApp number.'
  }
  if (contrastRatio(doc.appearance.background, doc.appearance.text) < 4.5 || contrastRatio(doc.appearance.button, doc.appearance.button_text) < 4.5) return 'Choose colors with at least 4.5:1 text contrast.'
  return null
}
export function contrastRatio(a: string, b: string): number {
  const luminance = (hex: string) => {
    const rgb = [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16) / 255).map(c => c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
    return rgb[0]! * 0.2126 + rgb[1]! * 0.7152 + rgb[2]! * 0.0722
  }
  const x = luminance(a), y = luminance(b)
  return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05)
}
