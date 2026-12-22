import { useMutation } from '@tanstack/react-query'
import { Link } from 'react-router'
import { ApiError, apiPost } from '../api/client'
import { useUser } from '../auth'

export default function AccountLinks() {
  const user = useUser()
  const signOut = useMutation({
    mutationFn: async () => {
      try {
        await apiPost('/logout')
      } catch (error) {
        if (!(error instanceof ApiError && error.status === 401)) throw error // 401: already signed out
      }
    },
    // A full page load throws away everything cached about the user.
    onSuccess: () => window.location.assign('/store'),
  })

  if (user.data === null) {
    return (
      <Link to="/login" className="font-semibold hover:text-accent">
        Sign in
      </Link>
    )
  }
  if (!user.data) return null // still loading
  return (
    <>
      <Link to="/orders" className="font-semibold hover:text-accent">
        Orders
      </Link>
      <button
        type="button"
        onClick={() => signOut.mutate()}
        disabled={signOut.isPending}
        className="cursor-pointer font-semibold hover:text-accent"
      >
        {signOut.isError ? 'Sign out failed, retry' : 'Sign out'}
      </button>
    </>
  )
}
