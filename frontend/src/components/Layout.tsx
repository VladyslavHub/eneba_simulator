import { useEffect } from 'react'
import { Link, Outlet, useLocation, useSearchParams } from 'react-router'
import { useCart } from '../cart'
import AccountLinks from './AccountLinks.tsx'
import SearchBox from './SearchBox.tsx'

// Shortcuts into the store, like eneba's menu bar.
const MENU = [
  { label: 'Cheap Games', to: '/store?category=Game&sort=price_asc' },
  { label: 'Software', to: '/store?category=Software' },
  { label: 'eGift Cards', to: '/store?category=Gift+card' },
  { label: 'Subscriptions', to: '/store?category=Subscription' },
]

/** Header shared by every page; the current page is rendered at <Outlet />. */
export default function Layout() {
  const { pathname } = useLocation()
  const [params] = useSearchParams()
  const search = params.get('search') ?? ''
  const cartCount = useCart().reduce((sum, line) => sum + line.quantity, 0)

  // Without this a new page would open at the previous page's scroll position.
  // Braces matter: newer browsers return a Promise from scrollTo, which React would reject.
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <div className="flex min-h-screen flex-col">
      <header className="bg-bar">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-4">
          <Link to="/" className="text-2xl font-extrabold tracking-tight">
            Key<span className="text-accent">nest</span>
          </Link>
          <nav aria-label="Account" className="ml-auto flex flex-wrap items-center justify-end gap-x-4 gap-y-1 sm:order-last">
            <Link to="/wishlist" className="flex items-center gap-2 font-semibold hover:text-accent">
              <svg viewBox="0 0 24 24" aria-hidden="true" className="size-6 fill-none stroke-current stroke-2">
                <path
                  d="M12 20s-8-4.6-8-10.4A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.6C20 15.4 12 20 12 20Z"
                  strokeLinejoin="round"
                />
              </svg>
              Wishlist
            </Link>
            <Link to="/cart" className="flex items-center gap-2 font-semibold hover:text-accent">
              <svg viewBox="0 0 24 24" aria-hidden="true" className="size-6 fill-none stroke-current stroke-2">
                <path d="M2 3h3l3 12h11l2-8H6M10 20h.01M17 20h.01" strokeLinecap="round" strokeLinejoin="round" />
              </svg>
              Cart{cartCount > 0 && ` (${cartCount})`}
            </Link>
            <AccountLinks />
          </nav>
          <SearchBox urlText={search} />
        </div>
        <nav aria-label="Categories" className="bg-black/20">
          {/* One row that scrolls sideways on narrow screens. */}
          <ul className="mx-auto flex max-w-6xl items-center gap-x-6 overflow-x-auto px-4 py-2 font-semibold whitespace-nowrap">
            <li>
              <Link to="/store" className="flex items-center gap-2 py-1 hover:text-accent">
                <svg viewBox="0 0 24 24" aria-hidden="true" className="size-5 stroke-current stroke-2">
                  <path d="M3 6h18M3 12h18M3 18h18" />
                </svg>
                Categories
              </Link>
            </li>
            {MENU.map(({ label, to }) => (
              <li key={label}>
                <Link to={to} className="block py-1 hover:text-accent">
                  {label}
                </Link>
              </li>
            ))}
            {/* First on phones, where the end of the row is off screen. */}
            <li className="order-first sm:order-none">
              <Link to="/store?deals=1" className="btn-sale block px-5 py-1">
                Winter Sale
              </Link>
            </li>
          </ul>
        </nav>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
        <Outlet />
      </main>
      <footer className="bg-bar px-4 py-6 text-center text-sm text-muted">
        Keynest is a demo shop: the products are invented and the money is demo money.
      </footer>
    </div>
  )
}
