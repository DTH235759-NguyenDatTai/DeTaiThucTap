import { apiGet } from './http'

export function checkHealth(signal) {
  return apiGet('/api/health', {}, signal)
}
