// Hiển thị thông báo lỗi tải dữ liệu kèm nút thử lại khi có sự cố API
export default function ErrorBanner({ error, onRetry }) {
  if (!error) return null

  return (
    <div className="error-banner" role="alert">
      <div>
        <strong>Không thể tải danh sách sản phẩm:</strong> {error}
        <p className="error-hint">
          Hãy đảm bảo MySQL đang chạy (đã import <code>backend/database.sql</code>) và server PHP
          đang bật tại <code>http://localhost:8000</code> bằng lệnh:{' '}
          <code>C:\xampp\php\php.exe -S localhost:8000 -t public</code>
        </p>
      </div>
      <button type="button" className="btn-retry" onClick={onRetry}>
        Thử lại
      </button>
    </div>
  )
}
