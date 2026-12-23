import { useEffect } from 'react'
import { Link, Outlet, useLocation, useSearchParams } from 'react-router'
import { useCart } from '../cart'
import AccountLinks from './AccountLinks.tsx'
import SearchBox from './SearchBox.tsx'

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
          <nav className="ml-auto flex flex-wrap items-center justify-end gap-x-4 gap-y-1 sm:order-last">
            <Link to="/store" className="font-semibold hover:text-accent">
              Store
            </Link>
            <Link to="/cart" className="font-semibold hover:text-accent">
              Cart{cartCount > 0 && ` (${cartCount})`}
            </Link>
            <AccountLinks />
          </nav>
          <SearchBox urlText={search} />
        </div>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
        <Outlet />
      </main>
      <footer className="bg-bar px-4 py-6 text-center text-sm text-muted">
        Keynest is a demo shop: the products are invented and payment is simulated.
      </footer>
    </div>
  )
}
