// Hiển thị banner giới thiệu cửa hàng và các thẻ thống kê nhanh
export default function HeroBanner({ totalProducts, totalCategories, variantCount }) {
  return (
    <section className="hero-banner py-4 py-md-5 border-bottom">
      <div className="container">
        <div className="row align-items-center g-4">
          <div className="col-lg-7">
            <h1 className="hero-title fw-bold mb-3">
              Phong cách tối giản cho nhịp sống hiện đại.
            </h1>
            <div className="d-flex flex-wrap gap-2">
              <a href="#catalog" className="btn btn-dark px-4 py-2 fw-semibold rounded-3">
                Khám phá sản phẩm
              </a>
            </div>
          </div>

          <div className="col-lg-5">
            <div className="row g-2 g-sm-3">
              <div className="col-4">
                <div className="stat-card card bg-white border text-center p-3 h-100">
                  <span className="d-block fs-3 fw-bold text-dark lh-sm">{totalProducts}</span>
                  <span className="d-block mt-1 small text-body-secondary">Sản phẩm phù hợp</span>
                </div>
              </div>
              <div className="col-4">
                <div className="stat-card card bg-white border text-center p-3 h-100">
                  <span className="d-block fs-3 fw-bold text-dark lh-sm">{totalCategories}</span>
                  <span className="d-block mt-1 small text-body-secondary">Danh mục</span>
                </div>
              </div>
              <div className="col-4">
                <div className="stat-card card bg-white border text-center p-3 h-100">
                  <span className="d-block fs-3 fw-bold text-dark lh-sm">{variantCount}</span>
                  <span className="d-block mt-1 small text-body-secondary">
                    Biến thể trang này
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
