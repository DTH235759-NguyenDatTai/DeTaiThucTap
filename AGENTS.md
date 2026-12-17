---
description: Hướng dẫn tổng quan dự án DeTai (Clothing Store), cấu trúc, cách chạy, công nghệ và quy ước code
---

# AGENTS.md — Dự án Clothing Store (`DeTai`)

## 1. Tổng quan & Công nghệ sử dụng

Dự án web bán quần áo (`clothing_store`) tách biệt **Frontend** và **Backend API**:

- **Frontend (`frontend/`)**:
  - React `^19.3.1` + React DOM `^19.3.1`
  - Vite `^8.4.3` (`@vitejs/plugin-react`), proxy `/api` -> `http://localhost:8000`
  - Linter: `oxlint` (`^1.97.0`) với plugin `react`, `oxc`
  - Giao diện CSS thuần (biến màu tại `src/index.css`, không dùng framework CSS ngoài)
- **Backend (`backend/`)**:
  - **PHP thuần (>= 8.0)**, không phụ thuộc Composer (`spl_autoload_register` ánh xạ `App\*` -> `backend/src/`)
  - Kết nối DB qua `PDO` (`utf8mb4`, prepared statements thật `ATTR_EMULATE_PREPARES => false`)
  - Xác thực **JWT HS256 thuần PHP** (`hash_hmac`) + mật khẩu `PASSWORD_BCRYPT`
- **Cơ sở dữ liệu**:
  - **MySQL 8.0** (`clothing_store`), định nghĩa schema & dữ liệu mẫu tại `backend/database.sql`
  - 6 bảng: `users`, `categories`, `products`, `product_variants`, `orders`, `order_items`

## 2. Cấu trúc thư mục

```text
DeTai/
├── GEMINI.md                     # Quy tắc xử lý lỗi (phân tích trước, chỉ sửa khi được yêu cầu)
├── AGENTS.md                     # Tài liệu hướng dẫn dự án cho agent
├── backend/
│   ├── .env                      # Cấu hình DB, JWT_SECRET, CORS, APP_ENV (không commit)
│   ├── .env.example              # Mẫu cấu hình môi trường
│   ├── .htaccess                 # Chặn truy cập file nhạy cảm & chuyển hướng Apache vào public/
│   ├── database.sql              # Schema & seed data MySQL (clothing_store)
│   ├── README.md                 # Tài liệu chi tiết các REST API endpoints
│   ├── public/
│   │   ├── .htaccess             # Rewrite toàn bộ route về index.php, giữ Authorization header
│   │   └── index.php             # Front controller: autoload, env, CORS, error handler, routes
│   └── src/
│       ├── Config/               # Env.php, Database.php
│       ├── Core/                 # Router.php, Request.php, Response.php, Jwt.php, Validator.php
│       ├── Middleware/           # AuthMiddleware.php (requireAuth, optionalAuth, requireAdmin)
│       └── Controllers/          # Health, Auth, User, Category, Product, Variant, Order, Admin
└── frontend/
    ├── index.html
    ├── package.json              # Scripts: dev, build, lint, preview
    ├── vite.config.js            # Cấu hình Vite + proxy /api -> http://localhost:8000
    ├── .oxlintrc.json            # Quy tắc lint React & OXC
    ├── public/                   # Static assets (favicon.svg, icons.svg)
    └── src/
        ├── main.jsx              # Mount React root
        ├── App.jsx               # Trang chủ: danh mục, tìm kiếm, lọc giới tính, phân trang
        ├── App.css & index.css   # Styling toàn cục và layout trang chủ
        ├── api/client.js         # apiGet, formatPriceVND, GENDER_LABELS
        └── components/           # ProductCard.jsx, ProductModal.jsx
```

## 3. Cách chạy & Kiểm tra

### Khởi tạo Database (chạy lần đầu)
1. Bật MySQL trong XAMPP (hoặc MySQL Server 8.0, cổng mặc định `3306`).
2. Tạo database `clothing_store` và import `backend/database.sql`.
3. Kiểm tra thông số kết nối trong `backend/.env` (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).

