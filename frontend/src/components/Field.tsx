import { useState } from 'react'

type Props = { name: string; label: string; type: string; autoComplete: string; error?: string; defaultValue?: string; readOnly?: boolean; min?: string; max?: string; step?: string }

/** A labelled input of the account forms, with its error message underneath. Passwords can be shown. */
export default function Field({ name, label, error, type, ...input }: Props) {
  const [shown, setShown] = useState(false)
  const isPassword = type === 'password'

  return (
    <div>
      <label htmlFor={name} className="block text-sm font-bold">
        {label}
      </label>
      <div className="mt-1 flex gap-2">
        <input
          id={name}
          name={name}
          type={isPassword && shown ? 'text' : type}
          // A shown password is a text field, which phones would otherwise "correct".
          autoCapitalize={isPassword ? 'off' : undefined}
          spellCheck={isPassword ? false : undefined}
          {...input}
          required
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${name}-error` : undefined}
          className="w-full min-w-0 border border-muted p-2 read-only:text-muted"
        />
        {isPassword && (
          <button
            type="button"
            onClick={() => setShown(!shown)}
            aria-label={`${shown ? 'Hide' : 'Show'} ${label.toLowerCase()}`}
            className="btn-outline px-3"
          >
            {shown ? 'Hide' : 'Show'}
          </button>
        )}
      </div>
      {error && (
        <p id={`${name}-error`} role="alert" className="mt-1 text-sm text-accent">
          {error}
        </p>
      )}
    </div>
  )
}
