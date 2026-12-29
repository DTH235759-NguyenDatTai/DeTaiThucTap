// Hiển thị thanh điều hướng chuyển trang trước/sau cho danh sách sản phẩm
export default function Pagination({ page, totalPages, onPageChange }) {
  if (totalPages <= 1) return null

  return (
    <div className="pagination">
      <button
        type="button"
        disabled={page <= 1}
        onClick={() => onPageChange(Math.max(1, page - 1))}
      >
        ← Trang trước
      </button>
      <span>
        Trang <strong>{page}</strong> / {totalPages}
      </span>
      <button
        type="button"
        disabled={page >= totalPages}
        onClick={() => onPageChange(Math.min(totalPages, page + 1))}
      >
        Trang sau →
      </button>
    </div>
  )
}
