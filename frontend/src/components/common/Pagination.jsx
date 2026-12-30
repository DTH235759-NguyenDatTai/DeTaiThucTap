// Hiển thị thanh điều hướng chuyển trang trước/sau cho danh sách sản phẩm
export default function Pagination({ page, totalPages, onPageChange }) {
  if (totalPages <= 1) return null

  return (
    <nav aria-label="Phân trang sản phẩm" className="mt-4">
      <ul className="pagination justify-content-center align-items-center gap-3 mb-0">
        <li className={`page-item ${page <= 1 ? 'disabled' : ''}`}>
          <button
            type="button"
            className="page-link rounded-3 text-dark fw-semibold px-3 py-2"
            disabled={page <= 1}
            onClick={() => onPageChange(Math.max(1, page - 1))}
          >
            ← Trang trước
          </button>
        </li>
        <li className="small text-body-secondary">
          Trang <strong className="text-dark">{page}</strong> / {totalPages}
        </li>
        <li className={`page-item ${page >= totalPages ? 'disabled' : ''}`}>
          <button
            type="button"
            className="page-link rounded-3 text-dark fw-semibold px-3 py-2"
            disabled={page >= totalPages}
            onClick={() => onPageChange(Math.min(totalPages, page + 1))}
          >
            Trang sau →
          </button>
        </li>
      </ul>
    </nav>
  )
}
