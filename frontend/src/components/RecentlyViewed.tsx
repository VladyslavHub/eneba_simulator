import { useEffect } from 'react'
import { Link } from 'react-router'
import { addRecent, readRecent, type RecentProduct } from '../recent'

/** Remembers the product being viewed and links to the ones viewed before it. */
export default function RecentlyViewed({ current }: { current: RecentProduct }) {
  const { slug, name, cover_image } = current
  useEffect(() => addRecent({ slug, name, cover_image }), [slug, name, cover_image])

  const others = readRecent()
    .filter((item) => item.slug !== slug)
    .slice(0, 4)
  if (others.length === 0) return null

  return (
    <section>
      <h2 className="mb-4 text-2xl font-bold">Recently viewed</h2>
      <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
        {others.map((item) => (
          <li key={item.slug}>
            <Link to={`/product/${item.slug}`} className="flex h-full items-center gap-3 rounded-lg bg-card p-2 outline-region hover:outline-2">
              <img src={item.cover_image} alt="" className="h-20 w-15 object-cover" />
              <span className="text-sm font-bold">{item.name}</span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
