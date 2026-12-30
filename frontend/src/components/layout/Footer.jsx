// Hiển thị chân trang với thông tin giới thiệu ứng dụng và endpoint API
export default function Footer() {
  return (
    <footer className="bg-white border-top py-3 text-body-secondary small">
      <div className="container d-flex flex-wrap justify-content-between gap-2">
        <span>VÉLA Studio · React + PHP REST API + MySQL (clothing_store)</span>
        <span>API Endpoint: /api/products &amp; /api/categories</span>
      </div>
    </footer>
  )
}
