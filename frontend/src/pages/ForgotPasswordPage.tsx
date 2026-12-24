import { useMutation } from '@tanstack/react-query'
import type { SubmitEvent } from 'react'
import { Link } from 'react-router'
import { apiPost, errorText } from '../api/client'
import Field from '../components/Field.tsx'
import { useTitle } from '../title'

export default function ForgotPasswordPage() {
  useTitle('Forgot password')
  const submit = useMutation({
    mutationFn: (body: object) => apiPost<{ message: string }>('/forgot-password', body),
  })

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    submit.mutate(Object.fromEntries(new FormData(event.currentTarget)))
  }

  return (
    <div className="mx-auto max-w-sm rounded-lg bg-panel p-6">
      <h1 className="mb-4 text-2xl font-bold">Forgot password</h1>
      {submit.isSuccess ? (
        <p role="status">{submit.data.message}</p>
      ) : (
        <form onSubmit={onSubmit} className="space-y-4">
          <Field name="email" label="Email" type="email" autoComplete="email" />
          {submit.isError && (
            <p role="alert" className="text-sm font-bold text-accent">
              {errorText(submit.error)}
            </p>
          )}
          <button type="submit" disabled={submit.isPending} className="btn w-full">
            {submit.isPending ? 'Please wait…' : 'Send reset link'}
          </button>
        </form>
      )}
      <p className="mt-4 text-sm">
        <Link to="/login" className="text-accent underline">
          Back to sign in
        </Link>
      </p>
    </div>
  )
}
