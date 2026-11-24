import { describe, expect, it } from 'vitest'
import { templates, navigation, featurePages, audiences } from '../app/utils/creatorCatalog'
import { newBioDocument, validateBio } from '../app/utils/bio'
import { safeCreatorIntent } from '../app/utils/creatorIntent'

describe('creator templates and navigation', () => {
  it.each(templates)('$slug passes the existing document validator and preserves content', template => {
    const doc = newBioDocument()
    doc.profile.name = 'আমার পেজ'
    doc.blocks = [{ id: 'b1', type: 'link', order: 0, visible: true, data: { title: 'My work', url: 'https://example.com' } }]
    const content = JSON.stringify({ profile: doc.profile, blocks: doc.blocks })
    doc.appearance = { ...template.appearance }
    expect(validateBio(doc)).toBeNull()
    expect(JSON.stringify({ profile: doc.profile, blocks: doc.blocks })).toBe(content)
    doc.appearance.background = '#ffffff'
    expect(template.appearance.background).not.toBe('#ffffff')
  })
  it('every menu destination resolves to a supported public page', () => {
    const valid = new Set(['/templates', '/solutions', '/integrations', '/help', '/about', '/contact', '/resources', '/faq', '/resources/api-getting-started', ...featurePages.map(f => `/features/${f.slug}`), ...audiences.map(a => `/for/${a.slug}`)])
    for (const group of navigation) for (const path of [group.feature.to, ...group.columns.flatMap(c => c.items.map(i => i.to))]) expect(valid.has(path.split('#')[0]!)).toBe(true)
  })
})
describe('creator login return destination', () => {
  it('retains a selected template and editor section', () => {
    expect(safeCreatorIntent('/dashboard/bio?template=bloom&section=appearance')).toBe('/dashboard/bio?template=bloom&section=appearance')
  })
  it.each(['https://evil.test/dashboard', '//evil.test/dashboard', '/dashboard\\evil', '/admin', '/dashboard-evil', '/%2f%2fevil.test', '/dashboard/../admin', '/dashboard/\n'])('rejects unsafe return destination %s', value => {
    expect(safeCreatorIntent(value)).toBeNull()
  })
})
