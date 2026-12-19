// Do not advertise the framework in response headers.
export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('render:response', (response) => {
    delete response.headers['x-powered-by']
    delete response.headers['X-Powered-By']
  })
})
