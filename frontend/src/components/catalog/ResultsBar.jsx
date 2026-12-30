import { GENDER_LABELS } from '../../constants/catalog'

// Hiển thị tóm tắt số lượng kết quả đang lọc và nút xóa bộ lọc
export default function ResultsBar({
  productCount,
  total,
  selectedCategoryLabel,
  selectedGender,
  debouncedSearch,
  hasActiveFilter,
  onResetFilters,
}) {
  return (
    <div className="d-flex align-items-center justify-content-between mb-3 small text-body-secondary">
      <p className="m-0">
        Hiển thị <strong>{productCount}</strong> / <strong>{total}</strong> sản phẩm
        {selectedCategoryLabel ? ` · ${selectedCategoryLabel}` : ''}
        {selectedGender ? ` · ${GENDER_LABELS[selectedGender]}` : ''}
        {debouncedSearch ? ` · Từ khóa "${debouncedSearch}"` : ''}
      </p>

      {hasActiveFilter && (
        <button
          type="button"
          className="btn btn-link btn-sm text-accent fw-semibold text-decoration-none p-1"
          onClick={onResetFilters}
        >
          Xóa bộ lọc
        </button>
      )}
    </div>
  )
}
