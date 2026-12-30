import EmptyState from '../common/EmptyState'
import ProductCard from './ProductCard'
import ProductSkeleton from './ProductSkeleton'

// Hiển thị lưới sản phẩm, khung loading skeleton hoặc trạng thái rỗng
export default function ProductGrid({
  loading,
  error,
  products,
  hasActiveFilter,
  onResetFilters,
  onSelectProduct,
}) {
  if (loading) {
    return <ProductSkeleton />
  }

  if (!error && products.length === 0) {
    return <EmptyState hasActiveFilter={hasActiveFilter} onResetFilters={onResetFilters} />
  }

  return (
    <div className="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
      {products.map((product) => (
        <div key={product.id} className="col">
          <ProductCard product={product} onSelect={onSelectProduct} />
        </div>
      ))}
    </div>
  )
}
