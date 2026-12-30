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
    <div className="row g-2 g-md-3 align-items-center">
      <div className="col-12 col-md">
        <input
          type="search"
          className="form-control rounded-3 py-2 px-3 bg-white"
          value={searchInput}
          onChange={(e) => onSearchChange(e.target.value)}
          placeholder="Tìm áo thun, quần jean, váy..."
          aria-label="Tìm kiếm sản phẩm"
        />
      </div>

      <div className="col-auto">
        <label className="form-check d-inline-flex align-items-center gap-2 px-3 py-2 m-0 rounded-3 border bg-white user-select-none">
          <input
            type="checkbox"
            className="form-check-input m-0"
            checked={inStockOnly}
            onChange={(e) => onInStockChange(e.target.checked)}
          />
          <span className="form-check-label small fw-medium">Chỉ còn hàng</span>
        </label>
      </div>

      <div className="col-auto">
        <select
          className="form-select rounded-3 py-2 bg-white"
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
    </div>
  )
}
