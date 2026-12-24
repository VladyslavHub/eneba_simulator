import { useMutation } from '@tanstack/react-query'
import type { SubmitEvent } from 'react'
import { Link, useLocation } from 'react-router'
import { ApiError, apiPost, errorText } from '../api/client'
import Field from '../components/Field.tsx'
import { useTitle } from '../title'

/** Opened from the reset email. The token and email are after the # in the address. */
export default function ResetPasswordPage() {
  useTitle('New password')
  const link = new URLSearchParams(useLocation().hash.slice(1))
  const submit = useMutation({
    mutationFn: (body: object) => apiPost('/reset-password', body),
    // A full page load forgets who was signed in: the old session has ended.
    onSuccess: () => window.location.assign('/login?reset=1'),
  })

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    submit.mutate({ ...Object.fromEntries(new FormData(event.currentTarget)), ...Object.fromEntries(link) })
  }

  const errors = submit.error instanceof ApiError ? submit.error.body.errors : undefined

  return (
    <div className="mx-auto max-w-sm rounded-lg bg-panel p-6">
      <h1 className="mb-4 text-2xl font-bold">New password</h1>
      {!link.get('token') && (
        <p role="alert" className="mb-4 text-sm font-bold text-accent">
          This link is incomplete. Open it from the email again, or ask for a new one.
        </p>
      )}
      <form onSubmit={onSubmit} className="space-y-4">
        <Field name="password" label="New password" type="password" autoComplete="new-password" error={errors?.password?.join(' ')} />
        <Field name="password_confirmation" label="Repeat password" type="password" autoComplete="new-password" />
        {submit.isError && !errors?.password && (
          <p role="alert" className="text-sm font-bold text-accent">
            {errorText(submit.error)}
          </p>
        )}
        <button type="submit" disabled={submit.isPending || !link.get('token')} className="btn w-full">
          {submit.isPending ? 'Please wait…' : 'Change password'}
        </button>
      </form>
      <p className="mt-4 text-sm">
        <Link to="/forgot-password" className="text-accent underline">
          Ask for a new link
        </Link>
      </p>
    </div>
  )
}
