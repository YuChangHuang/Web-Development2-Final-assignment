import axios from 'axios'
import { serverText } from '@/i18n/serverText'

const TOKEN_KEY = 'ride_lab_token'

export function getToken() {
  return localStorage.getItem(TOKEN_KEY)
}

export function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token)
  else localStorage.removeItem(TOKEN_KEY)
}

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || '',
  headers: { 'Content-Type': 'application/json' },
})

api.interceptors.request.use((config) => {
  const t = getToken()
  if (t) {
    config.headers.Authorization = `Bearer ${t}`
  }
  if (typeof FormData !== 'undefined' && config.data instanceof FormData) {
    delete config.headers['Content-Type']
  }
  return config
})

export default api

// Error messages from the API are English; show them in the visitor's language where we know the sentence.
api.interceptors.response.use(undefined, (error) => {
  const data = error?.response?.data
  if (data && typeof data === 'object') {
    if (typeof data.error === 'string') data.error = serverText(data.error)
    if (data.errors && typeof data.errors === 'object') {
      for (const k of Object.keys(data.errors)) {
        if (typeof data.errors[k] === 'string') data.errors[k] = serverText(data.errors[k])
      }
    }
  }
  return Promise.reject(error)
})
