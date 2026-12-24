import { useMutation } from '@tanstack/react-query'
import { Link } from 'react-router'
import { ApiError, apiPost } from '../api/client'
import { useUser } from '../auth'
import { formatPrice } from '../format'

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

  const icon = (
    <svg viewBox="0 0 24 24" aria-hidden="true" className="size-6 shrink-0 fill-none stroke-current stroke-2">
      <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21c0-4 4-6 8-6s8 2 8 6" strokeLinecap="round" />
    </svg>
  )

  if (user.data === null) {
    return (
      <span className="flex items-center gap-2 font-semibold">
        {icon}
        <Link to="/login" className="hover:text-accent">
          Log in
        </Link>
        <span aria-hidden="true">|</span>
        <Link to="/register" className="hover:text-accent">
          Register
        </Link>
      </span>
    )
  }
  if (!user.data) return null // still loading
  return (
    <>
      <Link to="/account" title="Your account" className="flex items-center gap-2 font-semibold hover:text-accent">
        {icon}
        {/* Cut short, so a long name cannot push the header off a phone screen. */}
        <span className="max-w-32 truncate">{user.data.name}</span>
      </Link>
      <Link to="/account" title="Your demo money balance" className="font-semibold hover:text-accent">
        {formatPrice(user.data.balance_cents)}
      </Link>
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
