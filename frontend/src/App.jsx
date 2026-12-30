import { BrowserRouter, Navigate, Route, Routes, useLocation } from 'react-router-dom'
import { AuthProvider, useAuth } from './context/AuthContext'
import Layout from './components/Layout'
import Home from './pages/Home'
import Search from './pages/Search'
import Auth from './pages/Auth'
import Profile from './pages/Profile'
import './styles/global.css'
import './styles/pages.css'

/** Route protégée : redirige vers /connexion si non connecté (US2). */
function RequireAuth({ children }) {
  const { isAuthenticated, loading } = useAuth()
  const location = useLocation()

  if (loading) return <div className="page-loading" role="status">Chargement…</div>
  if (!isAuthenticated) return <Navigate to="/connexion" state={{ from: location }} replace />

  return children
}

/** Déjà connecté -> pas besoin de revoir la page d'authentification. */
function RedirectIfAuth({ children }) {
  const { isAuthenticated, loading } = useAuth()
  if (loading) return <div className="page-loading" role="status">Chargement…</div>
  return isAuthenticated ? <Navigate to="/profil" replace /> : children
}

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route element={<Layout />}>
            <Route path="/" element={<Home />} />
            <Route path="/annonces" element={<Search />} />
            <Route
              path="/connexion"
              element={
                <RedirectIfAuth>
                  <Auth />
                </RedirectIfAuth>
              }
            />
            <Route
              path="/profil"
              element={
                <RequireAuth>
                  <Profile />
                </RequireAuth>
              }
            />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Route>
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  )
}
