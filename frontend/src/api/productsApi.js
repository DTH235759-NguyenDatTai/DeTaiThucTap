import { apiGet } from './http'

export function getProducts(params = {}, signal) {
  return apiGet('/api/products', params, signal)
}

export function getProductById(id, signal) {
  return apiGet(`/api/products/${id}`, {}, signal)
}
