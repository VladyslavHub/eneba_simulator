type Props = { name: string; label: string; type: string; autoComplete: string; error?: string }

/** A labelled input of the account forms, with its error message underneath. */
export default function Field({ name, label, type, autoComplete, error }: Props) {
  return (
    <div>
      <label htmlFor={name} className="block text-sm font-bold">
        {label}
      </label>
      <input
        id={name}
        name={name}
        type={type}
        autoComplete={autoComplete}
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
}
