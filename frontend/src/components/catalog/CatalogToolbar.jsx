import CategoryTabs from './CategoryTabs'
import FilterControls from './FilterControls'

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
    <div className="catalog-toolbar">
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
