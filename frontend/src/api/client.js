import axios from 'axios'

/**
 * Client HTTP unique pour toute l'application.
 * Base : API Laravel (port 8000) – CORS autorise origines *.
 */
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api',
  headers: { Accept: 'application/json' },
})

const TOKEN_KEY = 'kri_liya_token'

export const getToken = () => localStorage.getItem(TOKEN_KEY)
export const setToken = (token) => {
  if (token) localStorage.setItem(TOKEN_KEY, token)
  else localStorage.removeItem(TOKEN_KEY)
}

// En-tête Bearer sur chaque requête (ENF2 : le jeton ne sort jamais du client
// autrement que dans l'en-tête Authorization).
api.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

// Session expirée -> déconnexion propre, sans erreur non gérée.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && getToken()) {
      setToken(null)
      window.dispatchEvent(new Event('kri:unauthenticated'))
    }
    return Promise.reject(error)
  },
)

/**
 * Extrait le premier message d'erreur Laravel (réponses 422 en français).
 */
export function apiError(error, fallback = 'Une erreur est survenue.') {
  const data = error?.response?.data
  if (!data) return navigator.onLine ? fallback : 'Connexion au serveur impossible.'
  if (data.message) return data.message
  const first = Object.values(data.errors ?? {})[0]
  return Array.isArray(first) ? first[0] : fallback
}

/**
 * Extrait les erreurs champ => message (pour les formulaires).
 *
 * @returns {Record<string, string>}
 */
export function apiFieldErrors(error) {
  const errors = error?.response?.data?.errors
  if (!errors) return {}
  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [
      field,
      Array.isArray(messages) ? messages[0] : messages,
    ]),
  )
}

export default api
