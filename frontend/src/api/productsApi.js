import { apiGet } from './http'

// Lấy danh sách sản phẩm theo bộ lọc, từ khóa tìm kiếm, sắp xếp và phân trang
export function getProducts(params = {}, signal) {
  return apiGet('/api/products', params, signal)
}

// Lấy thông tin chi tiết một sản phẩm theo ID
export function getProductById(id, signal) {
  return apiGet(`/api/products/${id}`, {}, signal)
}
