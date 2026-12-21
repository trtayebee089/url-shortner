// Search engines and AI answer engines are welcome on every public page.
// The named agents are listed so their operators can see the permission is deliberate.
const agents = ['*', 'Googlebot', 'Bingbot', 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot', 'Applebot-Extended', 'Amazonbot', 'DuckAssistBot', 'meta-externalagent', 'CCBot']

export default defineEventHandler((event) => {
  const siteUrl = new URL(useRuntimeConfig(event).public.siteUrl)
  setResponseHeader(event, 'content-type', 'text/plain; charset=utf-8')
  // Sign-in pages are left crawlable on purpose: they carry a noindex tag, which a
  // crawler can only obey if it is allowed to fetch the page.
  return `${agents.map(agent => `User-agent: ${agent}`).join('\n')}\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /api\n\nSitemap: ${new URL('/sitemap.xml', siteUrl).toString()}\n# A plain-text summary of this site for AI assistants: ${new URL('/llms.txt', siteUrl).toString()}\n`
})
