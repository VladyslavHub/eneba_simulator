import { useQuery } from '@tanstack/react-query'
import type { ComponentType } from 'react'
import { apiGet } from '../api/client'
import type { Layout } from '../api/homepage'
import Banner from '../components/homepage/Banner.tsx'
import GenreBlock from '../components/homepage/GenreBlock.tsx'
import ProductBlock from '../components/homepage/ProductBlock.tsx'
import { ErrorMessage, Loading } from '../components/Status.tsx'

// How to draw each block type. The server decides which blocks appear, their order and their titles.
const BLOCKS: Record<string, ComponentType<{ title: string }>> = {
  banner: Banner,
  genres: GenreBlock,
  best_sellers: ({ title }) => <ProductBlock title={title} path="/homepage/best-sellers" />,
  deals: ({ title }) => <ProductBlock title={title} path="/homepage/deals" priceLabel="Deal price" />,
}

export default function HomePage() {
  const layout = useQuery({
    queryKey: ['homepage'],
    queryFn: ({ signal }) => apiGet<Layout>('/homepage', signal),
  })

  if (layout.isPending) return <Loading />
  if (layout.isError) return <ErrorMessage onRetry={() => layout.refetch()} />

  return (
    <div className="space-y-10">
      {layout.data.data.map(({ type, title }) => {
        const Block = BLOCKS[type]
        // A type this version of the site does not know is skipped.
        return Block ? <Block key={type} title={title} /> : null
      })}
    </div>
  )
}
