import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { ApiError, apiGet } from '../api/client'
import type { ProductDetails } from '../api/products'
import AddToCart from '../components/AddToCart.tsx'
import ProductBlock from '../components/homepage/ProductBlock.tsx'
import Price from '../components/Price.tsx'
import ProductActions from '../components/ProductActions.tsx'
import RecentlyViewed from '../components/RecentlyViewed.tsx'
import RedeemSteps from '../components/RedeemSteps.tsx'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import { useTitle } from '../title'
import NotFoundPage from './NotFoundPage.tsx'

export default function ProductPage() {
  const { slug = '' } = useParams()
  const product = useQuery({
    queryKey: ['product', slug],
    queryFn: ({ signal }) => apiGet<ProductDetails>(`/products/${encodeURIComponent(slug)}`, signal),
  })

  useTitle(product.data?.data.name)

  if (product.isPending) return <Loading />
  if (product.isError) {
    if (product.error instanceof ApiError && product.error.status === 404) return <NotFoundPage />
    return <ErrorMessage onRetry={() => product.refetch()} />
  }

  const { name, category, platform, region, genre, developer, description, cover_image, offers, likes, dislikes } = product.data.data
  // Offers that can be bought first, cheapest first.
  const sorted = [...offers].sort(
    (a, b) => Number(a.stock === 0) - Number(b.stock === 0) || a.price_cents - b.price_cents,
  )

  return (
    <div className="space-y-10">
      <article className="grid items-start gap-6 md:grid-cols-[18rem_1fr]">
        <img src={cover_image} alt="" className="mx-auto w-full max-w-72 rounded-lg" />
        <div className="space-y-6">
          <header>
            <h1 className="text-3xl font-bold">{name}</h1>
            <dl className="mt-3 flex flex-wrap gap-2 text-sm">
              {Object.entries({ Type: category, Platform: platform, Region: region, Genre: genre })
              // Only games have a genre.
              .filter(([, value]) => value)
              .map(([label, value]) => (
                <div key={label} className="rounded-md bg-panel px-3 py-1">
                  <dt className="inline text-muted">{label}: </dt>
                  <dd className="inline font-bold">{value}</dd>
                </div>
                ))}
            </dl>
            {developer && (
              <p className="mt-3 text-sm">
                <span className="text-muted">Developer: </span>
                <Link to={`/store?${new URLSearchParams({ developer })}`} className="font-bold text-accent hover:underline">
                  {developer}
                </Link>
              </p>
            )}
            </header>

          <ProductActions key={slug} slug={slug} likes={likes} dislikes={dislikes} />

          <section>
            <h2 className="mb-2 text-xl font-bold">Offers</h2>
            {sorted.length === 0 && <p className="text-muted">No sellers offer this product right now.</p>}
            <ul className="space-y-2">
              {sorted.map((offer) => (
                <li key={offer.id} className="flex items-center justify-between gap-4 rounded-lg bg-card p-4">
                  <div>
                    <p className="font-bold">{offer.seller.name}</p>
                    <p className="text-sm text-muted">Rating {Number(offer.seller.rating).toFixed(1)}</p>
                    <p className={`text-sm ${offer.stock > 0 ? 'text-region' : 'text-muted'}`}>
                      {offer.stock > 0 ? `${offer.stock} in stock` : 'Out of stock'}
                    </p>
                  </div>
                  <div className="text-right">
                    <Price cents={offer.price_cents} oldCents={offer.old_price_cents} />
                    <AddToCart offer={offer} />
                  </div>
                </li>
              ))}
            </ul>
          </section>

          <RedeemSteps category={category} platform={platform} />

          <section>
            <h2 className="mb-2 text-xl font-bold">Description</h2>
            <p className="whitespace-pre-line">{description}</p>
          </section>
        </div>
      </article>
      <ProductBlock title="Similar products" path={`/products/${encodeURIComponent(slug)}/similar`} hideWhenEmpty />
      <RecentlyViewed current={{ slug, name, cover_image }} />
    </div>
  )
}
