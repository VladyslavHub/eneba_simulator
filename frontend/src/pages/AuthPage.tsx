import { useMutation, useQueryClient } from '@tanstack/react-query'
import type { SubmitEvent } from 'react'
import { Link, Navigate, useSearchParams } from 'react-router'
import { ApiError, apiPost, errorText } from '../api/client'
import type { User } from '../api/shop'
import { safePath, setUser, useUser } from '../auth'

const FIELDS = {
  name: { label: 'Name', type: 'text', autoComplete: 'name' },
  email: { label: 'Email', type: 'email', autoComplete: 'email' },
  password: { label: 'Password', type: 'password', autoComplete: 'current-password' },
  password_confirmation: { label: 'Repeat password', type: 'password', autoComplete: 'new-password' },
}

/** Sign in and sign up: the same form with different fields. */
export default function AuthPage({ mode }: { mode: 'login' | 'register' }) {
  const isRegister = mode === 'register'
  const [params] = useSearchParams()
  const next = safePath(params.get('next'))
  const queryClient = useQueryClient()
  const user = useUser()

  const submit = useMutation({
    mutationFn: (body: object) => apiPost<{ data: User }>(`/${mode}`, body),
    onSuccess: (response) => setUser(queryClient, response.data),
  })

  // Covers both "already signed in" and "just signed in".
  if (user.data) return <Navigate to={next} replace />

  function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    submit.mutate(Object.fromEntries(new FormData(event.currentTarget)))
  }

  const errors = submit.error instanceof ApiError ? submit.error.body.errors : undefined
  const names = isRegister
    ? (['name', 'email', 'password', 'password_confirmation'] as const)
    : (['email', 'password'] as const)

  return (
    <div className="mx-auto max-w-sm bg-panel p-6">
      <h1 className="mb-4 text-2xl font-bold">{isRegister ? 'Sign up' : 'Sign in'}</h1>
      <form onSubmit={onSubmit} className="space-y-4">
        {names.map((name) => {
          const { label, type, autoComplete } = FIELDS[name]
          const error = errors?.[name]?.join(' ')
          return (
            <div key={name}>
              <label htmlFor={name} className="block text-sm font-bold">
                {label}
              </label>
              <input
                id={name}
                name={name}
                type={type}
                autoComplete={isRegister && name === 'password' ? 'new-password' : autoComplete}
                required
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${name}-error` : undefined}
                className="mt-1 w-full border border-muted p-2"
              />
              {error && (
                <p id={`${name}-error`} role="alert" className="mt-1 text-sm text-accent">
                  {error}
                </p>
              )}
            </div>
          )
        })}
        {submit.isError && !errors && (
          <p role="alert" className="text-sm font-bold text-accent">
            {errorText(submit.error)}
          </p>
        )}
        <button type="submit" disabled={submit.isPending} className="w-full cursor-pointer bg-accent py-2 font-bold text-card disabled:opacity-50">
          {submit.isPending ? 'Please wait…' : isRegister ? 'Create account' : 'Sign in'}
        </button>
      </form>
      <p className="mt-4 text-sm">
        {isRegister ? 'Already have an account?' : 'New here?'}{' '}
        <Link to={`/${isRegister ? 'login' : 'register'}?next=${encodeURIComponent(next)}`} className="text-accent underline">
          {isRegister ? 'Sign in' : 'Sign up'}
        </Link>
      </p>
    </div>
  )
}
