export interface SeoPageOptions {
  /** Keep the page out of search results (account pages). No canonical is emitted. */
  noindex?: boolean
  /** Trail after "Home", as [label, path] pairs ending with the current page. */
  breadcrumbs?: [string, string][]
  /** Extra schema.org objects for this page. */
  schema?: Record<string, unknown>[]
  ogType?: 'website' | 'article'
  /** Questions answered on the page, as [question, answer] pairs. Emitted as FAQPage data. */
  faqs?: [string, string][]
}

export const shareImagePath = '/images/247bd-share-1200x630-v3.png'

export function useSeoPage(title: string, description: string, path = '/', options: SeoPageOptions = {}) {
  const config = useRuntimeConfig()
  const site = useSiteSettings()
  const absolute = (value: string) => new URL(value, config.public.siteUrl).toString()
  const canonical = absolute(path)
  const image = absolute(shareImagePath)
  useSeoMeta({
    title, description,
    ogTitle: `${title} · ${site.value.name}`, ogDescription: description, ogType: options.ogType || 'website', ogUrl: canonical, ogSiteName: site.value.name,
    ogImage: image, ogImageWidth: 1200, ogImageHeight: 630, ogImageAlt: `${site.value.name}: free link in bio and short links`,
    twitterCard: 'summary_large_image', twitterTitle: `${title} · ${site.value.name}`, twitterDescription: description, twitterImage: image,
    ogLocale: 'en_US',
    // Let search and answer engines quote full snippets and show the large preview image.
    robots: options.noindex ? 'noindex, nofollow' : 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1',
  })
  const schema = [...(options.schema || [])]
  if (!options.noindex) {
    schema.push({ '@context': 'https://schema.org', '@type': 'WebPage', '@id': `${canonical}#webpage`, url: canonical, name: title, description, inLanguage: 'en', isPartOf: { '@id': `${absolute('/')}#website` }, about: { '@id': `${absolute('/')}#organization` }, primaryImageOfPage: image })
  }
  if (options.faqs?.length) {
    schema.push({ '@context': 'https://schema.org', '@type': 'FAQPage', mainEntity: options.faqs.map(([name, text]) => ({ '@type': 'Question', name, acceptedAnswer: { '@type': 'Answer', text } })) })
  }
  if (options.breadcrumbs?.length) {
    schema.push({
      '@context': 'https://schema.org', '@type': 'BreadcrumbList',
      itemListElement: [['Home', '/'] as [string, string], ...options.breadcrumbs].map(([name, to], index) => ({ '@type': 'ListItem', position: index + 1, name, item: absolute(to) })),
    })
  }
  useHead({
    link: options.noindex ? [] : [{ rel: 'canonical', href: canonical }, { rel: 'alternate', hreflang: 'en', href: canonical }, { rel: 'alternate', hreflang: 'x-default', href: canonical }],
    script: schema.map((item, index) => ({ key: `page-schema-${index}`, type: 'application/ld+json', innerHTML: JSON.stringify(item) })),
  })
}
