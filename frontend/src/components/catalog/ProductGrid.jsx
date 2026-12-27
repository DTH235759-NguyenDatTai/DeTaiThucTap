import EmptyState from '../common/EmptyState'
import ProductCard from './ProductCard'
import ProductSkeleton from './ProductSkeleton'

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
    <div className="product-grid">
      {products.map((product) => (
        <ProductCard key={product.id} product={product} onSelect={onSelectProduct} />
      ))}
    </div>
  )
}
