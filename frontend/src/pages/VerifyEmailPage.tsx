import { Link, useSearchParams } from 'react-router'
import { useUser } from '../auth'
import ResendVerification from '../components/ResendVerification.tsx'

/** Where the link in the verification email ends up, after the API has checked it. */
export default function VerifyEmailPage() {
  const [params] = useSearchParams()
  const ok = params.get('status') === 'ok'
  const user = useUser()

  return (
    <div className="mx-auto max-w-sm space-y-4 rounded-lg bg-panel p-6">
      <h1 className="text-2xl font-bold">{ok ? 'Email verified' : 'Link not valid'}</h1>
      <p>{ok ? 'You can now like and dislike products.' : 'This verification link is invalid or has expired.'}</p>
      {!ok && user.data && !user.data.email_verified && <ResendVerification message="We can send you a new one." />}
      {!ok && user.data === null && (
        <p>
          <Link to="/login" className="text-accent underline">
            Sign in
          </Link>{' '}
          to get a new one.
        </p>
      )}
      <Link to="/store" className="btn inline-block">
        Go to the store
      </Link>
    </div>
  )
}
