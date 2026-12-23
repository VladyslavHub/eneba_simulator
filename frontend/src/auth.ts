import { type QueryClient, useQuery } from '@tanstack/react-query'
import { ApiError, apiGet } from './api/client'
import type { User } from './api/shop'

async function fetchUser(signal: AbortSignal): Promise<User | null> {
  try {
    return (await apiGet<{ data: User }>('/user', signal)).data
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) return null // signed out, not a failure
    throw error
  }
}

/** data is the user, or null when signed out. */
export function useUser() {
  return useQuery({ queryKey: ['user'], queryFn: ({ signal }) => fetchUser(signal) })
}

/** Sets who is signed in and forgets the previous person's orders, wishlist and votes. */
export function setUser(queryClient: QueryClient, user: User | null) {
  queryClient.setQueryData(['user'], user)
  for (const key of ['orders', 'wishlist', 'mine']) queryClient.removeQueries({ queryKey: [key] })
}

/** Only paths on our own site, so a crafted ?next= link cannot send a buyer elsewhere. */
export function safePath(next: string | null) {
  if (!next?.startsWith('/')) return '/store'
  const url = new URL(next, window.location.origin)
  const path = url.pathname + url.search + url.hash
  return url.origin === window.location.origin && !path.startsWith('//') ? path : '/store'
}
