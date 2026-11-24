export type Platform = 'facebook' | 'messenger' | 'instagram' | 'tiktok' | 'youtube' | 'whatsapp' | 'website'
export interface BioSocial { id: string; platform: Platform; url: string; visible: boolean }
export interface BioBlock { id: string; type: 'link' | 'heading' | 'text' | 'social'; order: number; visible: boolean; data: { title?: string; url?: string; platform?: Platform; text?: string; label?: string } }
export interface BioAppearance { theme: 'minimal' | 'creator' | 'business' | 'bold'; background: string; text: string; accent: string; button: string; button_text: string; shape: 'rounded' | 'square' | 'pill'; font: 'sans' | 'serif' | 'bangla'; gradient: boolean }
export interface BioDocument { schema_version: 1; profile: { name: string; bio: string; avatar: string | null; socials: BioSocial[] }; appearance: BioAppearance; blocks: BioBlock[] }
export interface BioPage { username: string; draft_document: BioDocument; draft_version: number; status: string; has_published_revision: boolean; url: string }
export interface PublicBio { username: string; revision: number; document: BioDocument; url: string }
export interface BioInsights { views: number; clicks: number; visitor_days: number; engagement_rate: number; daily: { date: string; views: number; clicks: number }[]; top_links: { id: string; title: string; clicks: number }[]; referrers: { referrer_host: string | null; count: number }[]; devices: { device: string; count: number }[]; countries?: { country: string | null; count: number }[] | null; last_updated: string | null; configured: boolean }
