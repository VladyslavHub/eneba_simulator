import { useEffect } from 'react'
import { Link, Outlet, useLocation, useSearchParams } from 'react-router'
import SearchBox from './SearchBox.tsx'

/** Header shared by every page; the current page is rendered at <Outlet />. */
export default function Layout() {
  const { pathname } = useLocation()
  const [params] = useSearchParams()
  const search = params.get('search') ?? ''

  // Without this a new page would open at the previous page's scroll position.
  // Braces matter: newer browsers return a Promise from scrollTo, which React would reject.
  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <div className="min-h-screen">
      <header className="bg-bar">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-4">
          <Link to="/" className="text-2xl font-extrabold tracking-tight">
            Key<span className="text-accent">haven</span>
          </Link>
          <nav className="ml-auto sm:order-last">
            <Link to="/store" className="font-semibold hover:text-accent">
              Store
            </Link>
          </nav>
          {/* The key resets the box's text when the searched term in the URL changes. */}
          <SearchBox key={search} initialText={search} />
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">
        <Outlet />
      </main>
    </div>
  )
}
