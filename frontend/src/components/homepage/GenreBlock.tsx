import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { apiGet } from '../../api/client'
import type { Genres } from '../../api/homepage'
import { ErrorMessage, Loading } from '../Status.tsx'

/** Buttons that open the store filtered to one genre. */
export default function GenreBlock({ title }: { title: string }) {
  const genres = useQuery({
    queryKey: ['homepage', 'genres'],
    queryFn: ({ signal }) => apiGet<Genres>('/homepage/genres', signal),
  })

  return (
    <section>
      <h2 className="mb-4 text-2xl font-bold">{title}</h2>
      {genres.isPending && <Loading />}
      {genres.isError && <ErrorMessage onRetry={() => genres.refetch()} />}
      <ul className="flex flex-wrap gap-2">
        <li>
          <Link to="/store" className="btn">
            Show all
          </Link>
        </li>
        {genres.data?.data.map((genre) => (
          <li key={genre}>
            <Link to={`/store?${new URLSearchParams({ genre })}`} className="btn-outline">
              {genre}
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
