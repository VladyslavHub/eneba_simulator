/** Shapes of the homepage API responses. */
import type { Product } from './products'

export type Layout = { data: { type: string; title: string }[] }
export type Banner = { data: { text: string } }
export type Genres = { data: string[] }
export type BlockProducts = { data: Product[] }
