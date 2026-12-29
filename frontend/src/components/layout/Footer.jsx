// Hiển thị chân trang với thông tin giới thiệu ứng dụng và endpoint API
export default function Footer() {
  return (
    <footer className="site-footer">
      <div className="container footer-inner">
        <span>VÉLA Studio · React + PHP REST API + MySQL (clothing_store)</span>
        <span>API Endpoint: /api/products &amp; /api/categories</span>
      </div>
    </footer>
  )
}
