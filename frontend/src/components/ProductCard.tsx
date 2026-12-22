import { Link } from 'react-router'
import type { Product } from '../api/products'
import Price from './Price.tsx'

type Props = { product: Product; priceLabel?: string }

export default function ProductCard({ product, priceLabel = 'From' }: Props) {
  return (
    <Link to={`/product/${product.slug}`} className="flex flex-col overflow-hidden rounded-lg bg-card outline-region hover:outline-2">
      <img src={product.cover_image} alt="" loading="lazy" className="aspect-3/4 w-full object-cover" />
      <p className="bg-bar py-1 text-center text-xs">{product.platform}</p>
      <div className="flex flex-1 flex-col gap-1 p-3">
        <h2 className="line-clamp-2 text-sm font-bold">{product.name}</h2>
        <p className="text-xs font-bold text-region uppercase">{product.region}</p>
        <div className="mt-auto pt-2">
          {product.in_stock && product.price_cents !== null ? (
            <>
              <p className="text-xs text-muted">{priceLabel}</p>
              <Price cents={product.price_cents} oldCents={product.old_price_cents} />
            </>
          ) : (
            <p className="font-bold text-muted">Out of stock</p>
          )}
        </div>
      </div>
    </Link>
  )
}
