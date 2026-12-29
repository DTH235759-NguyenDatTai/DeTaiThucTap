import { apiGet } from './http'

// Kiểm tra trạng thái hoạt động của Backend API và kết nối cơ sở dữ liệu
export function checkHealth(signal) {
  return apiGet('/api/health', {}, signal)
}
