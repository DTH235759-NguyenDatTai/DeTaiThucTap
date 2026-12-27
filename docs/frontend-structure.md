# Kiến trúc & Cây thư mục Frontend (`frontend/src`)

Tài liệu này quy định cấu trúc thư mục chuẩn cho phần Frontend (`frontend/`). Mọi tính năng mới hoặc tái cấu trúc về sau đều bám theo cây thư mục này, tách nhỏ theo trách nhiệm thay vì gộp chung vào `App.jsx` hay `App.css`.

## 1. Cây thư mục chuẩn

```text
frontend/
├── index.html
├── package.json
├── vite.config.js
├── .oxlintrc.json
└── src/
    ├── main.jsx                          # Mount React root, import global styles
    ├── App.jsx                           # Root component (gọn, render page/layout chính)
    │
    ├── api/                              # Lớp gọi API (tách theo domain)
    │   ├── http.js                       # Hàm fetch dùng chung (apiGet, xử lý lỗi, AbortSignal)
    │   ├── healthApi.js                  # GET /api/health
    │   ├── categoriesApi.js              # GET /api/categories
    │   └── productsApi.js                # GET /api/products, chi tiết sản phẩm
    │
    ├── constants/                        # Hằng số & tùy chọn cấu hình UI
    │   └── catalog.js                    # GENDER_LABELS, GENDER_OPTIONS, SORT_OPTIONS, PAGE_LIMIT
    │
    ├── utils/                            # Hàm tiện ích thuần (pure functions)
    │   └── format.js                     # formatPriceVND(...)
    │
    ├── hooks/                            # Custom hooks tách logic state/fetch khỏi UI
    │   ├── useDebounce.js                # Debounce từ khóa tìm kiếm
    │   ├── useHealthCheck.js             # Kiểm tra trạng thái API & tải danh mục
    │   └── useProducts.js                # Quản lý filter, phân trang, loading, error sản phẩm
    │
    ├── pages/                            # Các trang chính
    │   └── HomePage.jsx                  # Trang chủ ghép Layout + Catalog section + Modal
    │
    ├── components/
    │   ├── layout/                       # Thành phần khung trang
    │   │   ├── Header.jsx                # Logo, nav lọc giới tính, API status pill
    │   │   ├── HeroBanner.jsx            # Banner giới thiệu + thống kê nhanh
    │   │   └── Footer.jsx                # Chân trang
    │   │
    │   ├── catalog/                      # Thành phần thuộc danh mục & sản phẩm
    │   │   ├── CatalogToolbar.jsx        # Thanh công cụ (gồm CategoryTabs + FilterControls)
    │   │   ├── CategoryTabs.jsx          # Tab lọc theo danh mục
    │   │   ├── FilterControls.jsx        # Ô tìm kiếm, checkbox "Chỉ còn hàng", select sắp xếp
    │   │   ├── ResultsBar.jsx            # Tóm tắt số kết quả & nút "Xóa bộ lọc"
    │   │   ├── ProductGrid.jsx           # Lưới sản phẩm (render ProductCard / Skeleton / Empty)
    │   │   ├── ProductSkeleton.jsx       # Loading skeleton khi đang tải
    │   │   ├── ProductCard.jsx           # Thẻ sản phẩm
    │   │   └── ProductModal.jsx          # Modal chi tiết sản phẩm & chọn biến thể
    │   │
    │   └── common/                       # Component dùng chung nhiều nơi
    │       ├── CategoryArtwork.jsx       # SVG minh họa theo danh mục khi thiếu ảnh
    │       ├── ErrorBanner.jsx           # Thông báo lỗi API + nút thử lại
    │       ├── EmptyState.jsx            # Trạng thái không tìm thấy sản phẩm
    │       └── Pagination.jsx            # Điều hướng phân trang
    │
    └── styles/                           # Tách CSS theo phạm vi thay vì 1 file App.css lớn
        ├── tokens.css                    # Biến màu, font, shadow, radius (:root)
        ├── global.css                    # Reset, typography, .container, button dùng chung
        ├── layout.css                    # Header, HeroBanner, Footer
        ├── catalog.css                   # Toolbar, Tabs, Filter, ProductGrid, ProductCard
        └── modal.css                     # ProductModal & các trạng thái (Error, Empty, Pagination)
```

## 2. Quy tắc đặt file khi mở rộng

- **`api/`**: Mỗi nhóm endpoint backend tương ứng 1 file (ví dụ sau này thêm `authApi.js`, `ordersApi.js`, `adminApi.js`), dùng chung hàm request từ `api/http.js`.
- **`constants/`**: Chứa các bảng ánh xạ nhãn, tùy chọn bộ lọc, trạng thái đơn hàng, kích thước trang.
- **`utils/`**: Chỉ chứa hàm thuần (format tiền tệ, ngày giờ, xử lý chuỗi), không chứa state React hay gọi API.
- **`hooks/`**: Đóng gói `useState`/`useEffect`/fetch để các page và component chỉ tập trung vào hiển thị.
- **`pages/`**: Mỗi màn hình/tuyến chính 1 file (ví dụ `HomePage.jsx`, sau này có thể thêm `LoginPage.jsx`, `OrdersPage.jsx`, `AdminPage.jsx`).
- **`components/`**: Chia theo nhóm chức năng (`layout/`, `catalog/`, `common/`, sau này thêm `auth/`, `cart/`, `orders/`, `admin/`). Mỗi component một file riêng.
- **`styles/`**: Giữ biến `:root` tại `tokens.css`, style nền tại `global.css`, và tách CSS theo từng nhóm giao diện.
