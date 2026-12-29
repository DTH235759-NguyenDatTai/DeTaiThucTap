import { useEffect, useState } from 'react'
import { getCategories } from '../api/categoriesApi'
import { checkHealth } from '../api/healthApi'

// Kiểm tra trạng thái kết nối API và tải danh sách danh mục khi khởi tạo hoặc reload
export function useHealthCheck(reloadKey) {
  const [healthStatus, setHealthStatus] = useState('checking')
  const [categories, setCategories] = useState([])

  useEffect(() => {
    const controller = new AbortController()

    checkHealth(controller.signal)
      .then(() => setHealthStatus('online'))
      .catch((err) => {
        if (err.name !== 'AbortError') {
          setHealthStatus('offline')
        }
      })

    getCategories(controller.signal)
      .then((res) => setCategories(res.data || []))
      .catch(() => {
        // Handled by product fetch error banner if backend is unreachable
      })

    return () => controller.abort()
  }, [reloadKey])

  return { healthStatus, setHealthStatus, categories }
}
