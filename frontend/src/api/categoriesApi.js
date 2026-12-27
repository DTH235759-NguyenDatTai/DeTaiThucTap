import { apiGet } from './http'

export function getCategories(signal) {
  return apiGet('/api/categories', {}, signal)
}
