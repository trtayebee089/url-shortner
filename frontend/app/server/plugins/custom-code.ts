// Writes the admin's custom tracking code into the document: head code first in <head>,
// body code right after the opening <body>. The site-settings plugin decides per request
// whether the page and the visitor's consent allow it.
export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('render:html', (html, { event }) => {
    const code = event.context.customCode as { head?: string; body?: string } | undefined
    if (!code) return
    if (code.head) html.head.unshift(code.head)
    if (code.body) html.bodyPrepend.unshift(code.body)
  })
})
