import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { type KeyboardEvent, useEffect, useState } from 'react'
import { useNavigate } from 'react-router'
import { apiGet } from '../api/client'
import type { Suggestions } from '../api/products'
import { formatPrice } from '../format'

export default function SearchBox({ urlText }: { urlText: string }) {
  const navigate = useNavigate()
  const [text, setText] = useState(urlText)
  const [seenUrlText, setSeenUrlText] = useState(urlText)
  const [term, setTerm] = useState('') // the text after the user pauses typing
  const [open, setOpen] = useState(false)
  const [active, setActive] = useState(-1) // suggestion chosen with the arrow keys, -1 is none

  // Follow the URL (for example on "back") without remounting, which would lose keyboard focus.
  if (urlText !== seenUrlText) {
    setSeenUrlText(urlText)
    setText(urlText)
  }

  // Debounce: every key press restarts the timer, so we do not call the API on each letter.
  useEffect(() => {
    const timer = setTimeout(() => setTerm(text.trim()), 250)
    return () => clearTimeout(timer)
  }, [text])

  const suggestions = useQuery({
    queryKey: ['suggestions', term],
    queryFn: ({ signal }) => apiGet<Suggestions>(`/suggestions?q=${encodeURIComponent(term)}`, signal),
    enabled: term.length >= 2,
    placeholderData: keepPreviousData,
  })

  const items = text.trim().length >= 2 ? (suggestions.data?.data.slice(0, 5) ?? []) : []
  const expanded = open && items.length > 0

  function go(path: string) {
    setOpen(false)
    navigate(path)
  }

  function onKeyDown(event: KeyboardEvent) {
    if (event.key === 'Enter') {
      const query = text.trim()
      if (expanded && items[active]) go(`/product/${items[active].slug}`)
      else go(query ? `/store?search=${encodeURIComponent(query)}` : '/store')
    } else if (event.key === 'Escape') {
      setOpen(false)
      setActive(-1)
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault() // keep the text cursor where it is
      setOpen(true)
      const step = event.key === 'ArrowDown' ? 1 : -1
      // Cycles through -1 (the typed text) and every suggestion.
      const slots = items.length + 1
      setActive((current) => ((current + 1 + step + slots) % slots) - 1)
    }
  }

  return (
    <div className="relative w-full sm:w-auto sm:flex-1">
      <input
        type="search"
        role="combobox"
        aria-label="Search products"
        aria-expanded={expanded}
        aria-controls="search-suggestions"
        aria-autocomplete="list"
        aria-activedescendant={expanded && active >= 0 ? `suggestion-${active}` : undefined}
        placeholder="Search for games and more"
        maxLength={100}
        value={text}
        onChange={(event) => {
          setText(event.target.value)
          setOpen(true)
          setActive(-1)
        }}
        onBlur={() => setOpen(false)}
        onKeyDown={onKeyDown}
        className="w-full rounded-md border border-muted px-4 py-3"
      />
      <ul
        id="search-suggestions"
        role="listbox"
        hidden={!expanded}
        className="absolute inset-x-0 z-10 border border-muted bg-bar shadow-xl"
      >
        {items.map((item, index) => (
          <li
            key={item.slug}
            id={`suggestion-${index}`}
            role="option"
            aria-selected={index === active}
            // Stops the input losing focus, which would close the list before the click lands.
            onMouseDown={(event) => event.preventDefault()}
            onClick={() => go(`/product/${item.slug}`)}
            onMouseEnter={() => setActive(index)}
            className={`flex cursor-pointer items-center gap-3 p-2 ${index === active ? 'bg-panel' : ''}`}
          >
            <img src={item.cover_image} alt="" className="h-12 w-9 object-cover" />
            <span className="flex-1">{item.name}</span>
            <span className="font-bold">
              {item.price_cents === null ? 'Sold out' : formatPrice(item.price_cents)}
            </span>
          </li>
        ))}
      </ul>
    </div>
  )
}
