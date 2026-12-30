import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import api, { apiError, apiFieldErrors } from '../api/client'
import { useAuth } from '../context/AuthContext'
import { photoUrl } from '../components/ItemCard'

const STATUS_CLASS = {
  pending: 'pill--pending',
  accepted: 'pill--accepted',
  refused: 'pill--refused',
  cancelled: 'pill--cancelled',
  completed: 'pill--completed',
  dispute_open: 'pill--dispute',
}

function formatDate(value) {
  if (!value) return '—'
  return new Date(value).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

function initials(name = '') {
  return name.split(' ').filter(Boolean).slice(0, 2).map((p) => p[0].toUpperCase()).join('')
}

/** Une ligne de demande : objet, période, prix, statut, actions possibles. */
function RequestRow({ request, side, onAction, busyId }) {
  const busy = busyId === request.id

  return (
    <li className="request-row">
      <img
        className="request-row__photo"
        src={photoUrl(request.item?.photos?.[0]) ?? ''}
        alt=""
        width="64"
        height="64"
        onError={(e) => { e.currentTarget.style.visibility = 'hidden' }}
      />

      <div className="request-row__main">
        <div className="request-row__head">
          <h3>{request.item?.name ?? 'Objet supprimé'}</h3>
          <span className={`pill ${STATUS_CLASS[request.status] ?? ''}`}>{request.status_label}</span>
        </div>

        <p className="request-row__meta">
          {formatDate(request.start_date)} → {formatDate(request.end_date)}
          {' · '}{request.days} jour{request.days > 1 ? 's' : ''}
          {' · '}<strong>{Number(request.estimated_price).toFixed(0)} DH</strong>
        </p>

        <p className="request-row__meta">
          {side === 'sent'
            ? <>Propriétaire : <span className="request-row__who">{request.owner?.name}</span></>
            : <>Locataire : <span className="request-row__who">{request.tenant?.name}</span></>}
          {request.item?.city ? ` · ${request.item.city}` : ''}
        </p>

        {request.owner_note && request.status === 'refused' && (
          <p className="request-row__note">Motif du refus : « {request.owner_note} »</p>
        )}
      </div>

      {/* ---------- Actions (US7 / US8) ---------- */}
      <div className="request-row__actions">
        {side === 'received' && request.status === 'pending' && (
          <>
            <button
              type="button"
              className="btn btn--primary btn--sm"
              disabled={busy}
              onClick={() => onAction(request, 'accept')}
            >
              Accepter
            </button>
            <button
              type="button"
              className="btn btn--danger btn--sm"
              disabled={busy}
              onClick={() => onAction(request, 'refuse')}
            >
              Refuser
            </button>
          </>
        )}

        {side === 'sent' && (request.status === 'pending' || request.status === 'accepted') && (
          <button
            type="button"
            className="btn btn--ghost btn--sm"
            disabled={busy}
            onClick={() => onAction(request, 'cancel')}
          >
            Annuler
          </button>
        )}

        {request.status === 'accepted' && (
          <button
            type="button"
            className="btn btn--accent btn--sm"
            disabled={busy}
            onClick={() => onAction(request, 'complete')}
          >
            Location terminée
          </button>
        )}
      </div>
    </li>
  )
}

/**
 * Tableau de bord (US7, US8) + édition du profil (US2).
 * Onglets : demandes envoyées · demandes reçues · mes annonces · profil.
 */
export default function Profile() {
  const { user, setUser } = useAuth()

  const [tab, setTab] = useState('received')
  const [requests, setRequests] = useState({ sent: [], received: [] })
  const [items, setItems] = useState([])
  const [loading, setLoading] = useState(true)
  const [busyId, setBusyId] = useState(null)
  const [alert, setAlert] = useState('')

  // Profil
  const [profile, setProfile] = useState({ name: '', email: '', phone: '', city: '', address: '' })
  const [fields, setFields] = useState({})
  const [saving, setSaving] = useState(false)
  const [saved, setSaved] = useState(false)

  useEffect(() => {
    let cancelled = false

    Promise.all([
      api.get('/requests').catch(() => ({ data: { sent: [], received: [] } })),
      api.get('/items', { params: { per_page: 50 } }).catch(() => ({ data: { items: [] } })),
      api.get('/profile').catch(() => null),
    ]).then(([reqRes, itemRes, profRes]) => {
      if (cancelled) return
      setRequests(reqRes.data)
      setItems(itemRes.data.items ?? [])
      if (profRes?.data?.user) {
        setProfile({
          name: profRes.data.user.name ?? '',
          email: profRes.data.user.email ?? '',
          phone: profRes.data.user.phone ?? '',
          city: profRes.data.user.city ?? '',
          address: profRes.data.user.address ?? '',
        })
      }
      setLoading(false)
    })

    return () => { cancelled = true }
  }, [])

  async function act(request, action) {
    const messages = {
      accept: 'Accepter cette demande ?',
      refuse: 'Refuser cette demande ?',
      cancel: 'Annuler cette demande ?',
      complete: 'Clôturer cette location ?',
    }
    if (!window.confirm(messages[action])) return

    setBusyId(request.id)
    setAlert('')
    try {
      const { data } = await api.patch(`/requests/${request.id}/${action}`)
      setRequests((prev) => {
        const update = (list) => list.map((r) => (r.id === request.id ? data.request : r))
        return { sent: update(prev.sent), received: update(prev.received) }
      })
    } catch (error) {
      setAlert(apiError(error))
    } finally {
      setBusyId(null)
    }
  }

  async function saveProfile(event) {
    event.preventDefault()
    setSaving(true)
    setAlert('')
    setFields({})
    setSaved(false)

    try {
      const { data } = await api.patch('/profile', profile)
      setUser(data.user)
      setSaved(true)
      setTimeout(() => setSaved(false), 3500)
    } catch (error) {
      setAlert(apiError(error))
      setFields(apiFieldErrors(error))
    } finally {
      setSaving(false)
    }
  }

  const TABS = [
    { id: 'received', label: `Reçues (${requests.received.length})` },
    { id: 'sent', label: `Envoyées (${requests.sent.length})` },
    { id: 'items', label: `Mes annonces (${items.length})` },
    { id: 'profile', label: 'Mon profil' },
  ]

  const currentList = tab === 'sent' ? requests.sent : requests.received

  return (
    <>
      <header className="page-hero">
        <div className="container page-hero__inner">
          <div className="page-hero__user">
            <span className="avatar avatar--lg">{initials(user?.name)}</span>
            <div>
              <h1>{user?.name}</h1>
              <p>
                {user?.city ? `${user.city} · ` : ''}
                {user?.email}
                {user?.role === 'admin' ? ' · Administrateur' : ''}
              </p>
            </div>
          </div>
          <Link to="/annonces" className="btn btn--ghost">Parcourir les annonces</Link>
        </div>
      </header>

      <div className="container dashboard">
        <div className="dashboard__tabs" role="tablist" aria-label="Tableau de bord">
          {TABS.map((t) => (
            <button
              key={t.id}
              type="button"
              role="tab"
              aria-selected={tab === t.id}
              className={`dashboard__tab ${tab === t.id ? 'is-active' : ''}`}
              onClick={() => { setTab(t.id); setAlert('') }}
            >
              {t.label}
            </button>
          ))}
        </div>

        {alert && <div className="form-alert form-alert--error" role="alert">{alert}</div>}

        {/* ---------- DEMANDES ---------- */}
        {(tab === 'sent' || tab === 'received') && (
          <section role="tabpanel" aria-label={tab === 'sent' ? 'Demandes envoyées' : 'Demandes reçues'}>
            {loading ? (
              <p className="page-loading" role="status">Chargement…</p>
            ) : currentList.length === 0 ? (
              <div className="empty">
                <h3>{tab === 'sent' ? 'Aucune demande envoyée' : 'Aucune demande reçue'}</h3>
                <p>
                  {tab === 'sent'
                    ? 'Trouve un objet et envoie une demande avec tes dates : le prix estimatif s’affiche avant l’envoi.'
                    : 'Publie une annonce et les demandes de location arriveront ici.'}
                </p>
              </div>
            ) : (
              <ul className="request-list">
                {currentList.map((request) => (
                  <RequestRow
                    key={request.id}
                    request={request}
                    side={tab}
                    onAction={act}
                    busyId={busyId}
                  />
                ))}
              </ul>
            )}
          </section>
        )}

        {/* ---------- MES ANNONCES ---------- */}
        {tab === 'items' && (
          <section role="tabpanel" aria-label="Mes annonces">
            {loading ? (
              <p className="page-loading" role="status">Chargement…</p>
            ) : items.length === 0 ? (
              <div className="empty">
                <h3>Tu n'as pas encore publié d'annonce</h3>
                <p>Ajoute des photos, un prix par jour et tes disponibilités : c'est prêt en 2 minutes.</p>
                <button type="button" className="btn btn--primary btn--sm" style={{ marginTop: '1.25rem' }} disabled>
                  Publier un objet (Sprint 4)
                </button>
              </div>
            ) : (
              <ul className="mine-list">
                {items.map((item) => (
                  <li key={item.id} className="mine-row">
                    <img
                      src={photoUrl(item.photos?.[0]) ?? ''}
                      alt=""
                      width="56"
                      height="56"
                      onError={(e) => { e.currentTarget.style.visibility = 'hidden' }}
                    />
                    <div>
                      <h3>{item.name}</h3>
                      <p>{item.city} · {Number(item.price_per_day).toFixed(0)} DH/jour</p>
                    </div>
                    <span className={`pill ${item.status === 'published' ? 'pill--accepted' : 'pill--pending'}`}>
                      {item.status === 'published' ? 'Publiée' : 'Brouillon'}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </section>
        )}

        {/* ---------- PROFIL ---------- */}
        {tab === 'profile' && (
          <section className="profile-form" role="tabpanel" aria-label="Mon profil">
            <div className="profile-form__card">
              <h2>Informations personnelles</h2>
              <p className="section__lead" style={{ marginTop: '.35rem', marginBottom: '1.5rem' }}>
                US2 – modification du profil. Les modifications sont journalisées (RG7).
              </p>

              {saved && <div className="form-alert form-alert--success" role="status">Profil mis à jour ✓</div>}

              <form onSubmit={saveProfile} noValidate>
                <div className="field-row">
                  <div className="field">
                    <label className="field__label" htmlFor="p-name">Nom complet *</label>
                    <input
                      id="p-name"
                      className={`input ${fields.name ? 'input--error' : ''}`}
                      value={profile.name}
                      onChange={(e) => setProfile({ ...profile, name: e.target.value })}
                    />
                    {fields.name && <p className="field__error">{fields.name}</p>}
                  </div>

                  <div className="field">
                    <label className="field__label" htmlFor="p-email">Adresse e-mail *</label>
                    <input
                      id="p-email"
                      className={`input ${fields.email ? 'input--error' : ''}`}
                      type="email"
                      value={profile.email}
                      onChange={(e) => setProfile({ ...profile, email: e.target.value })}
                    />
                    {fields.email && <p className="field__error">{fields.email}</p>}
                  </div>
                </div>

                <div className="field-row">
                  <div className="field">
                    <label className="field__label" htmlFor="p-phone">Téléphone</label>
                    <input
                      id="p-phone"
                      className={`input ${fields.phone ? 'input--error' : ''}`}
                      type="tel"
                      value={profile.phone ?? ''}
                      onChange={(e) => setProfile({ ...profile, phone: e.target.value })}
                    />
                    {fields.phone && <p className="field__error">{fields.phone}</p>}
                  </div>

                  <div className="field">
                    <label className="field__label" htmlFor="p-city">Ville</label>
                    <input
                      id="p-city"
                      className={`input ${fields.city ? 'input--error' : ''}`}
                      value={profile.city ?? ''}
                      onChange={(e) => setProfile({ ...profile, city: e.target.value })}
                    />
                    {fields.city && <p className="field__error">{fields.city}</p>}
                  </div>
                </div>

                <div className="field">
                  <label className="field__label" htmlFor="p-address">Adresse</label>
                  <input
                    id="p-address"
                    className={`input ${fields.address ? 'input--error' : ''}`}
                    value={profile.address ?? ''}
                    onChange={(e) => setProfile({ ...profile, address: e.target.value })}
                  />
                  {fields.address && <p className="field__error">{fields.address}</p>}
                </div>

                <button type="submit" className="btn btn--primary" disabled={saving}>
                  {saving && <span className="spinner" aria-hidden="true" />}
                  Enregistrer les modifications
                </button>
              </form>
            </div>
          </section>
        )}
      </div>
    </>
  )
}