### Chạy Backend PHP
Mở terminal tại `D:\Code\DeTai\backend`:
```powershell
C:\xampp\php\php.exe -S localhost:8000 -t public
```
- Kiểm tra nhanh: `http://localhost:8000/api/health`
- Kiểm tra cú pháp tất cả file PHP:
  ```powershell
  Get-ChildItem -Path D:\Code\DeTai\backend -Filter *.php -Recurse | ForEach-Object { C:\xampp\php\php.exe -l $_.FullName }
  ```

### Chạy Frontend React
Mở terminal thứ hai tại `D:\Code\DeTai\frontend` (trên Windows PowerShell nếu `npm.ps1` bị chặn ExecutionPolicy, dùng `npm.cmd`):
```powershell
npm.cmd run dev       # Chạy dev server tại http://localhost:5173
npm.cmd run lint      # Chạy oxlint
npm.cmd run build     # Build production ra frontend/dist/
```

## 4. Quy ước code & Kiến trúc

### Backend (PHP)
- **Strict types & Autoload**: Mọi file PHP trong `src/` dùng `declare(strict_types=1);` và namespace `App\...` khớp đường dẫn thư mục.
- **Tương thích cú pháp**: Khi đăng ký route/middleware trong `public/index.php`, dùng `[ClassName::class, 'method']` (tránh syntax `...` chỉ có từ PHP 8.1+ nếu cần giữ tương thích PHP 8.0+).
- **Chuẩn JSON Response** (qua `Response::success` / `Response::error`):
  - Thành công: `{ "success": true, "message": "...", "data": ..., "meta"?: { page, limit, total, total_pages } }`
  - Lỗi: `{ "success": false, "message": "...", "errors"?: { field: "..." } }` kèm HTTP status chuẩn (`400`, `401`, `403`, `404`, `409`, `422`, `500`, `503`).
- **Bảo mật & Giao dịch DB**:
  - Luôn dùng PDO prepared statements với named/positional parameters; không ghép chuỗi dữ liệu người dùng vào SQL.
  - Mọi thao tác tạo đơn, cập nhật tồn kho biến thể (`VariantController::updateStock`), tạo/chuyển trạng thái đơn (`OrderController`) phải chạy trong transaction với `SELECT ... FOR UPDATE` (sắp xếp `variant_id` tăng dần khi khóa nhiều dòng để tránh deadlock).
  - Giữ đúng ràng buộc DB: `users.role` (`CUSTOMER`, `ADMIN`), `products.gender` (`MEN`, `WOMEN`, `UNISEX`), `orders.status` (`PENDING`, `CONFIRMED`, `SHIPPING`, `COMPLETED`, `CANCELLED`, `DELIVERY_FAILED`, `RETURN_REQUESTED`, `RETURNED`). Khi đơn chuyển sang `CANCELLED` hoặc `RETURNED`, phải hoàn lại tồn kho `product_variants.stock`.
  - Không trả `password_hash` trong bất kỳ response nào.

### Frontend (React)
- **Code sạch & Lint**: Code phải pass `npm.cmd run lint` (`oxlint`) với **0 warnings, 0 errors** (tuân thủ `react/rules-of-hooks`, `react/only-export-components`, tránh `setState` đồng bộ trong `useEffect`).
- **Gọi API**: Tập trung qua `src/api/client.js`, truyền `AbortController.signal` trong `useEffect` để hủy request cũ khi người dùng đổi bộ lọc/từ khóa nhanh. Không hardcode URL `http://localhost:8000` trực tiếp trong component — dùng đường dẫn tương đối `/api/...` (qua proxy Vite hoặc `VITE_API_BASE_URL`).
- **Hiển thị dữ liệu**: Xử lý an toàn trường hợp `image_url === null` bằng placeholder theo danh mục thay vì để ảnh lỗi; định dạng tiền tệ VND qua `formatPriceVND`.

### Quy tắc làm việc chung
- Tuân thủ [GEMINI.md](file:///D:/Code/DeTai/GEMINI.md): khi người dùng báo lỗi, phân tích **Dấu hiệu nhận biết**, **Lỗi ở đâu**, **Cách sửa** trước; chỉ chỉnh sửa code khi người dùng yêu cầu sửa.
