import { formatPrice } from '../format'

type Props = { cents: number; oldCents: number | null }

/** A price, with the crossed-out old price and discount when there is one. */
export default function Price({ cents, oldCents }: Props) {
  return (
    <div>
      {oldCents !== null && oldCents > cents && (
        <p className="text-xs">
          <s className="text-muted">{formatPrice(oldCents)}</s>{' '}
          <span className="font-bold text-discount">-{Math.round((1 - cents / oldCents) * 100)}%</span>
        </p>
      )}
      <p className="text-xl font-bold">{formatPrice(cents)}</p>
    </div>
  )
}
