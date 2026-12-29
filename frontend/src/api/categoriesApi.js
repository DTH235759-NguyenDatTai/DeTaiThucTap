import { apiGet } from './http'

// Lấy danh sách tất cả danh mục sản phẩm từ API
export function getCategories(signal) {
  return apiGet('/api/categories', {}, signal)
}
