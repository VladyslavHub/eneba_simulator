import { Link } from 'react-router'

export default function NotFoundPage() {
  return (
    <div className="py-16 text-center">
      <h1 className="mb-3 text-2xl font-bold">Page not found</h1>
      <Link to="/store" className="btn">
        Go to the store
      </Link>
    </div>
  )
}
