export function Loading() {
  return (
    <div role="status" className="py-16 text-center">
      <p className="text-lg font-bold">Loading…</p>
      {/* Render's free plan stops the server when idle. */}
      <p className="text-sm text-muted">If the server was asleep, the first load can take about a minute.</p>
    </div>
  )
}

export function ErrorMessage({ onRetry }: { onRetry: () => void }) {
  return (
    <div role="alert" className="py-16 text-center">
      <p className="mb-3">Something went wrong while loading this page.</p>
      <button type="button" onClick={onRetry} className="bg-accent px-6 py-2 font-bold text-card">
        Try again
      </button>
    </div>
  )
}
