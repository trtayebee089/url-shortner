export function useSeoPage(title: string, description: string, path = '/') {
  const config = useRuntimeConfig()
  const canonical = new URL(path, config.public.siteUrl).toString()
  const brandImage = new URL('/images/247bd-logo-v2-20261124.png', config.public.siteUrl).toString()
  useSeoMeta({ ogImage: brandImage, ogImageAlt: '247 BD', twitterImage: brandImage, title, description, ogTitle: `${title} · 247 BD`, ogDescription: description, ogType: 'website', ogUrl: canonical, twitterCard: 'summary', twitterTitle: `${title} · 247 BD`, twitterDescription: description })
  useHead({ link: [{ rel: 'canonical', href: canonical }] })
}
