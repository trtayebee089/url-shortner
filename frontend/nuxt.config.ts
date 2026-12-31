// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  srcDir: 'app/',
  serverDir: 'app/server',
  dir: { public: 'app/public' },

  compatibilityDate: '2025-07-15',

  devtools: {
    enabled: false,
  },

  modules: [
    '@nuxtjs/tailwindcss',
    '@nuxt/eslint',
  ],

  css: [
    '@fontsource/inter/400.css',
    '@fontsource/inter/600.css',
    '@fontsource/inter/700.css',
    '@fontsource/inter/800.css',
    '@fontsource/lora/400.css',
    '@fontsource/noto-sans-bengali/400.css',
    '@fontsource/noto-sans-bengali/600.css',
    '~/assets/css/main.css',
  ],

  // Prefetch the destination a visitor interacts with, rather than every visible menu link.
  experimental: { defaults: { nuxtLink: { prefetchOn: { visibility: false, interaction: true } } } },

  typescript: {
    strict: true,
    // Type checking runs as a separate build gate in package.json.
    typeCheck: false,
  },

  runtimeConfig: {
    /**
     * Server-only API base URL.
     *
     * Production:
     * https://api.247.bd/api/v1
     *
     * Development can override this with:
     * NUXT_API_BASE=http://localhost:8000/api/v1
     */
    apiBase:
      process.env.NUXT_API_BASE ||
      'http://localhost:8000/api/v1',

    public: {
      /**
       * Browser-visible Laravel API base URL.
       */
      supportEmail: process.env.NUXT_PUBLIC_SUPPORT_EMAIL || 'support@247.bd',
      abuseEmail: process.env.NUXT_PUBLIC_ABUSE_EMAIL || 'support@247.bd',
      apiBase:
        process.env.NUXT_PUBLIC_API_BASE ||
        'http://localhost:8000/api/v1',

      /**
       * Public website URL.
       */
      siteUrl:
        process.env.NUXT_PUBLIC_SITE_URL ||
        'http://localhost:3000',

      /**
       * Public short-link domain.
       *
       * IMPORTANT:
       * This is NOT the API domain.
       *
       * Example:
       * https://247.bd/Ab12Cd
       *
       * If you later use a dedicated short domain such as:
       * https://247url.com
       *
       * change this environment variable without changing
       * the rest of the application.
       */
      shortUrlDomain:
        process.env.NUXT_PUBLIC_SHORT_URL_DOMAIN ||
        'http://localhost:3000',
    },
  },

  app: {
    head: {
      htmlAttrs: {
        lang: 'en',
      },

      titleTemplate: '%s · 247.bd',

      link: [
        {
          rel: 'icon',
          key: 'site-favicon',
          type: 'image/png',
          href: '/247bd-favicon-v2-20261124.png',
        },
        { key: 'site-touch-icon', rel: 'apple-touch-icon', href: '/247bd-touch-icon-v2-20261124.png' },
        { rel: 'manifest', href: '/site.webmanifest' },
      ],

      meta: [
        {
          name: 'theme-color',
          content: '#244f3a',
        },

        {
          name: 'color-scheme',
          content: 'light',
        },
      ],
    },
  },

  routeRules: {
    '/admin': { ssr: false, headers: { 'X-Robots-Tag': 'noindex, nofollow, noarchive', 'Cache-Control': 'private, no-store, max-age=0' } },
    '/admin/**': { ssr: false, headers: { 'X-Robots-Tag': 'noindex, nofollow, noarchive', 'Cache-Control': 'private, no-store, max-age=0' } },
    /**
     * Keep the homepage HTML tied to the active Nuxt build. Hashed Nuxt
     * assets remain cacheable, but cached SSR HTML can outlive a deployment.
     */
    '/': {
      headers: {
        'Cache-Control': 'no-store, max-age=0',
      },
    },

    '/features': {
      headers: {
        'Cache-Control': 'no-store, max-age=0',
      },
    },

    '/pricing': {
      headers: { 'Cache-Control': 'no-store, max-age=0' },
    },

    '/resources': {
      swr: 86400,
    },

    '/resources/**': {
      swr: 86400,
    },

    '/about': {
      swr: 86400,
    },

    '/faq': {
      swr: 86400,
    },

    '/contact': {
      swr: 86400,
    },

    '/terms': {
      swr: 86400,
    },

    '/privacy': {
      swr: 86400,
    },

    /**
     * Authenticated application.
     *
     * Do not cache dashboard pages.
     *
     * noindex prevents search engines from indexing
     * authenticated application pages.
     */
    '/dashboard': { ssr: false, headers: { 'X-Robots-Tag': 'noindex, nofollow, noarchive', 'Cache-Control': 'private, no-store, max-age=0' } },
    '/dashboard/**': {
      ssr: false,

      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
      },
    },

    /**
     * Authentication pages.
     */
    '/login': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
        'Referrer-Policy': 'no-referrer',
      },
    },

    '/auth/complete': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
        'Referrer-Policy': 'no-referrer',
      },
    },

    '/register': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
      },
    },

    '/forgot-password': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
      },
    },

    '/reset-password': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
        'Referrer-Policy': 'no-referrer',
      },
    },

    '/verify-email': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
      },
    },

    // The address carries the unsubscribe token: keep it out of referrers.
    '/unsubscribe': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
        'Referrer-Policy': 'no-referrer',
      },
    },

    /**
     * If Nuxt itself exposes any /api/* routes,
     * prevent them from being indexed or cached publicly.
     */
    '/api/**': {
      headers: {
        'X-Robots-Tag': 'noindex, nofollow, noarchive',
        'Cache-Control': 'private, no-store, max-age=0',
      },
    },
  },

  nitro: {
    compressPublicAssets: true,
  },
})
