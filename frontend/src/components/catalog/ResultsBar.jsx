import { GENDER_LABELS } from '../../constants/catalog'

export default function ResultsBar({
  productCount,
  total,
  selectedGender,
  debouncedSearch,
  hasActiveFilter,
  onResetFilters,
}) {
  return (
    <div className="results-bar">
      <p className="results-summary">
        Hiển thị <strong>{productCount}</strong> / <strong>{total}</strong> sản phẩm
        {selectedGender ? ` · ${GENDER_LABELS[selectedGender]}` : ''}
        {debouncedSearch ? ` · Từ khóa "${debouncedSearch}"` : ''}
      </p>

      {hasActiveFilter && (
        <button type="button" className="btn-link" onClick={onResetFilters}>
          Xóa bộ lọc
        </button>
      )}
    </div>
  )
}
