import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { apiGet } from '../../api/client'
import type { Banner as BannerResponse, BlockProducts } from '../../api/homepage'
import { ErrorMessage, Loading } from '../Status.tsx'

export default function Banner({ title }: { title: string }) {
  const banner = useQuery({
    queryKey: ['homepage', 'banner'],
    queryFn: ({ signal }) => apiGet<BannerResponse>('/homepage/banner', signal),
  })

  // The same request as the deals block, so it is made once. Its first product has the biggest discount.
  const deals = useQuery({
    queryKey: ['block', '/homepage/deals'],
    queryFn: ({ signal }) => apiGet<BlockProducts>('/homepage/deals', signal),
  })
  const best = deals.data?.data[0]
  const discount = best?.old_price_cents && best.price_cents ? Math.round((1 - best.price_cents / best.old_price_cents) * 100) : 0

  return (
    <section className="rounded-lg bg-linear-to-r from-bar to-panel px-6 py-10 sm:px-10 sm:py-14">
      <h1 className="text-3xl font-extrabold tracking-tight sm:text-5xl">{title}</h1>
      {banner.isPending && <Loading />}
      {banner.isError && <ErrorMessage onRetry={() => banner.refetch()} />}
      {banner.data && <p className="mt-3 max-w-xl text-lg text-muted">{banner.data.data.text}</p>}
      {discount > 0 && (
        <Link to="/store?deals=1" className="btn-sale mt-5 inline-block px-4 py-3 sm:px-6 sm:text-lg">
          Shop the sale: up to {discount}% off
        </Link>
      )}
    </section>
  )
}
