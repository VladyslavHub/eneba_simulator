import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router'
import { ApiError, apiPost, errorText } from '../api/client'
import { useUser } from '../auth'
import ResendVerification from '../components/ResendVerification.tsx'
import { useTitle } from '../title'

/**
 * Opened from the verification email. Nothing happens until the button is pressed, because mail
 * scanners open links too. The link's parts are after the # in the address.
 */
export default function VerifyEmailPage() {
  useTitle('Confirm your email')
  const { hash } = useLocation()
  // The key starts the page afresh for another link, so it never shows the previous link's result.
  return <Confirm key={hash} hash={hash} />
}

function Confirm({ hash }: { hash: string }) {
  const link = new URLSearchParams(hash.slice(1))
  const user = useUser()
  const queryClient = useQueryClient()
  const confirm = useMutation({
    mutationFn: () => apiPost('/email/verify', Object.fromEntries(link)),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['user'] }),
  })

  // 422 means the server refused the link. Other errors are worth another press.
  const invalid = !link.get('signature') || (confirm.error instanceof ApiError && confirm.error.status === 422)

  return (
    <div className="mx-auto max-w-sm space-y-4 rounded-lg bg-panel p-6">
      <h1 className="text-2xl font-bold">{confirm.isSuccess ? 'Email verified' : invalid ? 'Link not valid' : 'Confirm your email'}</h1>
      {confirm.isSuccess ? (
        <p role="status">That account can now like and dislike products.</p>
      ) : invalid ? (
        <>
          <p role="alert">This verification link is invalid or has expired. Ask for a new one.</p>
          {user.data && !user.data.email_verified && <ResendVerification message="We can send you a new one." />}
          {user.data?.email_verified && <p>Your email is already verified.</p>}
          {user.data === null && (
            <p>
              <Link to="/login?next=%2Faccount" className="text-accent underline">
                Sign in
              </Link>{' '}
              to get a new one.
            </p>
          )}
        </>
      ) : (
        <>
          <button type="button" onClick={() => confirm.mutate()} disabled={confirm.isPending} className="btn w-full">
            {confirm.isPending ? 'Please wait…' : 'Confirm my email'}
          </button>
          {confirm.isError && (
            <p role="alert" className="text-sm font-bold text-accent">
              {errorText(confirm.error)}
            </p>
          )}
        </>
      )}
      <Link to="/store" className="block text-accent underline">
        Go to the store
      </Link>
    </div>
  )
}
