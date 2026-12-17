import { useCallback, useEffect, useState } from 'react'
import { GENDER_LABELS, apiGet } from './api/client'
import ProductCard from './components/ProductCard'
import ProductModal from './components/ProductModal'
import './App.css'

const GENDER_OPTIONS = [
  { value: '', label: GENDER_LABELS.ALL },
  { value: 'MEN', label: GENDER_LABELS.MEN },
  { value: 'WOMEN', label: GENDER_LABELS.WOMEN },
  { value: 'UNISEX', label: GENDER_LABELS.UNISEX },
]

const SORT_OPTIONS = [
  { value: 'newest', label: 'Mới nhất' },
  { value: 'price_asc', label: 'Giá: Thấp đến cao' },
  { value: 'price_desc', label: 'Giá: Cao đến thấp' },
  { value: 'name_asc', label: 'Tên: A - Z' },
]

export default function App() {
  const [healthStatus, setHealthStatus] = useState('checking')
  const [categories, setCategories] = useState([])
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState({ page: 1, limit: 12, total: 0, total_pages: 1 })

  const [selectedCategory, setSelectedCategory] = useState('')
  const [selectedGender, setSelectedGender] = useState('')
  const [sort, setSort] = useState('newest')
  const [searchInput, setSearchInput] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [inStockOnly, setInStockOnly] = useState(false)
  const [page, setPage] = useState(1)

  const [error, setError] = useState(null)
  const [selectedProduct, setSelectedProduct] = useState(null)
  const [reloadKey, setReloadKey] = useState(0)
  const [completedQueryKey, setCompletedQueryKey] = useState('')

  const currentQueryKey = `${selectedCategory}|${selectedGender}|${debouncedSearch}|${inStockOnly}|${sort}|${page}|${reloadKey}`
  const loading = completedQueryKey !== currentQueryKey

  // Debounce search input
  useEffect(() => {
    const timer = setTimeout(() => {
      setDebouncedSearch(searchInput.trim())
      setPage(1)
    }, 300)
    return () => clearTimeout(timer)
  }, [searchInput])

  // Check backend health & load categories
  useEffect(() => {
    const controller = new AbortController()

    apiGet('/api/health', {}, controller.signal)
      .then(() => setHealthStatus('online'))
      .catch((err) => {
        if (err.name !== 'AbortError') {
          setHealthStatus('offline')
        }
      })

    apiGet('/api/categories', {}, controller.signal)
      .then((res) => setCategories(res.data || []))
      .catch(() => {
        // Handled by product fetch error banner if backend is unreachable
      })

    return () => controller.abort()
  }, [reloadKey])

  // Fetch products whenever filters or page change
  useEffect(() => {
    const controller = new AbortController()

    apiGet(
      '/api/products',
      {
        category_id: selectedCategory,
        gender: selectedGender,
        q: debouncedSearch,
        in_stock: inStockOnly ? '1' : '',
        sort,
        page,
        limit: 12,
      },
      controller.signal
    )
      .then((res) => {
        setProducts(res.data || [])
        setMeta(res.meta || { page: 1, limit: 12, total: (res.data || []).length, total_pages: 1 })
        setError(null)
        setHealthStatus('online')
        setCompletedQueryKey(currentQueryKey)
      })
      .catch((err) => {
        if (err.name === 'AbortError') return
        setError(err.message || 'Không thể tải danh sách sản phẩm từ API')
        setCompletedQueryKey(currentQueryKey)
      })

    return () => controller.abort()
  }, [selectedCategory, selectedGender, debouncedSearch, inStockOnly, sort, page, reloadKey, currentQueryKey])

  const handleCategoryChange = useCallback((catId) => {
    setSelectedCategory(catId)
    setPage(1)
  }, [])

  const handleGenderChange = useCallback((gender) => {
    setSelectedGender(gender)
    setPage(1)
  }, [])

  const handleResetFilters = () => {
    setSelectedCategory('')
    setSelectedGender('')
    setSearchInput('')
    setDebouncedSearch('')
    setInStockOnly(false)
    setSort('newest')
    setPage(1)
  }

  const hasActiveFilter =
    selectedCategory !== '' ||
    selectedGender !== '' ||
    debouncedSearch !== '' ||
    inStockOnly

  return (
    <div className="page-shell">
      <header className="site-header">
        <div className="container header-inner">
          <a href="#top" className="brand">
            <span className="brand-mark">V</span>
            <div>
              <span className="brand-name">VÉLA STUDIO</span>
              <span className="brand-sub">Clothing Store</span>
            </div>
          </a>

          <nav className="header-nav" aria-label="Bộ lọc nhanh giới tính">
            {GENDER_OPTIONS.map((opt) => (
              <button
                key={opt.value || 'ALL'}
                type="button"
                className={`nav-link ${selectedGender === opt.value ? 'is-active' : ''}`}
                onClick={() => handleGenderChange(opt.value)}
              >
                {opt.label}
              </button>
            ))}
          </nav>

          <div className="header-right">
            <div className={`api-pill api-${healthStatus}`} title="Trạng thái kết nối PHP API + MySQL">
              <span className="api-dot" />
              <span>
                {healthStatus === 'online'
                  ? 'API Connected'
                  : healthStatus === 'checking'
                    ? 'Đang kết nối...'
                    : 'API Offline'}
              </span>
            </div>
          </div>
        </div>
      </header>

      <main id="top">
        <section className="hero-banner">
          <div className="container hero-inner">
            <div className="hero-copy">
              <span className="hero-eyebrow">BỘ SƯU TẬP MỚI · CLOTHING STORE</span>
              <h1>Phong cách tối giản cho nhịp sống hiện đại.</h1>
              <p>
                Dữ liệu sản phẩm, danh mục và tồn kho biến thể được tải trực tiếp từ PHP REST API
                và cơ sở dữ liệu MySQL <code>clothing_store</code>.
              </p>
              <div className="hero-actions">
                <a href="#catalog" className="btn-primary">
                  Khám phá sản phẩm
                </a>
                <button
                  type="button"
                  className="btn-secondary"
                  onClick={() => setReloadKey((k) => k + 1)}
                >
                  Làm mới dữ liệu
                </button>
              </div>
            </div>

            <div className="hero-stats">
              <div className="stat-card">
                <span className="stat-value">{meta.total}</span>
                <span className="stat-label">Sản phẩm phù hợp</span>
              </div>
              <div className="stat-card">
                <span className="stat-value">{categories.length}</span>
                <span className="stat-label">Danh mục</span>
              </div>
              <div className="stat-card">
                <span className="stat-value">
                  {products.reduce((sum, p) => sum + (p.variants?.length || 0), 0)}
                </span>
                <span className="stat-label">Biến thể trang này</span>
              </div>
            </div>
          </div>
        </section>

        <section id="catalog" className="catalog-section">
          <div className="container">
            <div className="catalog-toolbar">
              <div className="category-tabs" role="tablist" aria-label="Danh mục sản phẩm">
                <button
                  type="button"
                  role="tab"
                  aria-selected={selectedCategory === ''}
                  className={`cat-tab ${selectedCategory === '' ? 'is-active' : ''}`}
                  onClick={() => handleCategoryChange('')}
                >
                  Tất cả
                </button>
                {categories.map((cat) => (
                  <button
                    key={cat.id}
                    type="button"
                    role="tab"
                    aria-selected={String(selectedCategory) === String(cat.id)}
                    className={`cat-tab ${
                      String(selectedCategory) === String(cat.id) ? 'is-active' : ''
                    }`}
                    onClick={() => handleCategoryChange(String(cat.id))}
                  >
                    <span>{cat.name}</span>
                    <span className="cat-count">{cat.active_product_count}</span>
                  </button>
                ))}
              </div>

              <div className="filter-controls">
                <div className="search-box">
                  <input
                    type="search"
                    value={searchInput}
                    onChange={(e) => setSearchInput(e.target.value)}
                    placeholder="Tìm áo thun, quần jean, váy..."
                    aria-label="Tìm kiếm sản phẩm"
                  />
                </div>

                <label className="stock-toggle">
                  <input
                    type="checkbox"
                    checked={inStockOnly}
                    onChange={(e) => {
                      setInStockOnly(e.target.checked)
                      setPage(1)
                    }}
                  />
                  <span>Chỉ còn hàng</span>
                </label>

                <select
                  className="sort-select"
                  value={sort}
                  onChange={(e) => {
                    setSort(e.target.value)
                    setPage(1)
                  }}
                  aria-label="Sắp xếp sản phẩm"
                >
                  {SORT_OPTIONS.map((opt) => (
                    <option key={opt.value} value={opt.value}>
                      {opt.label}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div className="results-bar">
              <p className="results-summary">
                Hiển thị <strong>{products.length}</strong> / <strong>{meta.total}</strong> sản phẩm
                {selectedGender ? ` · ${GENDER_LABELS[selectedGender]}` : ''}
                {debouncedSearch ? ` · Từ khóa "${debouncedSearch}"` : ''}
              </p>

              {hasActiveFilter && (
                <button type="button" className="btn-link" onClick={handleResetFilters}>
                  Xóa bộ lọc
                </button>
              )}
            </div>

            {error && (
              <div className="error-banner" role="alert">
                <div>
                  <strong>Không thể tải danh sách sản phẩm:</strong> {error}
                  <p className="error-hint">
                    Hãy đảm bảo MySQL đang chạy (đã import <code>backend/database.sql</code>) và
                    server PHP đang bật tại <code>http://localhost:8000</code> bằng lệnh:{' '}
                    <code>C:\xampp\php\php.exe -S localhost:8000 -t public</code>
                  </p>
                </div>
                <button
                  type="button"
                  className="btn-retry"
                  onClick={() => setReloadKey((k) => k + 1)}
                >
                  Thử lại
                </button>
              </div>
            )}

            {loading ? (
              <div className="product-grid">
                {Array.from({ length: 8 }).map((_, idx) => (
                  <div key={idx} className="product-skeleton">
                    <div className="skeleton-media" />
                    <div className="skeleton-line short" />
                    <div className="skeleton-line" />
                    <div className="skeleton-line medium" />
                  </div>
                ))}
              </div>
            ) : !error && products.length === 0 ? (
              <div className="empty-state">
                <h3>Không tìm thấy sản phẩm phù hợp</h3>
                <p>Thử đổi danh mục, bỏ lọc giới tính hoặc nhập từ khóa khác.</p>
                {hasActiveFilter && (
                  <button type="button" className="btn-primary" onClick={handleResetFilters}>
                    Xem tất cả sản phẩm
                  </button>
                )}
              </div>
            ) : (
              <div className="product-grid">
                {products.map((product) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    onSelect={setSelectedProduct}
                  />
                ))}
              </div>
            )}

            {!loading && meta.total_pages > 1 && (
              <div className="pagination">
                <button
                  type="button"
                  disabled={page <= 1}
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                >
                  ← Trang trước
                </button>
                <span>
                  Trang <strong>{meta.page}</strong> / {meta.total_pages}
                </span>
                <button
                  type="button"
                  disabled={page >= meta.total_pages}
                  onClick={() => setPage((p) => Math.min(meta.total_pages, p + 1))}
                >
                  Trang sau →
                </button>
              </div>
            )}
          </div>
        </section>
      </main>

      <footer className="site-footer">
        <div className="container footer-inner">
          <span>VÉLA Studio · React + PHP REST API + MySQL (clothing_store)</span>
          <span>API Endpoint: /api/products &amp; /api/categories</span>
        </div>
      </footer>

      <ProductModal
        key={selectedProduct?.id ?? 'closed'}
        product={selectedProduct}
        onClose={() => setSelectedProduct(null)}
      />
    </div>
  )
}
