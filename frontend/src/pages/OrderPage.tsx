import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router'
import { ApiError, apiGet, apiPost, errorText } from '../api/client'
import { isExpired, type Order } from '../api/shop'
import { useUser } from '../auth'
import { removeBought } from '../cart'
import CopyButton from '../components/CopyButton.tsx'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import { formatPrice } from '../format'
import { useTitle } from '../title'
import NotFoundPage from './NotFoundPage.tsx'

/** One order: the payment step while it is pending, the keys once it is paid. */
export default function OrderPage() {
  const { id = '' } = useParams()
  const queryClient = useQueryClient()
  const order = useQuery({
    queryKey: ['orders', id],
    queryFn: ({ signal }) => apiGet<{ data: Order }>(`/orders/${encodeURIComponent(id)}`, signal),
  })

  useTitle(order.data && `Order #${order.data.data.id}`)
  const user = useUser().data

  // Paying and cancelling are the same kind of request: both answer with the updated order.
  const act = useMutation({
    mutationFn: (action: 'pay' | 'cancel') => apiPost<{ data: Order }>(`/orders/${encodeURIComponent(id)}/${action}`),
    onSuccess: (response) => {
      if (response.data.status === 'paid') removeBought(response.data.items)
      queryClient.setQueryData(['orders', id], response)
      queryClient.invalidateQueries({ queryKey: ['user'] }) // the balance has changed
    },
    // For example expired, already paid in another tab, or less money than shown: ask the server again.
    onError: () => {
      queryClient.invalidateQueries({ queryKey: ['orders', id] })
      queryClient.invalidateQueries({ queryKey: ['user'] })
    },
  })

  // Re-render every second while the countdown is running.
  const [now, setNow] = useState(Date.now)
  const pending = order.data?.data.status === 'pending'
  useEffect(() => {
    if (!pending) return
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [pending])

  if (order.isPending) return <Loading />
  // Keep showing an order we already have if only a refresh failed.
  if (!order.data) {
    if (order.error instanceof ApiError && [403, 404].includes(order.error.status)) return <NotFoundPage />
    return <ErrorMessage onRetry={() => order.refetch()} />
  }

  const { status, items, total_cents, expires_at } = order.data.data
  const expired = isExpired(order.data.data, now)
  const secondsLeft = Math.max(0, Math.ceil((Date.parse(expires_at ?? '') - now) / 1000)) || 0

  const balance = user?.balance_cents ?? 0
  const shortfall = Math.max(0, total_cents - balance)

  return (
    <div className="mx-auto max-w-3xl space-y-4">
      <h1 className="text-2xl font-bold">Order #{order.data.data.id}</h1>

      {status === 'paid' && (
        <p role="status" className="rounded-lg bg-panel p-4 font-bold text-discount">
          Payment successful. Your keys are below.
        </p>
      )}
      {(status === 'failed' || expired) && (
        <div role="alert" className="rounded-lg bg-panel p-4">
          <p className="mb-2 font-bold">
            {expired ? 'Your reservation expired.' : 'This order was cancelled.'} You have not been charged.
          </p>
          <Link to="/cart" className="text-accent underline">
            Back to cart to try again
          </Link>
        </div>
      )}

      <ul className="space-y-2">
        {items.map((item) => (
          <li key={item.offer_id} className="rounded-lg bg-card p-3">
            <div className="flex items-center gap-3">
              <img src={item.product.cover_image} alt="" className="h-20 w-15 object-cover" />
              <div className="min-w-0 flex-1">
                <p className="font-bold">{item.product.name}</p>
                <p className="text-sm text-muted">
                  {item.product.platform}, sold by {item.seller.name}
                </p>
                <p className="text-sm">
                  {item.quantity} × {formatPrice(item.price_cents)}
                </p>
              </div>
            </div>
            {item.keys.length > 0 && (
              <ul className="mt-3 space-y-2">
                {item.keys.map((key) => (
                  <li key={key} className="flex flex-wrap items-center justify-between gap-2 bg-bar p-2">
                    <code className="break-all">{key}</code>
                    <CopyButton text={key} />
                  </li>
                ))}
              </ul>
            )}
          </li>
        ))}
      </ul>
      <p className="text-right text-xl font-bold">Total: {formatPrice(total_cents)}</p>

      {status === 'pending' && !expired && (
        <section className="rounded-lg bg-panel p-4">
          <h2 className="text-xl font-bold">Payment</h2>
          <p className="text-sm text-muted">This is a demo. You pay with demo money, and no card is needed.</p>
          <p className="mt-3">
            Your balance: <span className="font-bold">{formatPrice(balance)}</span>
          </p>
          {shortfall > 0 && (
            <p className="font-bold text-accent">
              You need {formatPrice(shortfall)} more.{' '}
              <Link to={`/account?next=/orders/${order.data.data.id}`} className="underline">
                Top up and come back
              </Link>
            </p>
          )}
          {expires_at && (
            <p className="my-3">
              Your keys are held for{' '}
              <span role="timer" className="font-bold text-accent">
                {Math.floor(secondsLeft / 60)}:{String(secondsLeft % 60).padStart(2, '0')}
              </span>
            </p>
          )}
          {act.isError && (
            <p role="alert" className="mb-3 font-bold text-accent">
              {errorText(act.error)}
            </p>
          )}
          <div className="flex flex-wrap gap-2">
            <button
              type="button"
              disabled={act.isPending || shortfall > 0}
              onClick={() => act.mutate('pay')}
              className="btn disabled:opacity-50"
            >
              Pay with balance
            </button>
            <button type="button" disabled={act.isPending} onClick={() => act.mutate('cancel')} className="btn-outline">
              Cancel order
            </button>
          </div>
        </section>
      )}
    </div>
  )
}
