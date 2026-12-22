import { Link } from 'react-router'
import type { Product } from '../api/products'
import Price from './Price.tsx'

export default function ProductCard({ product }: { product: Product }) {
  return (
    <Link to={`/product/${product.slug}`} className="flex flex-col bg-card outline-region hover:outline-2">
      <div className="relative">
        <img src={product.cover_image} alt="" loading="lazy" className="aspect-3/4 w-full object-cover" />
        <p className="absolute inset-x-0 bottom-0 bg-card py-1 text-center text-xs">{product.platform}</p>
      </div>
      <div className="flex flex-1 flex-col gap-1 p-3">
        <h2 className="line-clamp-2 text-sm font-bold">{product.name}</h2>
        <p className="text-xs font-bold text-region uppercase">{product.region}</p>
        <div className="mt-auto pt-2">
          {product.in_stock && product.price_cents !== null ? (
            <>
              <p className="text-xs text-muted">From</p>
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
