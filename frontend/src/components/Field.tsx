type Props = { name: string; label: string; type: string; autoComplete: string; error?: string; defaultValue?: string; readOnly?: boolean; min?: string; max?: string; step?: string }

/** A labelled input of the account forms, with its error message underneath. */
export default function Field({ name, label, error, ...input }: Props) {
  return (
    <div>
      <label htmlFor={name} className="block text-sm font-bold">
        {label}
      </label>
      <input
        id={name}
        name={name}
        {...input}
        required
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? `${name}-error` : undefined}
        className="mt-1 w-full border border-muted p-2 read-only:text-muted"
      />
      {error && (
        <p id={`${name}-error`} role="alert" className="mt-1 text-sm text-accent">
          {error}
        </p>
      )}
    </div>
  )
}
