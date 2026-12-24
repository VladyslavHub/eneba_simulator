/** Shapes of the account, cart and order API responses. All prices are in cents. */
import type { Product } from './products'

export type User = { id: number; name: string; email: string; email_verified: boolean; balance_cents: number }

type OfferProduct = Pick<Product, 'name' | 'slug' | 'cover_image' | 'platform' | 'region'>

export type CartOffer = {
  id: number
  price_cents: number
  stock: number
  seller: { name: string }
  product: OfferProduct
}

export type Order = {
  id: number
  status: 'pending' | 'paid' | 'failed'
  total_cents: number
  created_at: string
  expires_at: string | null
  items: {
    offer_id: number
    quantity: number
    price_cents: number
    seller: { name: string }
    product: Omit<OfferProduct, 'region'>
    keys: string[] // empty until paid
  }[]
}

// shortcut: uses the buyer's clock. The server still refuses late payments; if wrong clocks become a
// problem, have the API send the seconds left.
export const isExpired = (order: Order, now = Date.now()) =>
  order.status === 'pending' && order.expires_at !== null && Date.parse(order.expires_at) <= now
