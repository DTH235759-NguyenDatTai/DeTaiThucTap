import { SORT_OPTIONS } from '../../constants/catalog'

// Nhóm điều khiển gồm ô tìm kiếm, checkbox chỉ còn hàng và dropdown sắp xếp
export default function FilterControls({
  searchInput,
  onSearchChange,
  inStockOnly,
  onInStockChange,
  sort,
  onSortChange,
}) {
  return (
    <div className="filter-controls">
      <div className="search-box">
        <input
          type="search"
          value={searchInput}
          onChange={(e) => onSearchChange(e.target.value)}
          placeholder="Tìm áo thun, quần jean, váy..."
          aria-label="Tìm kiếm sản phẩm"
        />
      </div>

      <label className="stock-toggle">
        <input
          type="checkbox"
          checked={inStockOnly}
          onChange={(e) => onInStockChange(e.target.checked)}
        />
        <span>Chỉ còn hàng</span>
      </label>

      <select
        className="sort-select"
        value={sort}
        onChange={(e) => onSortChange(e.target.value)}
        aria-label="Sắp xếp sản phẩm"
      >
        {SORT_OPTIONS.map((opt) => (
          <option key={opt.value} value={opt.value}>
            {opt.label}
          </option>
        ))}
      </select>
    </div>
  )
}
