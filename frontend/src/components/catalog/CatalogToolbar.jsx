import CategoryTabs from './CategoryTabs'
import FilterControls from './FilterControls'

// Thanh công cụ chứa tab danh mục, ô tìm kiếm, lọc còn hàng và sắp xếp
export default function CatalogToolbar({
  categories,
  selectedCategory,
  onCategoryChange,
  searchInput,
  onSearchChange,
  inStockOnly,
  onInStockChange,
  sort,
  onSortChange,
}) {
  return (
    <div className="d-flex flex-column gap-3 mb-3">
      <CategoryTabs
        categories={categories}
        selectedCategory={selectedCategory}
        onCategoryChange={onCategoryChange}
      />
      <FilterControls
        searchInput={searchInput}
        onSearchChange={onSearchChange}
        inStockOnly={inStockOnly}
        onInStockChange={onInStockChange}
        sort={sort}
        onSortChange={onSortChange}
      />
    </div>
  )
}
