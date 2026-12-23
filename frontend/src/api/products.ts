/** Shapes of the product API responses. All prices are in cents. */
export type Product = {
  name: string
  slug: string
  category: string
  platform: string
  region: string
  genre: string | null
  cover_image: string
  price_cents: number | null
  old_price_cents: number | null
  in_stock: boolean
}

export type ProductList = {
  data: Product[]
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}

export type Filters = {
  data: { categories: string[]; platforms: string[]; regions: string[]; genres: string[]; sellers: string[]; developers: string[] }
}

export type Suggestions = {
  data: Pick<Product, 'name' | 'slug' | 'cover_image' | 'price_cents'>[]
}

export type Offer = {
  id: number
  price_cents: number
  old_price_cents: number | null
  stock: number
  seller: { name: string; rating: number | string }
}

export type ProductDetails = {
  data: Pick<Product, 'name' | 'slug' | 'category' | 'platform' | 'region' | 'genre' | 'cover_image'> & {
    developer: string | null
    description: string
    offers: Offer[]
    likes: number
    dislikes: number
  }
}
