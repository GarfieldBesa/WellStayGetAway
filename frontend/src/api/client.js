const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/+$/, '')

export const ADMIN_PORTAL_URL =
  import.meta.env.VITE_ADMIN_URL || (import.meta.env.DEV ? 'http://127.0.0.1:8000/admin' : '/admin')

async function request(path, options = {}) {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...(options.headers || {}),
    },
    ...options,
  })

  const payload = await response.json().catch(() => ({}))

  if (!response.ok) {
    const error = new Error(payload.message || `Request failed with status ${response.status}`)
    error.status = response.status
    error.errors = payload.errors || {}
    throw error
  }

  return payload
}

export function fetchProperties(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined && value !== false) {
      query.set(key, String(value === true ? 1 : value))
    }
  })

  const qs = query.toString()
  return request(`/properties${qs ? `?${qs}` : ''}`)
}

export function fetchPropertyBySlug(slug) {
  return request(`/properties/${encodeURIComponent(slug)}`)
}

export function fetchPropertyAvailability(slug) {
  return request(`/properties/${encodeURIComponent(slug)}/availability`)
}

export function fetchStats() {
  return request('/stats')
}

export function submitInquiry(data) {
  return request('/inquiries', {
    method: 'POST',
    body: JSON.stringify(data),
  })
}
