import { useSyncExternalStore } from 'react'

/** The cart holds only ids and quantities. Prices and names always come fresh from the API. */
export type CartLine = { offer_id: number; quantity: number }

export const MAX_QUANTITY = 5
export const MAX_LINES = 10
const KEY = 'cart'

// Anything can be in localStorage (old versions, manual edits), so keep only valid lines.
function parse(text: string | null): CartLine[] {
  try {
    const lines: unknown = JSON.parse(text ?? '[]')
    if (!Array.isArray(lines)) return []
    return (lines as CartLine[])
      .filter(
        (line) =>
          Number.isSafeInteger(line?.offer_id) &&
          line.offer_id > 0 &&
          Number.isInteger(line.quantity) &&
          line.quantity >= 1 &&
          line.quantity <= MAX_QUANTITY,
      )
      .slice(0, MAX_LINES)
  } catch {
    return []
  }
}

const read = () => parse(localStorage.getItem(KEY))

function write(lines: CartLine[]) {
  localStorage.setItem(KEY, JSON.stringify(lines))
  window.dispatchEvent(new Event('cart')) // "storage" only fires in other tabs
}

function subscribe(onChange: () => void) {
  window.addEventListener('cart', onChange)
  window.addEventListener('storage', onChange)
  return () => {
    window.removeEventListener('cart', onChange)
    window.removeEventListener('storage', onChange)
  }
}

/** Re-renders the component whenever the cart changes, also from another tab. */
export function useCart() {
  return parse(useSyncExternalStore(subscribe, () => localStorage.getItem(KEY)))
}

/** Sets the quantity of one offer; 0 removes it. */
export function setQuantity(offerId: number, quantity: number) {
  const lines = read()
  const index = lines.findIndex((line) => line.offer_id === offerId)
  const line = { offer_id: offerId, quantity: Math.min(quantity, MAX_QUANTITY) }
  if (quantity < 1) write(lines.filter((other) => other.offer_id !== offerId))
  else if (index >= 0) write(lines.with(index, line))
  else if (lines.length < MAX_LINES) write([...lines, line])
}

/** Takes paid items out of the cart and leaves anything added since. */
export function removeBought(bought: CartLine[]) {
  const left = read().map((line) => ({
    ...line,
    quantity: line.quantity - (bought.find((item) => item.offer_id === line.offer_id)?.quantity ?? 0),
  }))
  write(left.filter((line) => line.quantity > 0))
}
