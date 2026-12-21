export default defineEventHandler((event) => {
  setResponseHeader(event, 'content-type', 'application/manifest+json; charset=utf-8')
  setResponseHeader(event, 'Cache-Control', 'public, max-age=86400')
  return {
    name: '247.bd',
    short_name: '247.bd',
    description: 'Free link in bio pages, short links, QR codes and analytics.',
    lang: 'en',
    categories: ['productivity', 'social', 'business'],
    start_url: '/dashboard',
    scope: '/',
    display: 'standalone',
    background_color: '#faf9f6',
    theme_color: '#244f3a',
    icons: [
      { src: '/247bd-touch-icon-v2-20261124.png', sizes: '180x180', type: 'image/png' },
      { src: '/247bd-favicon-v2-20261124.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
    ],
  }
})
