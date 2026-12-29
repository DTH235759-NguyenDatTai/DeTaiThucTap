// Hiển thị thông báo khi không có sản phẩm nào khớp điều kiện lọc
export default function EmptyState({ hasActiveFilter, onResetFilters }) {
  return (
    <div className="empty-state">
      <h3>Không tìm thấy sản phẩm phù hợp</h3>
      <p>Thử đổi danh mục, bỏ lọc giới tính hoặc nhập từ khóa khác.</p>
      {hasActiveFilter && (
        <button type="button" className="btn-primary" onClick={onResetFilters}>
          Xem tất cả sản phẩm
        </button>
      )}
    </div>
  )
}
