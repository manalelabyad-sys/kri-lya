import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { apiError, apiFieldErrors } from '../api/client'

const CITIES = [
  'Casablanca', 'Rabat', 'Marrakech', 'Fès', 'Tanger', 'Agadir',
  'Meknès', 'Oujda', 'Kénitra', 'Tétouan', 'Salé', 'Essaouira',
]

/**
 * US1 – inscription · US2 – connexion.
 * Un seul composant à deux onglets : le serveur renvoie toujours
 * un message en français si quelque chose ne va pas.
 */
export default function Auth() {
  const { login, register } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const from = location.state?.from?.pathname ?? '/profil'

  const [mode, setMode] = useState('login')
  const [busy, setBusy] = useState(false)
  const [alert, setAlert] = useState('')
  const [fields, setFields] = useState({})

  const [form, setForm] = useState({
    name: '', email: '', password: '', password_confirmation: '', phone: '', city: '',
  })

  function update(key) {
    return (event) => {
      setForm((f) => ({ ...f, [key]: event.target.value }))
      setFields((f) => ({ ...f, [key]: undefined }))
    }
  }

  function switchMode(next) {
    setMode(next)
    setAlert('')
    setFields({})
  }

  async function submit(event) {
    event.preventDefault()
    setBusy(true)
    setAlert('')
    setFields({})

    try {
      if (mode === 'login') {
        await login(form.email, form.password)
      } else {
        await register({
          name: form.name,
          email: form.email,
          password: form.password,
          password_confirmation: form.password_confirmation,
          phone: form.phone || undefined,
          city: form.city || undefined,
        })
      }
      navigate(from, { replace: true })
    } catch (error) {
      setAlert(apiError(error))
      setFields(apiFieldErrors(error))
    } finally {
      setBusy(false)
    }
  }

  const isRegister = mode === 'register'

  return (
    <div className="auth-page">
      <div className="container auth-card">
        {/* ---------- Panneau de marque ---------- */}
        <aside className="auth-aside">
          <span className="section__eyebrow" style={{ color: 'var(--amber-400)' }}>
            Kri Liya · Maroc
          </span>
          <h2>
            Loue ce dont tu as besoin,
            <br />
            <span className="hero__accent">près de chez toi.</span>
          </h2>
          <p>
            Sans paiement en ligne. Chaque remise et chaque retour est
            documenté : liste de contrôle, photos, notes, date et heure.
          </p>
          <ul className="auth-aside__list">
            <li>Annonces vérifiées par la communauté</li>
            <li>Prix estimatif affiché avant l'envoi</li>
            <li>Aucun chevauchement de réservation</li>
          </ul>
        </aside>

        {/* ---------- Formulaire ---------- */}
        <section className="auth-form">
          <div className="auth-tabs" role="tablist" aria-label="Authentification">
            <button
              type="button"
              role="tab"
              aria-selected={!isRegister}
              className={`auth-tab ${!isRegister ? 'is-active' : ''}`}
              onClick={() => switchMode('login')}
            >
              Connexion
            </button>
            <button
              type="button"
              role="tab"
              aria-selected={isRegister}
              className={`auth-tab ${isRegister ? 'is-active' : ''}`}
              onClick={() => switchMode('register')}
            >
              Inscription
            </button>
          </div>

          <h1 className="auth-title">{isRegister ? 'Créer un compte' : 'Bon retour 👋'}</h1>
          <p className="auth-sub">
            {isRegister
              ? "Rejoins Kri Liya et publie ton premier objet en 2 minutes."
              : 'Connecte-toi pour retrouver tes annonces et tes demandes.'}
          </p>

          {alert && <div className="form-alert form-alert--error" role="alert">{alert}</div>}

          <form onSubmit={submit} noValidate>
            {isRegister && (
              <div className="field">
                <label className="field__label" htmlFor="a-name">Nom complet *</label>
                <input
                  id="a-name"
                  className={`input ${fields.name ? 'input--error' : ''}`}
                  autoComplete="name"
                  value={form.name}
                  onChange={update('name')}
                  required
                />
                {fields.name && <p className="field__error">{fields.name}</p>}
              </div>
            )}

            <div className="field">
              <label className="field__label" htmlFor="a-email">Adresse e-mail *</label>
              <input
                id="a-email"
                className={`input ${fields.email ? 'input--error' : ''}`}
                type="email"
                autoComplete="email"
                placeholder="toi@exemple.ma"
                value={form.email}
                onChange={update('email')}
                required
              />
              {fields.email && <p className="field__error">{fields.email}</p>}
            </div>

            {isRegister && (
              <>
                <div className="field-row">
                  <div className="field">
                    <label className="field__label" htmlFor="a-phone">Téléphone</label>
                    <input
                      id="a-phone"
                      className={`input ${fields.phone ? 'input--error' : ''}`}
                      type="tel"
                      autoComplete="tel"
                      placeholder="06 12 34 56 78"
                      value={form.phone}
                      onChange={update('phone')}
                    />
                    {fields.phone && <p className="field__error">{fields.phone}</p>}
                  </div>

                  <div className="field">
                    <label className="field__label" htmlFor="a-city">Ville</label>
                    <select
                      id="a-city"
                      className={`select ${fields.city ? 'input--error' : ''}`}
                      value={form.city}
                      onChange={update('city')}
                    >
                      <option value="">Choisir…</option>
                      {CITIES.map((city) => <option key={city} value={city}>{city}</option>)}
                    </select>
                    {fields.city && <p className="field__error">{fields.city}</p>}
                  </div>
                </div>
              </>
            )}

            <div className="field">
              <label className="field__label" htmlFor="a-password">Mot de passe *</label>
              <input
                id="a-password"
                className={`input ${fields.password ? 'input--error' : ''}`}
                type="password"
                autoComplete={isRegister ? 'new-password' : 'current-password'}
                value={form.password}
                onChange={update('password')}
                required
              />
              {isRegister && <p className="field__hint">8 caractères minimum.</p>}
              {fields.password && <p className="field__error">{fields.password}</p>}
            </div>

            {isRegister && (
              <div className="field">
                <label className="field__label" htmlFor="a-confirm">Confirmer le mot de passe *</label>
                <input
                  id="a-confirm"
                  className={`input ${fields.password_confirmation ? 'input--error' : ''}`}
                  type="password"
                  autoComplete="new-password"
                  value={form.password_confirmation}
                  onChange={update('password_confirmation')}
                  required
                />
                {fields.password_confirmation && <p className="field__error">{fields.password_confirmation}</p>}
              </div>
            )}

            <button type="submit" className="btn btn--primary btn--block" disabled={busy}>
              {busy && <span className="spinner" aria-hidden="true" />}
              {isRegister ? 'Créer mon compte' : 'Se connecter'}
            </button>
          </form>

          <p className="auth-switch">
            {isRegister ? 'Déjà un compte ? ' : 'Pas encore de compte ? '}
            <button type="button" onClick={() => switchMode(isRegister ? 'login' : 'register')}>
              {isRegister ? 'Se connecter' : "S'inscrire"}
            </button>
          </p>
        </section>
      </div>
    </div>
  )
}
