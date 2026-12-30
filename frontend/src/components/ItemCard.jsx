import { Link } from 'react-router-dom'

const API_BASE = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api'

/** Construit l'URL publique d'une photo stockée sur le disque. */
export function photoUrl(path) {
  if (!path) return null
  if (/^https?:/i.test(path)) return path
  return `${API_BASE.replace(/\/api\/?$/, '')}/storage/${path}`
}

function initials(name = '') {
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0].toUpperCase())
    .join('')
}

/**
 * Carte d'annonce (US5) : photo, disponibilité, titre, ville,
 * prix/jour, propriétaire et bouton favori.
 */
export default function ItemCard({ item }) {
  const photo = photoUrl(item.photos?.[0])

  return (
    <article className="card card--hover item-card rise">
      <Link to={`/annonces?item=${item.id}`} className="item-card__media" tabIndex={-1} aria-hidden="true">
        {photo ? (
          <img src={photo} alt="" loading="lazy" width="400" height="280" />
        ) : (
          <div className="item-card__placeholder">Kri Liya</div>
        )}
        <span className="pill pill--available item-card__badge">Disponible</span>
      </Link>

      <div className="card__body">
        <div className="item-card__top">
          <span className="item-card__category">{item.category?.name ?? 'Divers'}</span>
          <button type="button" className="item-card__heart" aria-label="Ajouter aux favoris">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z" />
            </svg>
          </button>
        </div>

        <h3 className="item-card__title">
          <Link to={`/annonces?item=${item.id}`}>{item.name}</Link>
        </h3>

        <p className="item-card__location">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
            <circle cx="12" cy="10" r="3" />
          </svg>
          {item.city}
        </p>

        <div className="item-card__foot">
          <div className="item-card__owner">
            <span className="avatar avatar--xs">{initials(item.owner?.name)}</span>
            <span>{item.owner?.name}</span>
          </div>
          <p className="item-card__price">
            <strong>{Number(item.price_per_day).toFixed(0)}</strong> DH<span>/jour</span>
          </p>
        </div>
      </div>
    </article>
  )
}
