import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { apiGet } from '../api/client'
import type { Product } from '../api/products'
import { useUser } from '../auth'
import ProductCard from '../components/ProductCard.tsx'
import { ErrorMessage, Loading } from '../components/Status.tsx'
import { useTitle } from '../title'

export default function WishlistPage() {
  useTitle('Your wishlist')
  const user = useUser()
  const wishlist = useQuery({
    queryKey: ['wishlist', user.data?.id],
    queryFn: ({ signal }) => apiGet<{ data: Product[] }>('/wishlist', signal),
  })

  if (wishlist.isPending) return <Loading />
  if (wishlist.isError) return <ErrorMessage onRetry={() => wishlist.refetch()} />

  return (
    <div>
      <h1 className="mb-4 text-2xl font-bold">Your wishlist</h1>
      {wishlist.data.data.length === 0 && (
        <p className="py-16 text-center">
          Your wishlist is empty.{' '}
          <Link to="/store" className="text-accent underline">
            Browse the store
          </Link>
        </p>
      )}
      <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        {wishlist.data.data.map((product) => (
          <li key={product.slug} className="grid">
            <ProductCard product={product} />
          </li>
        ))}
      </ul>
    </div>
  )
}
