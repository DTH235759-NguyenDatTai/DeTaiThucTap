// Hiển thị banner giới thiệu cửa hàng và các thẻ thống kê nhanh
export default function HeroBanner({ totalProducts, totalCategories, variantCount }) {
  return (
    <section className="hero-banner">
      <div className="container hero-inner">
        <div className="hero-copy">
          <h1>Phong cách tối giản cho nhịp sống hiện đại.</h1>
          <div className="hero-actions">
            <a href="#catalog" className="btn-primary">
              Khám phá sản phẩm
            </a>
          </div>
        </div>

        <div className="hero-stats">
          <div className="stat-card">
            <span className="stat-value">{totalProducts}</span>
            <span className="stat-label">Sản phẩm phù hợp</span>
          </div>
          <div className="stat-card">
            <span className="stat-value">{totalCategories}</span>
            <span className="stat-label">Danh mục</span>
          </div>
          <div className="stat-card">
            <span className="stat-value">{variantCount}</span>
            <span className="stat-label">Biến thể trang này</span>
          </div>
        </div>
      </div>
    </section>
  )
}
