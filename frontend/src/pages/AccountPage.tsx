import { useMutation, useQueryClient } from '@tanstack/react-query'
import type { SubmitEvent } from 'react'
import { Link, useSearchParams } from 'react-router'
import { ApiError, apiPost, errorText } from '../api/client'
import type { User } from '../api/shop'
import { safePath, useUser } from '../auth'
import Field from '../components/Field.tsx'
import ResendVerification from '../components/ResendVerification.tsx'
import { formatPrice } from '../format'
import { useTitle } from '../title'

const fieldErrors = (error: unknown) => (error instanceof ApiError ? error.body.errors : undefined)

export default function AccountPage() {
  useTitle('Your account')
  const user = useUser().data
  if (!user) return null // RequireAuth shows this page only to signed-in users

  return (
    <div className="mx-auto max-w-sm space-y-4">
      <h1 className="text-2xl font-bold">Your account</h1>
      <nav aria-label="Your pages" className="flex gap-3">
        <Link to="/orders" className="btn">
          Orders
        </Link>
        <Link to="/wishlist" className="btn">
          Wishlist
        </Link>
      </nav>
      <Balance user={user} />
      <Details user={user} />
      <ChangePassword email={user.email} />
    </div>
  )
}

/** Demo money: top up here, spend it on an order. */
function Balance({ user }: { user: User }) {
  const queryClient = useQueryClient()
  const [params] = useSearchParams()
  const topUp = useMutation({
    mutationFn: (body: object) => apiPost<{ data: User }>('/user/top-up', body),
    onSuccess: (response) => queryClient.setQueryData(['user'], response.data),
  })

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    topUp.mutate(Object.fromEntries(new FormData(form)), { onSuccess: () => form.reset() })
  }

  const errors = fieldErrors(topUp.error)

  return (
    <section className="space-y-4 rounded-lg bg-panel p-6">
      <h2 className="text-xl font-bold">Balance: {formatPrice(user.balance_cents)}</h2>
      <p className="text-sm text-muted">This is demo money. Topping up is free and no card is needed.</p>
      <form onSubmit={onSubmit} className="space-y-4">
        <Field name="amount" label="Amount in EUR" type="number" min="0.01" max="500" step="0.01" autoComplete="off" error={errors?.amount?.join(' ')} />
        {topUp.isError && !errors && (
          <p role="alert" className="text-sm font-bold text-accent">
            {errorText(topUp.error)}
          </p>
        )}
        {topUp.isSuccess && (
          <p role="status" className="text-sm font-bold">
            Money added.
          </p>
        )}
        <button type="submit" disabled={topUp.isPending} className="btn w-full">
          {topUp.isPending ? 'Please wait…' : 'Top up'}
        </button>
      </form>
      {/* Set by the order page, so the buyer can come back to pay. */}
      {params.has('next') && (
        <Link to={safePath(params.get('next'))} className="block text-accent underline">
          Back to your order
        </Link>
      )}
    </section>
  )
}

function Details({ user }: { user: User }) {
  const queryClient = useQueryClient()
  const save = useMutation({
    mutationFn: (body: object) => apiPost<{ data: User }>('/user', body),
    onSuccess: (response) => queryClient.setQueryData(['user'], response.data),
  })

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    save.mutate({ name: new FormData(event.currentTarget).get('name') })
  }

  const errors = fieldErrors(save.error)

  return (
    <section className="space-y-4 rounded-lg bg-panel p-6">
      <form onSubmit={onSubmit} className="space-y-4">
        <Field name="name" label="Name" type="text" autoComplete="name" defaultValue={user.name} error={errors?.name?.join(' ')} />
        <Field name="email" label="Email (cannot be changed)" type="email" autoComplete="email" defaultValue={user.email} readOnly />
        {save.isError && !errors && (
          <p role="alert" className="text-sm font-bold text-accent">
            {errorText(save.error)}
          </p>
        )}
        {save.isSuccess && (
          <p role="status" className="text-sm font-bold">
            Name saved.
          </p>
        )}
        <button type="submit" disabled={save.isPending} className="btn w-full">
          {save.isPending ? 'Please wait…' : 'Save name'}
        </button>
      </form>
      {user.email_verified ? (
        <p className="text-sm">Your email is verified.</p>
      ) : (
        <ResendVerification message="Your email is not verified yet. Send yourself a link and confirm it." />
      )}
    </section>
  )
}

function ChangePassword({ email }: { email: string }) {
  // For someone who forgot the current password: only the owner of the mailbox can use the link.
  const sendLink = useMutation({ mutationFn: () => apiPost('/forgot-password', { email }) })
  const change = useMutation({ mutationFn: (body: object) => apiPost('/user/password', body) })

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = event.currentTarget
    change.mutate(Object.fromEntries(new FormData(form)), { onSuccess: () => form.reset() })
  }

  const errors = fieldErrors(change.error)

  return (
    <section className="rounded-lg bg-panel p-6">
      <h2 className="mb-4 text-xl font-bold">Change password</h2>
      <form onSubmit={onSubmit} className="space-y-4">
        <Field
          name="current_password"
          label="Current password"
          type="password"
          autoComplete="current-password"
          error={errors?.current_password?.join(' ')}
        />
        <Field name="password" label="New password" type="password" autoComplete="new-password" error={errors?.password?.join(' ')} />
        <Field name="password_confirmation" label="Repeat new password" type="password" autoComplete="new-password" />
        {change.isError && !errors && (
          <p role="alert" className="text-sm font-bold text-accent">
            {errorText(change.error)}
          </p>
        )}
        {change.isSuccess && (
          <p role="status" className="text-sm font-bold">
            Password changed. Your other devices are signed out.
          </p>
        )}
        <button type="submit" disabled={change.isPending} className="btn w-full">
          {change.isPending ? 'Please wait…' : 'Change password'}
        </button>
      </form>
      <p className="mt-4 mb-2 text-sm">Forgot your current password? We can email you a link to set a new one.</p>
      <button type="button" onClick={() => sendLink.mutate()} disabled={sendLink.isPending || sendLink.isSuccess} className="btn-outline w-full">
        {sendLink.isPending ? 'Please wait…' : 'Email me a reset link'}
      </button>
      {sendLink.isSuccess && (
        <p role="status" className="mt-2 text-sm font-bold">
          Link sent. Check your inbox and spam folder.
        </p>
      )}
      {sendLink.isError && (
        <p role="alert" className="mt-2 text-sm font-bold text-accent">
          {errorText(sendLink.error)}
        </p>
      )}
    </section>
  )
}
