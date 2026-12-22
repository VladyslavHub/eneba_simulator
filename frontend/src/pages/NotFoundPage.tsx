import { Link } from 'react-router'

export default function NotFoundPage() {
  return (
    <div className="py-16 text-center">
      <h1 className="mb-3 text-2xl font-bold">Page not found</h1>
      <Link to="/store" className="inline-block bg-accent px-6 py-2 font-bold text-card">
        Go to the store
      </Link>
    </div>
  )
}
