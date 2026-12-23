import type { Product } from './api/products'

/** Enough to draw a link. Prices are left out, because a saved one could be out of date. */
export type RecentProduct = Pick<Product, 'slug' | 'name' | 'cover_image'>

const KEY = 'recent'

// Anything can be in localStorage, so keep only valid entries.
export function readRecent(): RecentProduct[] {
  try {
    const list: unknown = JSON.parse(localStorage.getItem(KEY) ?? '[]')
    if (!Array.isArray(list)) return []
    return (list as RecentProduct[]).filter(
      (item) =>
        typeof item?.slug === 'string' && typeof item.name === 'string' && typeof item.cover_image === 'string',
    )
  } catch {
    return []
  }
}

/** Puts the product first and keeps five: the current page's one plus four to show. */
export function addRecent({ slug, name, cover_image }: RecentProduct) {
  const others = readRecent().filter((item) => item.slug !== slug)
  localStorage.setItem(KEY, JSON.stringify([{ slug, name, cover_image }, ...others].slice(0, 5)))
}
