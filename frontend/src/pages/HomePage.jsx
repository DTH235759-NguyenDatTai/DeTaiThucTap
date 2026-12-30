import { useCallback, useState } from 'react'
import CatalogToolbar from '../components/catalog/CatalogToolbar'
import ProductGrid from '../components/catalog/ProductGrid'
import ProductModal from '../components/catalog/ProductModal'
import ResultsBar from '../components/catalog/ResultsBar'
import ErrorBanner from '../components/common/ErrorBanner'
import Pagination from '../components/common/Pagination'
import Footer from '../components/layout/Footer'
import Header from '../components/layout/Header'
import HeroBanner from '../components/layout/HeroBanner'
import { useDebounce } from '../hooks/useDebounce'
import { useHealthCheck } from '../hooks/useHealthCheck'
import { useProducts } from '../hooks/useProducts'

// Trang chủ hiển thị banner, bộ lọc, danh sách sản phẩm, phân trang và modal chi tiết
export default function HomePage() {
  const [selectedCategory, setSelectedCategory] = useState('')
  const [selectedGender, setSelectedGender] = useState('')
  const [sort, setSort] = useState('newest')
  const [searchInput, setSearchInput] = useState('')
  const [inStockOnly, setInStockOnly] = useState(false)
  const [page, setPage] = useState(1)
  const [selectedProduct, setSelectedProduct] = useState(null)
  const [reloadKey, setReloadKey] = useState(0)

  const debouncedSearch = useDebounce(searchInput.trim(), 300)
  const { healthStatus, setHealthStatus, categories } = useHealthCheck(reloadKey)

  // Đánh dấu trạng thái API đang hoạt động khi tải dữ liệu thành công
  const handleOnline = useCallback(() => {
    setHealthStatus('online')
  }, [setHealthStatus])

  const { products, meta, loading, error } = useProducts({
    selectedCategory,
    selectedGender,
    debouncedSearch,
    inStockOnly,
    sort,
    page,
    reloadKey,
    onOnline: handleOnline,
  })

  // Cập nhật danh mục đang chọn và đưa trang về 1
  const handleCategoryChange = useCallback((catId) => {
    setSelectedCategory(catId)
    setPage(1)
  }, [])

  // Áp dụng bộ lọc từ menu điều hướng trên header và cuộn xuống vùng sản phẩm
  const handleMenuSelect = useCallback(({ gender = '', categoryId = '', q = '' }) => {
    setSelectedGender(gender)
    setSelectedCategory(categoryId)
    setSearchInput(q)
    setPage(1)
    document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }, [])

  // Cập nhật từ khóa tìm kiếm và đặt lại trang về 1
  const handleSearchChange = useCallback((value) => {
    setSearchInput(value)
    setPage(1)
  }, [])

  // Bật/tắt lọc chỉ hiện sản phẩm còn hàng và đặt lại trang về 1
  const handleInStockChange = useCallback((checked) => {
    setInStockOnly(checked)
    setPage(1)
  }, [])

  // Đổi kiểu sắp xếp sản phẩm và đặt lại trang về 1
  const handleSortChange = useCallback((value) => {
    setSort(value)
    setPage(1)
  }, [])

  // Xóa toàn bộ bộ lọc, từ khóa tìm kiếm và đưa về mặc định
  const handleResetFilters = useCallback(() => {
    setSelectedCategory('')
    setSelectedGender('')
    setSearchInput('')
    setInStockOnly(false)
    setSort('newest')
    setPage(1)
  }, [])

  const hasActiveFilter =
    selectedCategory !== '' || selectedGender !== '' || debouncedSearch !== '' || inStockOnly

  const selectedCategoryObj = categories.find((cat) => String(cat.id) === String(selectedCategory))
  const selectedParentObj =
    selectedCategoryObj?.parent_id != null
      ? categories.find((cat) => String(cat.id) === String(selectedCategoryObj.parent_id))
      : null
  const selectedCategoryLabel = selectedCategoryObj
    ? selectedParentObj
      ? `${selectedParentObj.name} › ${selectedCategoryObj.name}`
      : selectedCategoryObj.name
    : ''

  const variantCount = products.reduce((sum, p) => sum + (p.variants?.length || 0), 0)

  return (
    <div className="min-vh-100 d-flex flex-column">
      <Header
        selectedGender={selectedGender}
        selectedCategory={selectedCategory}
        categories={categories}
        onMenuSelect={handleMenuSelect}
        healthStatus={healthStatus}
      />

      <main id="top" className="flex-grow-1">
        <HeroBanner
          totalProducts={meta.total}
          totalCategories={categories.length}
          variantCount={variantCount}
        />

        <section id="catalog" className="py-4 py-md-5">
          <div className="container">
            <h2 className="catalog-heading fw-bold lh-sm mb-3">Danh mục sản phẩm</h2>
            <CatalogToolbar
              categories={categories}
              selectedCategory={selectedCategory}
              onCategoryChange={handleCategoryChange}
              searchInput={searchInput}
              onSearchChange={handleSearchChange}
              inStockOnly={inStockOnly}
              onInStockChange={handleInStockChange}
              sort={sort}
              onSortChange={handleSortChange}
            />

            <ResultsBar
              productCount={products.length}
              total={meta.total}
              selectedCategoryLabel={selectedCategoryLabel}
              selectedGender={selectedGender}
              debouncedSearch={debouncedSearch}
              hasActiveFilter={hasActiveFilter}
              onResetFilters={handleResetFilters}
            />

            <ErrorBanner error={error} onRetry={() => setReloadKey((k) => k + 1)} />

            <ProductGrid
              loading={loading}
              error={error}
              products={products}
              hasActiveFilter={hasActiveFilter}
              onResetFilters={handleResetFilters}
              onSelectProduct={setSelectedProduct}
            />

            {!loading && (
              <Pagination page={meta.page} totalPages={meta.total_pages} onPageChange={setPage} />
            )}
          </div>
        </section>
      </main>

      <Footer />

      <ProductModal
        key={selectedProduct?.id ?? 'closed'}
        product={selectedProduct}
        onClose={() => setSelectedProduct(null)}
      />
    </div>
  )
}
