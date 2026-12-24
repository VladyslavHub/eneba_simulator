import { useEffect } from 'react'

/** Names the page in the browser tab. Leave the title out while the name is still loading. */
export function useTitle(title?: string) {
  useEffect(() => {
    if (!title) return
    document.title = `${title} | Keynest`
    return () => {
      document.title = 'Keynest'
    }
  }, [title])
}
