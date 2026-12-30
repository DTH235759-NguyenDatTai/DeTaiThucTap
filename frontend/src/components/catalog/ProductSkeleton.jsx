// Hiển thị các thẻ khung xương mô phỏng trong lúc đang tải danh sách sản phẩm
export default function ProductSkeleton({ count = 8 }) {
  return (
    <div className="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
      {Array.from({ length: count }).map((_, idx) => (
        <div key={idx} className="col">
          <div className="product-skeleton card h-100 border overflow-hidden pb-3">
            <div className="skeleton-media mb-2" />
            <div className="card-body py-2 px-3 placeholder-glow">
              <span className="placeholder col-5 rounded-2 d-block mb-2" />
              <span className="placeholder col-11 rounded-2 d-block mb-2" />
              <span className="placeholder col-8 rounded-2 d-block" />
            </div>
          </div>
        </div>
      ))}
    </div>
  )
}
