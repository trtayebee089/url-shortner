import type { BioBlock, BioDocument, Platform } from '../types/bio'
import { themes } from './bio'

// The two example profiles shown on the home page. They are served by the site
// itself so the advertised addresses always open a working page.
const link = (id: number, title: string, url: string): BioBlock => ({ id: `demo-link-${id}`, type: 'link', order: id, visible: true, data: { title, url } })
const social = (platform: Platform, url: string) => ({ id: `demo-${platform}`, platform, url, visible: true })

export const demoBioPages: Record<string, BioDocument> = {
  'maya-creates': {
    schema_version: 1,
    profile: { name: 'Maya Creates', bio: 'Making things. Finding joy. This is an example 247.bd page.', avatar: null, socials: [social('instagram', '/features/social-links'), social('youtube', '/features/social-links'), social('website', '/')] },
    appearance: { ...themes.creator, background: '#e9c4f3', text: '#45204b', button: '#502451', button_text: '#ffffff', gradient: false, font: 'sans', shape: 'pill' },
    blocks: [link(1, 'A little about me', '/features/link-in-bio'), link(2, 'My latest playlist', '/templates'), link(3, 'Let\u2019s work together', '/for/creators'), { id: 'demo-text', type: 'text', order: 4, visible: true, data: { text: 'Every link, heading and colour here can be changed in the editor.' } }, link(5, 'Make a page like this, free', '/register')],
  },
  'everyday-studio': {
    schema_version: 1,
    profile: { name: 'The Everyday Studio', bio: 'Plants, projects and little joys. This is an example 247.bd page.', avatar: null, socials: [social('facebook', '/features/social-links'), social('whatsapp', '/features/social-links'), social('website', '/')] },
    appearance: { ...themes.business, background: '#244f3a', text: '#f3f5e9', button: '#dceac1', button_text: '#244f3a', gradient: false, font: 'sans', shape: 'pill' },
    blocks: [link(1, 'See what we do', '/for/businesses'), link(2, 'Scan our QR code', '/features/qr-codes'), link(3, 'How we track clicks', '/features/analytics'), link(4, 'Make a page like this, free', '/register')],
  },
}
export function demoBioPage(username: string): BioDocument | null {
  return demoBioPages[username.toLowerCase()] ?? null
}
