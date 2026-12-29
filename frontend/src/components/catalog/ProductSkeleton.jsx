// Hiển thị các thẻ khung xương mô phỏng trong lúc đang tải danh sách sản phẩm
export default function ProductSkeleton({ count = 8 }) {
  return (
    <div className="product-grid">
      {Array.from({ length: count }).map((_, idx) => (
        <div key={idx} className="product-skeleton">
          <div className="skeleton-media" />
          <div className="skeleton-line short" />
          <div className="skeleton-line" />
          <div className="skeleton-line medium" />
        </div>
      ))}
    </div>
  )
}
