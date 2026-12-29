const API_BASE = (import.meta.env.VITE_API_BASE_URL ?? '').replace(/\/$/, '')

// Gửi yêu cầu GET tới API kèm tham số truy vấn và trả về payload JSON
export async function apiGet(path, params = {}, signal) {
  const search = new URLSearchParams()
  for (const [key, value] of Object.entries(params)) {
    if (value !== undefined && value !== null && value !== '') {
      search.set(key, String(value))
    }
  }

  const qs = search.toString()
  const url = `${API_BASE}${path}${qs ? `?${qs}` : ''}`

  const res = await fetch(url, {
    method: 'GET',
    headers: {
      Accept: 'application/json',
    },
    signal,
  })

  const payload = await res.json().catch(() => null)
  if (!res.ok || !payload?.success) {
    const message = payload?.message || `Yêu cầu thất bại (HTTP ${res.status})`
    throw new Error(message)
  }

  return payload
}
