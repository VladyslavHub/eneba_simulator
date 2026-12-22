import { Link } from 'react-router'
import type { Offer } from '../api/products'
import { MAX_LINES, MAX_QUANTITY, setQuantity, useCart } from '../cart'

export default function AddToCart({ offer }: { offer: Offer }) {
  const cart = useCart()
  const inCart = cart.find((line) => line.offer_id === offer.id)?.quantity ?? 0

  let label = 'Add to cart'
  if (offer.stock === 0) label = 'Out of stock'
  else if (inCart >= Math.min(offer.stock, MAX_QUANTITY)) label = 'Limit reached'
  else if (inCart === 0 && cart.length >= MAX_LINES) label = 'Cart is full'

  return (
    <div className="mt-2">
      <button
        type="button"
        disabled={label !== 'Add to cart'}
        onClick={() => setQuantity(offer.id, inCart + 1)}
        aria-label={`${label}, from ${offer.seller.name}`}
        className="cursor-pointer bg-accent px-4 py-2 font-bold text-card disabled:cursor-default disabled:opacity-50"
      >
        {label}
      </button>
      <p role="status" className="text-sm">
        {inCart > 0 && (
          <Link to="/cart" className="text-accent underline">
            {inCart} in cart
          </Link>
        )}
      </p>
    </div>
  )
}
