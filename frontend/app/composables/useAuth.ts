import type { ApiEnvelope, User } from '~/types/api'

const pendingUsers = new WeakMap<object, { token: string; promise: Promise<User | null> }>()

export function useAuth() {
  const user = useState<User | null>('auth-user', () => null)
  const loading = useState('auth-loading', () => false)
  const token = useCookie<string | null>('url_shortener_auth_token', {
    path: '/',
    sameSite: 'strict',
    secure: import.meta.env.PROD,
    maxAge: 60 * 60 * 24 * 30,
  })
  const { request } = useApi()
  const app = useNuxtApp()

  async function fetchUser() {
    const requestedToken = token.value
    if (!requestedToken) { user.value = null; return null }
    const pending = pendingUsers.get(app)
    if (pending?.token === requestedToken) return pending.promise
    loading.value = true
    const promise = (async () => {
      try {
        const response = await request<ApiEnvelope<User>>('auth/me', { timeout: 10000, retry: 0 })
        if (token.value === requestedToken) user.value = response.data
      } catch { if (token.value === requestedToken) user.value = null }
      return token.value === requestedToken ? user.value : null
    })()
    pendingUsers.set(app, { token: requestedToken, promise })
    try { return await promise }
    finally {
      if (pendingUsers.get(app)?.promise === promise) { pendingUsers.delete(app); loading.value = false }
    }
  }
  async function login(payload: { email: string; password: string; remember?: boolean }) {
    const response = await request<ApiEnvelope<{ user: User, token: string }>>('auth/login', { method: 'POST', body: payload, timeout: 15000, retry: 0 })
    token.value = response.data.token
    user.value = response.data.user
    return response
  }
  async function register(payload: { name: string; email: string; password: string; password_confirmation: string }) {
    const response = await request<ApiEnvelope<{ user: User, token: string }>>('auth/register', { method: 'POST', body: payload, timeout: 15000, retry: 0 })
    token.value = response.data.token
    user.value = response.data.user
    return response
  }
  async function finishSocialLogin(ticket: string) {
    const response = await request<ApiEnvelope<{ user: User, token: string }>>('auth/social/exchange', { method: 'POST', body: { ticket } })
    token.value = response.data.token
    user.value = response.data.user
    return response
  }
  async function logout() {
    try { await request('auth/logout', { method: 'POST' }) }
    finally {
      token.value = null
      user.value = null
      await navigateTo('/login')
    }
  }
  return { user, loading, fetchUser, login, register, finishSocialLogin, logout }
}
