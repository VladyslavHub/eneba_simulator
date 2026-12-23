import { useQuery } from '@tanstack/react-query'
import type { SubmitEvent } from 'react'
import { apiGet } from '../api/client'
import type { Filters } from '../api/products'

type Props = {
  params: URLSearchParams
  onChange: (changes: Record<string, string>) => void
}

export default function StoreFilters({ params, onChange }: Props) {
  const filters = useQuery({
    queryKey: ['filters'],
    queryFn: ({ signal }) => apiGet<Filters>('/filters', signal),
  })

  const selects = [
    { name: 'category', label: 'Type', options: filters.data?.data.categories ?? [] },
    { name: 'platform', label: 'Platform', options: filters.data?.data.platforms ?? [] },
    { name: 'region', label: 'Region', options: filters.data?.data.regions ?? [] },
    { name: 'genre', label: 'Genre', options: filters.data?.data.genres ?? [] },
    { name: 'developer', label: 'Developer', options: filters.data?.data.developers ?? [] },
    { name: 'seller', label: 'Seller', options: filters.data?.data.sellers ?? [] },
  ]

  // The URL (like the API) holds cents; the inputs show euros.
  const toEuros = (name: string) => {
    const cents = Number(params.get(name) ?? NaN)
    return Number.isFinite(cents) ? String(cents / 100) : ''
  }

  function applyPrice(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    const toCents = (name: string) => {
      const euros = String(form.get(name))
      return euros === '' ? '' : String(Math.round(Number(euros) * 100))
    }
    onChange({ min_price: toCents('min_price'), max_price: toCents('max_price') })
  }

  return (
    <div className="space-y-4 rounded-lg bg-panel p-4">
      {selects.map(({ name, label, options }) => {
        const value = params.get(name) ?? ''
        // Keep the chosen value visible even before the option list has loaded.
        const shown = value && !options.includes(value) ? [value, ...options] : options
        return (
          <label key={name} className="block text-sm font-bold">
            {label}
            <select
              value={value}
              onChange={(event) => onChange({ [name]: event.target.value })}
              className="mt-1 block w-full p-2 font-normal"
            >
              <option value="">All</option>
              {shown.map((option) => (
                <option key={option}>{option}</option>
              ))}
            </select>
          </label>
        )
      })}

      <form onSubmit={applyPrice}>
        <fieldset>
          <legend className="text-sm font-bold">Price range (EUR)</legend>
          <div className="mt-1 flex items-center gap-2">
            {['min_price', 'max_price'].map((name) => (
              <input
                // A new key refills the input when the URL changes, for example on "back".
                key={`${name}-${params.get(name)}`}
                name={name}
                type="number"
                min="0"
                // The API takes at most 2147483647 cents.
                max="21474836.47"
                step="0.01"
                defaultValue={toEuros(name)}
                aria-label={name === 'min_price' ? 'Minimum price' : 'Maximum price'}
                placeholder={name === 'min_price' ? 'Min' : 'Max'}
                className="w-full min-w-0 p-2"
              />
            ))}
          </div>
        </fieldset>
        <button type="submit" className="btn mt-2 w-full">
          Apply price
        </button>
      </form>
    </div>
  )
}
