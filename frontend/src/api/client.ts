type ErrorBody = {
  message?: string
  errors?: Record<string, string[]> // validation errors by field (422)
  offer_id?: number // the offer that ran out (409)
  available?: number
}

export class ApiError extends Error {
  readonly status: number
  readonly body: ErrorBody

  constructor(status: number, body: ErrorBody = {}) {
    super(`API request failed with status ${status}`)
    this.status = status
    this.body = body
  }
}

async function request<T>(path: string, init: RequestInit): Promise<T> {
  const response = await fetch(`/api${path}`, init) // same origin, so cookies are sent
  if (!response.ok) throw new ApiError(response.status, await response.json().catch(() => ({})))
  if (response.status === 204) return undefined as T
  return response.json() as Promise<T>
}

export function apiGet<T>(path: string, signal?: AbortSignal): Promise<T> {
  return request<T>(path, { headers: { Accept: 'application/json' }, signal })
}

// CSRF protection: Laravel puts a token in a cookie, and we prove we are our own page by sending it
// back in a header. Another website cannot read the cookie, so it cannot do this.
const csrfToken = () => document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1]

export async function apiPost<T>(path: string, data?: unknown, isRetry = false): Promise<T> {
  if (isRetry || !csrfToken()) await request('/sanctum/csrf-cookie', {})
  try {
    return await request<T>(path, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': decodeURIComponent(csrfToken() ?? ''),
      },
      body: JSON.stringify(data),
    })
  } catch (error) {
    // 419 means the token expired: get a new one and try once more.
    if (!isRetry && error instanceof ApiError && error.status === 419) return apiPost<T>(path, data, true)
    throw error
  }
}

/** A sentence to show the user when a request fails. */
export function errorText(error: unknown) {
  if (error instanceof ApiError && error.status < 500 && error.body.message) return error.body.message
  return 'Something went wrong. Please try again.'
}
