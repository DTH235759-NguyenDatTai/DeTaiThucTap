// Hiển thị thông báo khi không có sản phẩm nào khớp điều kiện lọc
export default function EmptyState({ hasActiveFilter, onResetFilters }) {
  return (
    <div className="empty-state text-center py-5 px-3 bg-white border">
      <h3 className="fs-5 fw-bold mb-2">Không tìm thấy sản phẩm phù hợp</h3>
      <p className="text-body-secondary mb-3">
        Thử đổi danh mục, bỏ lọc giới tính hoặc nhập từ khóa khác.
      </p>
      {hasActiveFilter && (
        <button
          type="button"
          className="btn btn-dark px-4 py-2 fw-semibold rounded-3"
          onClick={onResetFilters}
        >
          Xem tất cả sản phẩm
        </button>
      )}
    </div>
  )
}
