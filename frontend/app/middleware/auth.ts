export default defineNuxtRouteMiddleware(async (to) => {
  const { user, fetchUser } = useAuth()
  if (!user.value) await fetchUser()
  if (!user.value) {
    const intent = useCookie<string | null>('creator-next', { path: '/', sameSite: 'lax', maxAge: 3600, secure: import.meta.env.PROD })
    if (to.path === '/dashboard' || to.path.startsWith('/dashboard/')) intent.value = to.fullPath
    return navigateTo('/login')
  }
})
