import { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import api from '../api/client'
import ItemCard from '../components/ItemCard'

const CATEGORIES_FALLBACK = [
  { id: 1, name: 'Bricolage', icon: 'drill' },
  { id: 2, name: 'Électronique', icon: 'tv' },
  { id: 3, name: 'Sport', icon: 'bike' },
  { id: 4, name: 'Maison', icon: 'home' },
  { id: 5, name: 'Jardin', icon: 'leaf' },
  { id: 6, name: 'Événement', icon: 'party' },
  { id: 7, name: 'Auto', icon: 'car' },
  { id: 8, name: 'Enfants', icon: 'baby' },
]

const STEPS = [
  { n: '01', title: 'Trouve ton objet', text: 'Filtre par catégorie, ville et prix. Visite l\'annonce, regarde les photos et les pièces incluses.' },
  { n: '02', title: 'Envoie ta demande', text: 'Choisis tes dates : le prix estimatif s\'affiche avant l\'envoi, et aucun chevauchement n\'est possible.' },
  { n: '03', title: 'Remise & retour', text: 'Chaque remise et chaque retour est documenté : liste de contrôle, photos, notes, date et heure.' },
]

export default function Home() {
  const navigate = useNavigate()
  const [items, setItems] = useState([])
  const [categories, setCategories] = useState(CATEGORIES_FALLBACK)
  const [q, setQ] = useState('')
  const [category, setCategory] = useState('')
  const [city, setCity] = useState('')

  useEffect(() => {
    let cancelled = false

    api.get('/items', { params: { per_page: 8 } })
      .then(({ data }) => { if (!cancelled) setItems(data.items.slice(0, 8)) })
      .catch(() => { /* API hors ligne : la page reste utilisable */ })

    api.get('/categories')
      .then(({ data }) => { if (!cancelled && data.categories?.length) setCategories(data.categories) })
      .catch(() => {})

    return () => { cancelled = true }
  }, [])

  function submitSearch(event) {
    event.preventDefault()
    const params = new URLSearchParams()
    if (q) params.set('q', q)
    if (category) params.set('category', category)
    if (city) params.set('city', city)
    navigate(`/annonces${params.size ? `?${params}` : ''}`)
  }

  return (
    <>
      {/* ---------- HERO ---------- */}
      <section className="hero">
        <div className="container hero__inner">
          <div className="hero__content">
            <span className="hero__eyebrow rise rise-1">
              <span aria-hidden="true">📍</span> Maroc · Location entre particuliers
            </span>

            <h1 className="hero__title rise rise-2">
              Prête. Loue.<br />
              <span className="hero__accent">Rends.</span>
            </h1>

            <p className="hero__lead rise rise-3">
              Des objets que tu n'utilises qu'une fois par mois attendent leur tour.
              Loue-les près de chez toi, sans friction et sans paiement en ligne.
            </p>

            <form className="searchbar rise rise-4" onSubmit={submitSearch} role="search">
              <div className="searchbar__field searchbar__field--grow">
                <label htmlFor="hero-q" className="sr-only">Rechercher un objet</label>
                <input
                  id="hero-q"
                  className="searchbar__input"
                  type="search"
                  placeholder="Perceuse, téléviseur, trottinette…"
                  value={q}
                  onChange={(e) => setQ(e.target.value)}
                />
              </div>

              <div className="searchbar__field">
                <label htmlFor="hero-cat" className="sr-only">Catégorie</label>
                <select id="hero-cat" className="searchbar__input" value={category} onChange={(e) => setCategory(e.target.value)}>
                  <option value="">Catégorie</option>
                  {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
              </div>

              <div className="searchbar__field">
                <label htmlFor="hero-city" className="sr-only">Ville</label>
                <input
                  id="hero-city"
                  className="searchbar__input"
                  type="text"
                  placeholder="Ville"
                  value={city}
                  onChange={(e) => setCity(e.target.value)}
                />
              </div>

              <button type="submit" className="btn btn--accent searchbar__submit">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" strokeWidth="2.4" strokeLinecap="round" aria-hidden="true">
                  <circle cx="11" cy="11" r="7" />
                  <path d="M21 21l-4.3-4.3" />
                </svg>
                Rechercher
              </button>
            </form>

            <dl className="hero__stats rise rise-4">
              <div><dt>Objets publiés</dt><dd>2 400+</dd></div>
              <div><dt>Villes couvertes</dt><dd>18</dd></div>
              <div><dt>Paiement en ligne</dt><dd>Aucun</dd></div>
            </dl>
          </div>

          <div className="hero__art rise rise-3" aria-hidden="true">
            <div className="hero__photo hero__collage">
              <img src="/objets/objet-perceuse.jpg" alt="" width="230" height="280" loading="eager" />
              <img src="/objets/objet-velo.jpg" alt="" width="230" height="280" loading="eager" />
              <img src="/objets/objet-trottinette.jpg" alt="" width="230" height="280" loading="eager" />
              <img src="/objets/objet-televiseur.jpg" alt="" width="230" height="280" loading="eager" />
            </div>
            <div className="hero__float hero__float--1">
              <span className="pill pill--available">Disponible</span>
              <p>Perceuse Bosch</p>
              <strong>45 DH <span>/jour</span></strong>
            </div>
            <div className="hero__float hero__float--2">
              <span className="avatar avatar--sm">ME</span>
              <div>
                <p>Remise documentée</p>
                <small>Photos + checklist</small>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ---------- CATÉGORIES ---------- */}
      <section className="section section--tight" aria-labelledby="cat-title">
        <div className="container">
          <div className="section__head">
            <span className="section__eyebrow">Explorer</span>
            <h2 className="section__title" id="cat-title">Par catégorie</h2>
          </div>

          <ul className="cat-grid">
            {categories.map((cat) => (
              <li key={cat.id}>
                <Link to={`/annonces?category=${cat.id}`} className="cat-tile">
                  <span className="cat-tile__icon" aria-hidden="true">{(cat.name ?? '?')[0]}</span>
                  <span>{cat.name}</span>
                </Link>
              </li>
            ))}
          </ul>
        </div>
      </section>

      {/* ---------- ANNONCES EN VEDETTE ---------- */}
      <section className="section" aria-labelledby="featured-title">
        <div className="container">
          <div className="section__head section__head--row">
            <div>
              <span className="section__eyebrow">À louer maintenant</span>
              <h2 className="section__title" id="featured-title">Annonces en vedette</h2>
            </div>
            <Link to="/annonces" className="btn btn--ghost btn--sm">Voir toutes les annonces →</Link>
          </div>

          {items.length === 0 ? (
            <div className="empty">
              <h3>Aucune annonce pour l'instant</h3>
              <p>Sois la première personne à publier un objet dans ta ville.</p>
            </div>
          ) : (
            <div className="item-grid">
              {items.map((item) => <ItemCard key={item.id} item={item} />)}
            </div>
          )}
        </div>
      </section>

      {/* ---------- COMMENT ÇA MARCHE ---------- */}
      <section className="section section--muted" aria-labelledby="how-title">
        <div className="container">
          <div className="section__head">
            <span className="section__eyebrow">Simple et traçable</span>
            <h2 className="section__title" id="how-title">Comment ça marche</h2>
          </div>

          <ol className="steps">
            {STEPS.map((step) => (
              <li key={step.n} className="step">
                <span className="step__num" aria-hidden="true">{step.n}</span>
                <h3>{step.title}</h3>
                <p>{step.text}</p>
              </li>
            ))}
          </ol>

          <aside className="callout">
            <div>
              <h3>Chaque remise est documentée</h3>
              <p>
                Liste de contrôle adaptée à l'objet, photos des deux côtés, notes,
                date et heure — puis confirmation du propriétaire et du locataire.
              </p>
            </div>
            <Link to="/connexion" className="btn btn--primary">Commencer</Link>
          </aside>
        </div>
      </section>

      {/* ---------- BANDE SÉCURITÉ ---------- */}
      <section className="band" aria-labelledby="band-title">
        <div className="container band__inner">
          <div>
            <h2 id="band-title">On documente, on ne promet pas d'indemnisation.</h2>
            <p>
              Pas de paiement en ligne, pas d'assurance, pas de garantie cachée :
              juste une trace claire de ce qui a été remis et de ce qui est revenu,
              pour éviter les litiges.
            </p>
          </div>
          <Link to="/annonces" className="btn btn--accent">Découvrir les annonces</Link>
        </div>
      </section>
    </>
  )
}
