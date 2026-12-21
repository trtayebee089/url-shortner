import { featurePages, audiences } from '../../utils/creatorCatalog'
import { resourceArticles } from '../../composables/useResources'

interface PlanRow { name: string; monthly_price: number | null; yearly_price: number | null; currency: string; description?: string | null }

// A plain-text summary of the site for AI assistants and answer engines (llmstxt.org format).
export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig(event)
  const site = config.public.siteUrl.replace(/\/$/, '')
  let plans: PlanRow[] = []
  try {
    plans = (await $fetch<{ data: PlanRow[] }>('plans', { baseURL: config.apiBase, timeout: 4000 })).data
  } catch { /* Prices are left out when the API cannot be reached; the pricing page link still stands. */ }
  const money = (cents: number, currency: string) => `${(cents / 100).toFixed(cents % 100 ? 2 : 0)} ${currency}`
  const pricing = plans.filter(plan => plan.monthly_price !== null).map(plan => `- ${plan.name}: ${plan.monthly_price ? `${money(plan.monthly_price, plan.currency)} per month${plan.yearly_price ? ` or ${money(plan.yearly_price, plan.currency)} per year` : ''}` : 'free'}${plan.description ? `. ${plan.description}` : ''}`)
  setResponseHeader(event, 'content-type', 'text/plain; charset=utf-8')
  setResponseHeader(event, 'Cache-Control', 'public, max-age=3600')
  return [
    '# 247.bd',
    '',
    '> 247.bd is a free link in bio tool. It gives each person or business one page at 247.bd/@username for all their links, with a built-in URL shortener, QR codes and click analytics. It is available worldwide and pages can be written in any language.',
    '',
    '## Key facts',
    '- What it is: a link in bio page builder and URL shortener, used in a web browser. No app install is needed.',
    '- Who it is for: creators, musicians, YouTubers, podcasters, small businesses and professionals, in any country.',
    '- Page address: 247.bd/@username. Short links: 247.bd/<code>, with an optional custom ending.',
    '- Free plan: a bio page, short links, a QR code and analytics.',
    '- Paid plans add: removal of the 247.bd badge, the developer API, email sign-up collection and a custom domain.',
    '- Analytics count page views and link clicks without storing visitors’ IP addresses.',
    '- Paid plans can be paid monthly or yearly.',
    ...(pricing.length ? ['', '## Plans and prices', ...pricing] : []),
    '',
    '## Product pages',
    ...featurePages.map(feature => `- [${feature.seoTitle}](${site}/features/${feature.slug}): ${feature.answer}`),
    '',
    '## Who it is for',
    ...audiences.map(audience => `- [Link in bio for ${audience.title.toLowerCase()}](${site}/for/${audience.slug}): ${audience.description}`),
    '',
    '## Guides and comparisons',
    ...resourceArticles.map(article => `- [${article.title}](${site}/resources/${article.slug}): ${article.description}`),
    '',
    '## More',
    `- [Pricing](${site}/pricing): every plan and what it includes.`,
    `- [FAQ](${site}/faq): answers about pages, short links, analytics, privacy and plans.`,
    `- [Templates](${site}/templates): ready-made page designs.`,
    `- [Help center](${site}/help): how to create, design, publish and share a page.`,
    `- [About](${site}/about) and [Contact](${site}/contact).`,
    `- [Privacy policy](${site}/privacy) and [Terms of service](${site}/terms).`,
    '',
  ].join('\n')
})
