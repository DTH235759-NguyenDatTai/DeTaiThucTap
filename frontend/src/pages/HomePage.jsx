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

  const handleCategoryChange = useCallback((catId) => {
    setSelectedCategory(catId)
    setPage(1)
  }, [])

  const handleMenuSelect = useCallback(({ gender = '', categoryId = '', q = '' }) => {
    setSelectedGender(gender)
    setSelectedCategory(categoryId)
    setSearchInput(q)
    setPage(1)
    document.getElementById('catalog')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }, [])

  const handleSearchChange = useCallback((value) => {
    setSearchInput(value)
    setPage(1)
  }, [])

  const handleInStockChange = useCallback((checked) => {
    setInStockOnly(checked)
    setPage(1)
  }, [])

  const handleSortChange = useCallback((value) => {
    setSort(value)
    setPage(1)
  }, [])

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

  const variantCount = products.reduce((sum, p) => sum + (p.variants?.length || 0), 0)

  return (
    <div className="page-shell">
      <Header
        selectedGender={selectedGender}
        selectedCategory={selectedCategory}
        onMenuSelect={handleMenuSelect}
        healthStatus={healthStatus}
      />

      <main id="top">
        <HeroBanner
          totalProducts={meta.total}
          totalCategories={categories.length}
          variantCount={variantCount}
        />

        <section id="catalog" className="catalog-section">
          <div className="container">
            <h2 className="catalog-heading">Danh mục sản phẩm</h2>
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
              selectedGender={selectedGender}
              debouncedSearch={debouncedSearch}
              hasActiveFilter={hasActiveFilter}
              onResetFilters={handleResetFilters}
            />

            <ErrorBanner error={error} onRetry={handleRefresh} />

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
