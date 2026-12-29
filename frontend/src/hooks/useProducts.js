import { useEffect, useState } from 'react'
import { getProducts } from '../api/productsApi'
import { PAGE_LIMIT } from '../constants/catalog'

// Gọi API lấy danh sách sản phẩm theo bộ lọc hiện tại và quản lý trạng thái tải/lỗi
export function useProducts({
  selectedCategory,
  selectedGender,
  debouncedSearch,
  inStockOnly,
  sort,
  page,
  reloadKey,
  onOnline,
}) {
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState({ page: 1, limit: PAGE_LIMIT, total: 0, total_pages: 1 })
  const [error, setError] = useState(null)
  const [completedQueryKey, setCompletedQueryKey] = useState('')

  const currentQueryKey = `${selectedCategory}|${selectedGender}|${debouncedSearch}|${inStockOnly}|${sort}|${page}|${reloadKey}`
  const loading = completedQueryKey !== currentQueryKey

  useEffect(() => {
    const controller = new AbortController()

    getProducts(
      {
        category_id: selectedCategory,
        gender: selectedGender,
        q: debouncedSearch,
        in_stock: inStockOnly ? '1' : '',
        sort,
        page,
        limit: PAGE_LIMIT,
      },
      controller.signal
    )
      .then((res) => {
        const list = res.data || []
        setProducts(list)
        setMeta(res.meta || { page: 1, limit: PAGE_LIMIT, total: list.length, total_pages: 1 })
        setError(null)
        onOnline?.()
        setCompletedQueryKey(currentQueryKey)
      })
      .catch((err) => {
        if (err.name === 'AbortError') return
        setError(err.message || 'Không thể tải danh sách sản phẩm từ API')
        setCompletedQueryKey(currentQueryKey)
      })

    return () => controller.abort()
  }, [
    selectedCategory,
    selectedGender,
    debouncedSearch,
    inStockOnly,
    sort,
    page,
    reloadKey,
    currentQueryKey,
    onOnline,
  ])

  return { products, meta, loading, error }
}
