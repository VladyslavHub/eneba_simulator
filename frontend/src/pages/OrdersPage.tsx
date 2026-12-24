import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { apiGet } from '../api/client'
import { isExpired, type Order } from '../api/shop'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import { formatPrice } from '../format'
import { useTitle } from '../title'

export default function OrdersPage() {
  useTitle('Your orders')
  const orders = useQuery({
    queryKey: ['orders'],
    queryFn: ({ signal }) => apiGet<{ data: Order[] }>('/orders', signal),
  })

  if (orders.isPending) return <Loading />
  if (orders.isError) return <ErrorMessage onRetry={() => orders.refetch()} />

  return (
    <div className="mx-auto max-w-3xl">
      <h1 className="mb-4 text-2xl font-bold">Your orders</h1>
      {orders.data.data.length === 0 && (
        <p className="py-16 text-center">
          No orders yet.{' '}
          <Link to="/store" className="text-accent underline">
            Browse the store
          </Link>
        </p>
      )}
      <ul className="space-y-2">
        {orders.data.data.map((order) => (
          <li key={order.id}>
            <Link to={`/orders/${order.id}`} className="block rounded-lg bg-card p-4 outline-region hover:outline-2">
              <p className="flex justify-between gap-2 font-bold">
                <span>Order #{order.id}</span>
                <span>{formatPrice(order.total_cents)}</span>
              </p>
              <p className="text-sm text-muted">
                {new Date(order.created_at).toLocaleString('en-IE')}:{' '}
                {isExpired(order) ? 'expired' : { pending: 'awaiting payment', paid: 'paid', failed: 'cancelled' }[order.status]}
              </p>
              <p className="text-sm">{order.items.map((item) => item.product.name).join(', ')}</p>
            </Link>
          </li>
        ))}
      </ul>
    </div>
  )
}
