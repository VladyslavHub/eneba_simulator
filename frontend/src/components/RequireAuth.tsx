import { Navigate, Outlet, useLocation } from 'react-router'
import { useUser } from '../auth'
import { ErrorMessage, Loading } from './Status.tsx'

/** Wraps the pages that need an account. The API checks this too; this is only for the screen. */
export default function RequireAuth() {
  const user = useUser()
  const { pathname, search } = useLocation()

  if (user.data) return <Outlet />
  if (user.data === null) {
    return <Navigate to={`/login?next=${encodeURIComponent(pathname + search)}`} replace />
  }
  if (user.isError) return <ErrorMessage onRetry={() => user.refetch()} />
  return <Loading />
}
