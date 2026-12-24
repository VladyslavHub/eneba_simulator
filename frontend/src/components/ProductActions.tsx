import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { ApiError, apiGet, apiPost, errorText } from '../api/client'
import { useUser } from '../auth'
import ResendVerification from './ResendVerification.tsx'

type Vote = 'like' | 'dislike'
type Mine = { wishlisted: boolean; vote: Vote | null }

const HEART = 'M12 20s-8-4.6-8-10.4A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.6C20 15.4 12 20 12 20Z'

const buttonClass = (pressed: boolean) =>
  `flex cursor-pointer items-center gap-2 rounded-md border-2 px-4 py-1 font-bold aria-disabled:cursor-default aria-disabled:opacity-60 ${
    pressed ? 'border-accent text-accent' : 'border-transparent bg-panel hover:border-muted'
  }`

/** The wishlist heart and the likes and dislikes of one product. */
export default function ProductActions({ slug, likes, dislikes }: { slug: string; likes: number; dislikes: number }) {
  const user = useUser()
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const path = `/products/${encodeURIComponent(slug)}`
  // The user's id is part of the key, so one account is never shown another's choices.
  const mine = useQuery({
    queryKey: ['mine', user.data?.id, slug],
    queryFn: ({ signal }) => apiGet<{ data: Mine }>(`${path}/me`, signal),
    enabled: !!user.data,
  })
  const save = useMutation({
    mutationFn: ({ action, body }: { action: 'wishlist' | 'vote'; body: object }) => apiPost(`${path}/${action}`, body),
    // Returning the promise keeps the buttons busy until the new state has arrived.
    onSettled: () =>
      Promise.all(
        [['mine'], ['wishlist'], ['product', slug]].map((queryKey) => queryClient.invalidateQueries({ queryKey })),
      ),
  })

  const unverified = !!user.data && !user.data.email_verified
  const choice = user.data ? mine.data?.data : undefined
  // Signed in but the current choices are not known yet, or a change is being saved.
  const busy = user.data === undefined || (!!user.data && !choice) || save.isPending

  function change(action: 'wishlist' | 'vote', body: object) {
    // Not the "disabled" attribute, which would take keyboard focus away from the button.
    if (busy || (action === 'vote' && unverified)) return
    if (user.data) save.mutate({ action, body })
    else navigate(`/login?next=${encodeURIComponent(`/product/${slug}`)}`)
  }

  const total = likes + dislikes
  const percent = total === 0 ? 0 : Math.floor((likes / total) * 100)

  return (
    <div className="space-y-2">
      <div className="flex flex-wrap gap-2">
        <button
          type="button"
          aria-disabled={busy}
          aria-pressed={choice?.wishlisted ?? false}
          onClick={() => change('wishlist', { wishlisted: !choice?.wishlisted })}
          className={buttonClass(!!choice?.wishlisted)}
        >
          <svg
            viewBox="0 0 24 24"
            aria-hidden="true"
            className={`size-5 stroke-current stroke-2 ${choice?.wishlisted ? 'fill-current' : 'fill-none'}`}
          >
            <path d={HEART} />
          </svg>
          Wishlist
        </button>
        {(['like', 'dislike'] as const).map((vote) => (
          <button
            key={vote}
            type="button"
            aria-disabled={busy || unverified}
            aria-pressed={choice?.vote === vote}
            // Clicking your own vote again takes it back.
            onClick={() => change('vote', { vote: choice?.vote === vote ? null : vote })}
            className={buttonClass(choice?.vote === vote)}
          >
            {vote === 'like' ? `Like ${likes}` : `Dislike ${dislikes}`}
          </button>
        ))}
      </div>
      {unverified && <ResendVerification message="Verify your email address to like or dislike." />}
      {total === 0 ? (
        <p className="text-sm text-muted">No votes yet</p>
      ) : (
        <div className="max-w-64">
          <p className="text-sm">{percent}% liked</p>
          {/* The sentence above says the same, so the bar is hidden from screen readers. */}
          <div aria-hidden="true" className="h-2 overflow-hidden rounded-full bg-panel">
            <div className="h-full bg-region" style={{ width: `${percent}%` }} />
          </div>
        </div>
      )}
      {(user.isError || mine.isError) && (
        <button type="button" onClick={() => (user.isError ? user.refetch() : mine.refetch())} className="cursor-pointer text-sm text-accent underline">
          Could not load your choices. Try again
        </button>
      )}
      {save.isError && (
        <p role="alert" className="text-sm font-bold text-accent">
          {save.error instanceof ApiError && save.error.status === 401 ? 'Please sign in again.' : errorText(save.error)}
        </p>
      )}
    </div>
  )
}
