import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { apiGet } from '../../api/client'
import type { Banner as BannerResponse } from '../../api/homepage'
import { ErrorMessage, Loading } from '../Status.tsx'

export default function Banner({ title }: { title: string }) {
  const banner = useQuery({
    queryKey: ['homepage', 'banner'],
    queryFn: ({ signal }) => apiGet<BannerResponse>('/homepage/banner', signal),
  })

  return (
    <section className="rounded-lg bg-linear-to-r from-bar to-panel px-6 py-10 sm:px-10 sm:py-14">
      <h1 className="text-3xl font-extrabold tracking-tight sm:text-5xl">{title}</h1>
      {banner.isPending && <Loading />}
      {banner.isError && <ErrorMessage onRetry={() => banner.refetch()} />}
      {banner.data && <p className="mt-3 max-w-xl text-lg text-muted">{banner.data.data.text}</p>}
      <Link to="/store" className="btn mt-6">
        Browse all games
      </Link>
    </section>
  )
}
