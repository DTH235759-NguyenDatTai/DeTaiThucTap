// Hiển thị thông báo lỗi tải dữ liệu kèm nút thử lại khi có sự cố API
export default function ErrorBanner({ error, onRetry }) {
  if (!error) return null

  return (
    <div
      className="alert alert-danger d-flex align-items-start justify-content-between gap-3 rounded-4 mb-4"
      role="alert"
    >
      <div>
        <strong>Không thể tải danh sách sản phẩm:</strong> {error}
        <p className="mt-2 mb-0 small">
          Hãy đảm bảo MySQL đang chạy (đã import <code>backend/database.sql</code>) và server PHP
          đang bật tại <code>http://localhost:8000</code> bằng lệnh:{' '}
          <code>C:\xampp\php\php.exe -S localhost:8000 -t public</code>
        </p>
      </div>
      <button
        type="button"
        className="btn btn-outline-danger btn-sm bg-white fw-semibold flex-shrink-0"
        onClick={onRetry}
      >
        Thử lại
      </button>
    </div>
  )
}
