// Hiển thị dãy tab để lọc sản phẩm theo từng danh mục
export default function CategoryTabs({ categories, selectedCategory, onCategoryChange }) {
  return (
    <div className="category-tabs" role="tablist" aria-label="Danh mục sản phẩm">
      <button
        type="button"
        role="tab"
        aria-selected={selectedCategory === ''}
        className={`cat-tab ${selectedCategory === '' ? 'is-active' : ''}`}
        onClick={() => onCategoryChange('')}
      >
        Tất cả
      </button>
      {categories.map((cat) => (
        <button
          key={cat.id}
          type="button"
          role="tab"
          aria-selected={String(selectedCategory) === String(cat.id)}
          className={`cat-tab ${String(selectedCategory) === String(cat.id) ? 'is-active' : ''}`}
          onClick={() => onCategoryChange(String(cat.id))}
        >
          <span>{cat.name}</span>
          <span className="cat-count">{cat.active_product_count}</span>
        </button>
      ))}
    </div>
  )
}
