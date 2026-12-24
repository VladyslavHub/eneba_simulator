import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { ApiError, apiGet } from '../api/client'
import type { ProductList } from '../api/products'
import ProductCard from '../components/ProductCard.tsx'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import StoreFilters from '../components/StoreFilters.tsx'
import { useTitle } from '../title'

const CATEGORY_HEADINGS = new Map([
  ['Game', 'Games'],
  ['Gift card', 'eGift Cards'],
  ['Software', 'Software'],
  ['Subscription', 'Subscriptions'],
])

/** The URL is the only place filters, sorting and page are stored, so links and "back" just work. */
export default function StorePage() {
  const [params, setParams] = useSearchParams()
  const queryClient = useQueryClient()
  const [showFilters, setShowFilters] = useState(false) // phones only

  const query = params.toString()
  const products = useQuery({
    queryKey: ['products', query],
    queryFn: ({ signal }) => apiGet<ProductList>(`/products?${query}`, signal),
    placeholderData: keepPreviousData, // keep the old list on screen while the next one loads
  })

  function update(changes: Record<string, string>) {
    const next = new URLSearchParams(params)
    next.delete('page') // a changed filter starts again from page 1
    for (const [name, value] of Object.entries(changes)) {
      if (value) next.set(name, value)
      else next.delete(name)
    }
    setParams(next)
  }

  const search = params.get('search')
  const sort = params.get('sort') ?? ''
  const isSale = params.get('deals') === '1'
  const category = CATEGORY_HEADINGS.get(params.get('category') ?? '') ?? 'All products'
  const heading = search ? `Results for "${search}"` : isSale ? 'Winter Sale' : category
  useTitle(heading)

  return (
    <>
      <h1 className="mb-4 text-2xl font-bold break-words">{heading}</h1>
      <div className="grid items-start gap-4 md:grid-cols-[15rem_1fr]">
        <aside>
          <button
            type="button"
            aria-expanded={showFilters}
            onClick={() => setShowFilters(!showFilters)}
            className="w-full cursor-pointer rounded-md bg-panel py-2 font-bold md:hidden"
          >
            {showFilters ? 'Hide filters' : 'Show filters'}
          </button>
          <div className={`${showFilters ? 'mt-2' : 'hidden'} md:mt-0 md:block`}>
            <StoreFilters params={params} onChange={update} />
          </div>
          {query && (
            <Link to="/store" className="mt-3 inline-block text-accent hover:underline">
              Clear all
            </Link>
          )}
        </aside>

        <section>
          <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p aria-live="polite">{products.data && `Results found: ${products.data.meta.total}`}</p>
            <label className="text-sm">
              Sort by{' '}
              <select
                // Without a search, "popularity" is the default option.
                value={!search && sort === 'popularity' ? '' : sort}
                onChange={(event) => update({ sort: event.target.value })}
                className="p-2"
              >
                <option value="">{search ? 'Best match' : 'Most popular'}</option>
                {search && <option value="popularity">Most popular</option>}
                <option value="price_asc">Price: low to high</option>
                <option value="price_desc">Price: high to low</option>
                <option value="name">Name</option>
              </select>
            </label>
          </div>
          {results()}
        </section>
      </div>
    </>
  )

  function results() {
    if (products.isPending) return <Loading />
    if (products.isError) {
      // 422 means the API rejected a value in the URL, so asking again would not help.
      if (products.error instanceof ApiError && products.error.status === 422) {
        return (
          <p role="alert" className="py-16 text-center">
            Some filters in the address are not valid.{' '}
            <Link to="/store" className="text-accent underline">
              Clear filters
            </Link>
          </p>
        )
      }
      // Refetch everything on screen, so the filter dropdowns recover too.
      return <ErrorMessage onRetry={() => queryClient.refetchQueries({ type: 'active' })} />
    }

    const { data, meta } = products.data
    // For example ?page=999: there are matches, just not on this page.
    if (data.length === 0 && meta.total > 0) {
      const firstPage = new URLSearchParams(params)
      firstPage.delete('page')
      return (
        <p className="py-16 text-center">
          This page is empty.{' '}
          <Link to={`?${firstPage}`} className="text-accent underline">
            Back to page 1
          </Link>
        </p>
      )
    }
    if (data.length === 0) {
      return (
        <p className="py-16 text-center">
          Nothing matches.{' '}
          <Link to="/store" className="text-accent underline">
            See all products
          </Link>
        </p>
      )
    }

    return (
      <div className={products.isPlaceholderData ? 'opacity-50' : ''}>
        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
          {data.map((product) => (
            <li key={product.slug} className="grid">
              {/* Not "From": a cheaper full-price offer may exist. */}
              <ProductCard product={product} priceLabel={isSale ? 'Deal price' : undefined} />
            </li>
          ))}
        </ul>
        {meta.last_page > 1 && pagination(meta.current_page, meta.last_page)}
      </div>
    )
  }

  function pagination(current: number, last: number) {
    const pageUrl = (page: number) => {
      const next = new URLSearchParams(params)
      next.set('page', String(page))
      return `?${next}`
    }

    // shortcut: every page number is listed; trim the middle if the catalogue reaches many pages.
    return (
      <nav aria-label="Pages" className="mt-6 flex flex-wrap justify-center gap-2">
        {Array.from({ length: last }, (_, index) => index + 1).map((page) => (
          <Link
            key={page}
            to={pageUrl(page)}
            onClick={() => window.scrollTo(0, 0)}
            aria-current={page === current ? 'page' : undefined}
            className={`min-w-10 rounded-md px-3 py-2 text-center font-bold ${page === current ? 'bg-accent text-card' : 'bg-panel'}`}
          >
            {page}
          </Link>
        ))}
      </nav>
    )
  }
}
