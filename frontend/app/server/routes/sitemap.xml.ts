import { featurePages, audiences } from '../../utils/creatorCatalog'
import { resourceArticles } from '../../composables/useResources'

export default defineEventHandler((event) => {
  const siteUrl = useRuntimeConfig(event).public.siteUrl.replace(/\/$/, '')
  const pages: { path: string; priority: string; changefreq: string; lastmod?: string }[] = [
    { path: '/', priority: '1.0', changefreq: 'weekly' },
    ...['/features', '/pricing', '/templates', '/solutions'].map(path => ({ path, priority: '0.9', changefreq: 'weekly' })),
    ...featurePages.map(feature => ({ path: `/features/${feature.slug}`, priority: '0.8', changefreq: 'monthly' })),
    ...audiences.map(audience => ({ path: `/for/${audience.slug}`, priority: '0.8', changefreq: 'monthly' })),
    ...['/faq', '/help', '/integrations', '/resources', '/about', '/contact'].map(path => ({ path, priority: '0.6', changefreq: 'monthly' })),
    // Only articles carry a date: it is the one page type with a real publication date.
    ...resourceArticles.map(article => ({ path: `/resources/${article.slug}`, priority: '0.6', changefreq: 'monthly', lastmod: new Date(`${article.date} UTC`).toISOString().slice(0, 10) })),
    ...['/terms', '/privacy'].map(path => ({ path, priority: '0.3', changefreq: 'yearly' })),
  ]
  setResponseHeader(event, 'content-type', 'application/xml; charset=utf-8')
  return `<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">${pages.map(page => `<url><loc>${siteUrl}${page.path}</loc>${page.lastmod ? `<lastmod>${page.lastmod}</lastmod>` : ''}<changefreq>${page.changefreq}</changefreq><priority>${page.priority}</priority></url>`).join('')}</urlset>`
})
