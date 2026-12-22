import { useQuery } from '@tanstack/react-query'
import { apiGet } from './api/client'

type Health = { status: 'ok'; search: 'ok' | 'degraded' }

/** Temporary page proving the frontend, API and database are connected. */
export default function App() {
  const health = useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => apiGet<Health>('/health', signal),
  })

  return (
    <main className="grid min-h-screen place-content-center gap-2 text-center">
      <h1 className="text-2xl font-bold">Project setup</h1>
      {health.isPending && <p>Connecting to the API…</p>}
      {health.isError && <p role="alert">The API is not reachable.</p>}
      {health.isSuccess && (
        <p>
          API and database: {health.data.status}. Typo-tolerant search: {health.data.search}.
        </p>
      )}
    </main>
  )
}
