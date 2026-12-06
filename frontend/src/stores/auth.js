import { t } from '@/i18n'
import { defineStore } from 'pinia'
import api, { setToken, getToken } from '@/api/client'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loading: false,
    error: null,
  }),
  getters: {
    isLoggedIn: (s) => !!s.user,
    isAdmin: (s) => s.user?.role === 'admin',
    isPremium: (s) => !!s.user?.premium,
  },
  actions: {
    async bootstrap() {
      if (!getToken()) return
      await this.fetchMe()
    },
    async fetchMe() {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.get('/api/auth/me')
        this.user = data.user
      } catch (e) {
        this.user = null
        setToken(null)
      } finally {
        this.loading = false
      }
    },
    async login(username, password) {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.post('/api/auth/login', { username, password })
        setToken(data.token)
        this.user = data.user
        return true
      } catch (e) {
        this.error = e.response?.data?.error || t('auth.loginFailed')
        return false
      } finally {
        this.loading = false
      }
    },
    async register(username, email, password) {
      this.loading = true
      this.error = null
      try {
        const { data } = await api.post('/api/auth/register', { username, email, password })
        setToken(data.token)
        this.user = data.user
        return true
      } catch (e) {
        this.error = e.response?.data?.error || t('auth.registerFailed')
        return false
      } finally {
        this.loading = false
      }
    },
    logout() {
      setToken(null)
      this.user = null
    },
    setUserFromResponse(user) {
      this.user = user
    },
  },
})
