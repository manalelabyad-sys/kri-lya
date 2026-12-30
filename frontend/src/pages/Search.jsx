import { useEffect, useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import api, { apiError } from '../api/client'
import ItemCard from '../components/ItemCard'

const SORTS = [
  { value: '', label: 'Plus récent' },
  { value: 'price_asc', label: 'Prix croissant' },
  { value: 'price_desc', label: 'Prix décroissant' },
]

export default function Search() {
  const [searchParams, setSearchParams] = useSearchParams()

  const [items, setItems] = useState([])
  const [categories, setCategories] = useState([])
  const [meta, setMeta] = useState({ total: 0 })
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  // Filtres pilotés par l'URL : partageables et persistants.
  const [q, setQ] = useState(searchParams.get('q') ?? '')
  const [category, setCategory] = useState(searchParams.get('category') ?? '')
  const [city, setCity] = useState(searchParams.get('city') ?? '')
  const [minPrice, setMinPrice] = useState(searchParams.get('min_price') ?? '')
  const [maxPrice, setMaxPrice] = useState(searchParams.get('max_price') ?? '')
  const [sort, setSort] = useState(searchParams.get('sort') ?? '')

  const params = useMemo(() => {
    const p = {}
    if (q) p.q = q
    if (category) p.category = category
    if (city) p.city = city
    if (minPrice) p.min_price = minPrice
    if (maxPrice) p.max_price = maxPrice
    if (sort) p.sort = sort
    return p
  }, [q, category, city, minPrice, maxPrice, sort])

  useEffect(() => {
    api.get('/categories')
      .then(({ data }) => setCategories(data.categories))
      .catch(() => {})
  }, [])

  useEffect(() => {
    let cancelled = false
    setLoading(true)
    setError('')

    const timer = setTimeout(() => {
      api.get('/items', { params })
        .then(({ data }) => {
          if (cancelled) return
          setItems(data.items)
          setMeta(data.meta)
          setSearchParams(params, { replace: true })
        })
        .catch((err) => { if (!cancelled) setError(apiError(err)) })
        .finally(() => { if (!cancelled) setLoading(false) })
    }, 250) // anti-rebond : on ne requête pas à chaque frappe

    return () => { cancelled = true; clearTimeout(timer) }
  }, [params, setSearchParams])

  function reset() {
    setQ(''); setCategory(''); setCity(''); setMinPrice(''); setMaxPrice(''); setSort('')
  }

  return (
    <>
      <header className="page-hero">
        <div className="container">
          <h1>Trouve ton objet</h1>
          <p>Filtre par catégorie, ville et prix — {meta.total} annonce{meta.total > 1 ? 's' : ''} trouvée{meta.total > 1 ? 's' : ''}.</p>
        </div>
      </header>

      <div className="container search-layout">
        {/* ---------- FILTRES ---------- */}
        <aside className="filters" aria-label="Filtres de recherche">
          <div className="filters__head">
            <h2>Filtres</h2>
            <button type="button" className="filters__reset" onClick={reset}>Réinitialiser</button>
          </div>

          <div className="field">
            <label className="field__label" htmlFor="f-q">Mots-clés</label>
            <input id="f-q" className="input" type="search" placeholder="Ex. perceuse" value={q} onChange={(e) => setQ(e.target.value)} />
          </div>

          <fieldset className="filter-group">
            <legend className="field__label">Catégorie</legend>
            <label className="check">
              <input type="radio" name="category" checked={category === ''} onChange={() => setCategory('')} />
              <span>Toutes</span>
            </label>
            {categories.map((c) => (
              <label className="check" key={c.id}>
                <input
                  type="radio"
                  name="category"
                  checked={String(category) === String(c.id)}
                  onChange={() => setCategory(String(c.id))}
                />
                <span>{c.name}</span>
              </label>
            ))}
          </fieldset>

          <div className="field">
            <label className="field__label" htmlFor="f-city">Ville</label>
            <input id="f-city" className="input" type="text" placeholder="Casablanca…" value={city} onChange={(e) => setCity(e.target.value)} />
          </div>

          <div className="field">
            <label className="field__label" htmlFor="f-min">
              Prix / jour — min. <strong>{minPrice || 0} DH</strong>
            </label>
            <input
              id="f-min"
              className="range"
              type="range"
              min="0"
              max="500"
              step="5"
              value={minPrice || 0}
              onChange={(e) => setMinPrice(e.target.value === '0' ? '' : e.target.value)}
            />
          </div>

          <div className="field">
            <label className="field__label" htmlFor="f-max">
              Prix / jour — max. <strong>{maxPrice || 500} DH</strong>
            </label>
            <input
              id="f-max"
              className="range"
              type="range"
              min="0"
              max="500"
              step="5"
              value={maxPrice || 500}
              onChange={(e) => setMaxPrice(e.target.value === '500' ? '' : e.target.value)}
            />
          </div>
        </aside>

        {/* ---------- RÉSULTATS ---------- */}
        <section className="results" aria-label="Résultats">
          <div className="results__bar">
            <p aria-live="polite">
              {loading ? 'Recherche en cours…' : `${meta.total} objet${meta.total > 1 ? 's' : ''}`}
            </p>
            <label className="results__sort">
              <span className="sr-only">Trier par</span>
              <select className="select" value={sort} onChange={(e) => setSort(e.target.value)}>
                {SORTS.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
              </select>
            </label>
          </div>

          {error && <div className="form-alert form-alert--error" role="alert">{error}</div>}

          {loading ? (
            <div className="item-grid" aria-hidden="true">
              {Array.from({ length: 6 }).map((_, i) => <div key={i} className="skeleton" />)}
            </div>
          ) : items.length === 0 ? (
            <div className="empty">
              <h3>Aucun objet ne correspond</h3>
              <p>Élargis tes critères : augmente le prix maximum ou change de ville.</p>
              <button type="button" className="btn btn--ghost btn--sm" onClick={reset} style={{ marginTop: '1.25rem' }}>
                Réinitialiser les filtres
              </button>
            </div>
          ) : (
            <div className="item-grid">
              {items.map((item) => <ItemCard key={item.id} item={item} />)}
            </div>
          )}
        </section>
      </div>
    </>
  )
}
