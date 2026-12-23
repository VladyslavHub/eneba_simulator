import { useQuery } from '@tanstack/react-query'
import { apiGet } from '../../api/client'
import type { BlockProducts } from '../../api/homepage'
import ProductCard from '../ProductCard.tsx'
import { ErrorMessage, Loading } from '../Status.tsx'

type Props = { title: string; path: string; priceLabel?: string; hideWhenEmpty?: boolean }

/** A titled grid of products, loaded from the block's own endpoint. */
export default function ProductBlock({ title, path, priceLabel, hideWhenEmpty }: Props) {
  const products = useQuery({
    queryKey: ['block', path],
    queryFn: ({ signal }) => apiGet<BlockProducts>(path, signal),
  })

  if (hideWhenEmpty && products.data?.data.length === 0) return null

  return (
    <section>
      <h2 className="mb-4 text-2xl font-bold">{title}</h2>
      {products.isPending && <Loading />}
      {products.isError && <ErrorMessage onRetry={() => products.refetch()} />}
      {products.data?.data.length === 0 && <p className="text-muted">Nothing here yet.</p>}
      <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        {products.data?.data.map((product) => (
          <li key={product.slug} className="grid">
            <ProductCard product={product} priceLabel={priceLabel} />
          </li>
        ))}
      </ul>
    </section>
  )
}
