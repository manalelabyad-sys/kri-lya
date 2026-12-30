import { useState } from 'react'
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

const NAV_LINKS = [
  { to: '/', label: 'Accueil' },
  { to: '/annonces', label: 'Annonces' },
  { to: '/profil', label: 'Tableau de bord' },
]

/**
 * Structure commune : navbar, pied de page, contenu de la route.
 * Responsive : menu déroulant sur mobile.
 */
export default function Layout() {
  const { isAuthenticated, user, logout } = useAuth()
  const [open, setOpen] = useState(false)
  const navigate = useNavigate()

  async function handleLogout() {
    await logout()
    setOpen(false)
    navigate('/')
  }

  return (
    <div className="app-shell">
      <header className="navbar">
        <div className="container navbar__inner">
          <Link to="/" className="logo" aria-label="Kri Liya – accueil">
            <span className="logo__mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M21 2l-2 2m-7.6 7.6a5.5 5.5 0 1 1-7.8 7.8 5.5 5.5 0 0 1 7.8-7.8zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4" />
              </svg>
            </span>
            <span className="logo__text">
              <span className="logo__kri">Kri</span> <span className="logo__liya">Liya</span>
            </span>
          </Link>

          <nav className={`navbar__links ${open ? 'is-open' : ''}`} aria-label="Navigation principale">
            {NAV_LINKS.map((link) => (
              <NavLink
                key={link.to}
                to={link.to}
                end={link.to === '/'}
                className={({ isActive }) => `nav-link${isActive ? ' is-active' : ''}`}
                onClick={() => setOpen(false)}
              >
                {link.label}
              </NavLink>
            ))}

            <div className="navbar__actions">
              {isAuthenticated ? (
                <>
                  <Link to="/profil" className="btn btn--ghost btn--sm" onClick={() => setOpen(false)}>
                    {user?.name?.split(' ')[0] ?? 'Profil'}
                  </Link>
                  <button type="button" className="btn btn--primary btn--sm" onClick={handleLogout}>
                    Déconnexion
                  </button>
                </>
              ) : (
                <>
                  <Link to="/connexion" className="btn btn--ghost btn--sm" onClick={() => setOpen(false)}>
                    Se connecter
                  </Link>
                  <Link to="/connexion" className="btn btn--primary btn--sm" onClick={() => setOpen(false)}>
                    Publier un objet
                  </Link>
                </>
              )}
            </div>
          </nav>

          <button
            type="button"
            className={`navbar__burger ${open ? 'is-open' : ''}`}
            aria-expanded={open}
            aria-controls="mobile-menu"
            aria-label={open ? 'Fermer le menu' : 'Ouvrir le menu'}
            onClick={() => setOpen((v) => !v)}
          >
            <span />
            <span />
            <span />
          </button>
        </div>
      </header>

      <main id="contenu" className="app-main">
        <Outlet />
      </main>

      <footer className="footer">
        <div className="container footer__grid">
          <div className="footer__brand">
            <span className="logo__text">
              <span className="logo__kri">Kri</span> <span className="logo__liya">Liya</span>
            </span>
            <p>
              Louez ce dont vous avez besoin, près de chez vous. Sans paiement en ligne,
              avec une remise et un retour documentés.
            </p>
          </div>

          <div>
            <h3>Produit</h3>
            <ul>
              <li><Link to="/annonces">Rechercher un objet</Link></li>
              <li><Link to="/connexion">Publier une annonce</Link></li>
              <li><Link to="/profil">Tableau de bord</Link></li>
            </ul>
          </div>

          <div>
            <h3>À propos</h3>
            <ul>
              <li><Link to="/">Comment ça marche</Link></li>
              <li><Link to="/">Remise &amp; retour</Link></li>
              <li><Link to="/">Contester une location</Link></li>
            </ul>
          </div>

          <div>
            <h3>Contact</h3>
            <ul>
              <li><a href="mailto:contact@kri-liya.ma">contact@kri-liya.ma</a></li>
              <li>Casablanca, Maroc</li>
            </ul>
          </div>
        </div>

        <div className="container footer__bottom">
          <p>Kri Liya — Projet de fin d'études · ISTA, Développement Digital</p>
          <p>Manal El-Abyad · Encadrante : Meryem Belkaid</p>
        </div>
      </footer>
    </div>
  )
}
