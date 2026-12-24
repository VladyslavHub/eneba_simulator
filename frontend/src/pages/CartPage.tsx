import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate } from 'react-router'
import { ApiError, apiGet, apiPost, errorText } from '../api/client'
import { type CartOffer, isExpired, type Order } from '../api/shop'
import { useUser } from '../auth'
import { type CartLine, MAX_QUANTITY, setQuantity, useCart } from '../cart'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import { formatPrice } from '../format'
import { useTitle } from '../title'

export default function CartPage() {
  useTitle('Cart')
  const cart = useCart()
  const user = useUser()
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const ids = cart.map((line) => line.offer_id).join(',')
  const offers = useQuery({
    queryKey: ['offers', ids],
    queryFn: ({ signal }) => apiGet<{ data: CartOffer[] }>(`/offers?ids=${ids}`, signal),
    enabled: ids !== '',
    placeholderData: keepPreviousData, // no flash of "Loading" when a line is removed
  })

  const orders = useQuery({
    queryKey: ['orders'],
    queryFn: ({ signal }) => apiGet<{ data: Order[] }>('/orders', signal),
    enabled: Boolean(user.data),
  })
  // An account has at most one unpaid order. Its keys count as out of stock, also for this buyer.
  const unpaid = orders.data?.data.find((order) => order.status === 'pending' && !isExpired(order))

  // Creating the order reserves the keys; payment happens on the order's page.
  const order = useMutation({
    mutationFn: (items: CartLine[]) => apiPost<{ data: Order }>('/orders', { items }),
    onSuccess: (response) => {
      queryClient.setQueryData(['orders', String(response.data.id)], response)
      navigate(`/orders/${response.data.id}`)
    },
    onError: () => queryClient.invalidateQueries({ queryKey: ['offers'] }), // stock has changed
  })

  if (cart.length === 0) {
    return (
      <div className="py-16 text-center">
        <h1 className="mb-3 text-2xl font-bold">Your cart is empty</h1>
        <Link to="/store" className="btn">
          Go to the store
        </Link>
      </div>
    )
  }
  if (offers.isPending) return <Loading />
  if (offers.isError) return <ErrorMessage onRetry={() => offers.refetch()} />

  const lines = cart.map((line) => ({ ...line, offer: offers.data.data.find((offer) => offer.id === line.offer_id) }))
  const total = lines.reduce((sum, line) => sum + (line.offer?.price_cents ?? 0) * line.quantity, 0)
  // Low stock only warns: the keys may be held by this buyer's own unpaid order, which a new checkout
  // releases. The server decides.
  const blocked = lines.some((line) => !line.offer)

  function orderError() {
    const body = order.error instanceof ApiError && order.error.status === 409 ? order.error.body : null
    const name = lines.find((line) => line.offer_id === body?.offer_id)?.offer?.product.name
    return name ? `Not enough keys for ${name}: ${body?.available} left.` : errorText(order.error)
  }

  return (
    <div className="mx-auto max-w-3xl">
      <h1 className="mb-4 text-2xl font-bold">Cart</h1>
      <ul className="space-y-2">
        {lines.map(({ offer_id, quantity, offer }) => {
          const max = Math.min(offer?.stock ?? 0, MAX_QUANTITY)
          const name = offer?.product.name ?? 'this offer'
          return (
            <li key={offer_id} className="flex flex-wrap items-center gap-3 rounded-lg bg-card p-3">
              {offer ? (
                <>
                  <img src={offer.product.cover_image} alt="" className="h-20 w-15 object-cover" />
                  <div className="min-w-40 flex-1">
                    <Link to={`/product/${offer.product.slug}`} className="font-bold hover:text-accent">
                      {name}
                    </Link>
                    <p className="text-sm text-muted">
                      {offer.product.platform}, {offer.product.region}, sold by {offer.seller.name}
                    </p>
                    <p className="text-sm">{formatPrice(offer.price_cents)} each</p>
                    {offer.stock < quantity && (
                      <p className="text-sm font-bold text-accent">
                        {offer.stock === 0 ? 'Out of stock.' : `Only ${offer.stock} left.`}
                        {unpaid?.items.some((item) => item.offer_id === offer_id) && (
                          <>
                            {' '}
                            Your{' '}
                            <Link to={`/orders/${unpaid.id}`} className="underline">
                              unpaid order
                            </Link>{' '}
                            is holding keys: checking out again releases them.
                          </>
                        )}
                      </p>
                    )}
                  </div>
                  {offer.stock > 0 && (
                    <select
                      aria-label={`Quantity of ${name}`}
                      value={quantity}
                      onChange={(event) => setQuantity(offer_id, Number(event.target.value))}
                      className="border border-muted p-2"
                    >
                      {/* A quantity above the stock stays listed until the buyer lowers it. */}
                      {Array.from({ length: Math.max(max, quantity) }, (_, index) => index + 1).map((count) => (
                        <option key={count} disabled={count > max}>
                          {count}
                        </option>
                      ))}
                    </select>
                  )}
                </>
              ) : (
                <p className="flex-1">{offers.isPlaceholderData ? 'Loading…' : 'This offer is no longer available.'}</p>
              )}
              <button
                type="button"
                onClick={() => setQuantity(offer_id, 0)}
                aria-label={`Remove ${name}`}
                className="cursor-pointer text-accent underline"
              >
                Remove
              </button>
            </li>
          )
        })}
      </ul>

      <div className="mt-4 rounded-lg bg-panel p-4 text-right">
        <p className="mb-3 text-xl font-bold">Total: {formatPrice(total)}</p>
        {order.isError && (
          <p role="alert" className="mb-3 font-bold text-accent">
            {orderError()}
          </p>
        )}
        {user.data === null ? (
          <Link to="/login?next=/cart" className="btn">
            Sign in to check out
          </Link>
        ) : (
          <button
            type="button"
            disabled={user.isPending || blocked || order.isPending}
            onClick={() => order.mutate(cart)}
            className="btn"
          >
            {order.isPending ? 'Reserving keys…' : 'Checkout'}
          </button>
        )}
        <p className="mt-2 text-sm text-muted">Checkout holds your keys for 10 minutes while you pay.</p>
      </div>
    </div>
  )
}
