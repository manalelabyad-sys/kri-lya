import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import api, { getToken, setToken } from '../api/client'

/**
 * Session utilisateur (US1 – inscription, US2 – connexion / profil).
 * Le mot de passe n'est jamais conservé côté client : uniquement le jeton
 * renvoyé par Sanctum, stocké dans localStorage.
 */
const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  // Reconstituer la session au chargement (GET /api/me).
  useEffect(() => {
    let cancelled = false

    async function bootstrap() {
      if (!getToken()) {
        setLoading(false)
        return
      }
      try {
        const { data } = await api.get('/me')
        if (!cancelled) setUser(data.user)
      } catch {
        if (!cancelled) setToken(null)
      } finally {
        if (!cancelled) setLoading(false)
      }
    }

    bootstrap()
    return () => {
      cancelled = true
    }
  }, [])

  // 401 renvoyé par le serveur -> on purge la session.
  useEffect(() => {
    const handler = () => setUser(null)
    window.addEventListener('kri:unauthenticated', handler)
    return () => window.removeEventListener('kri:unauthenticated', handler)
  }, [])

  const login = useCallback(async (email, password) => {
    const { data } = await api.post('/login', { email, password })
    setToken(data.token)
    setUser(data.user)
    return data.user
  }, [])

  const register = useCallback(async (payload) => {
    const { data } = await api.post('/register', payload)
    setToken(data.token)
    setUser(data.user)
    return data.user
  }, [])

  const logout = useCallback(async () => {
    try {
      await api.post('/logout')
    } catch {
      // On logout quand même : le jeton local doit partir dans tous les cas.
    }
    setToken(null)
    setUser(null)
  }, [])

  const value = useMemo(
    () => ({ user, setUser, loading, login, register, logout, isAuthenticated: !!user }),
    [user, loading, login, register, logout],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) throw new Error('useAuth doit être utilisé dans <AuthProvider>')
  return context
}
