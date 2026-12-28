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
  - **Laravel (PHP >= 8.2, cài đặt & quản lý bằng Composer)** — **mặc định và bắt buộc dùng Laravel**, không sử dụng PHP thuần, framework khác hay ngôn ngữ lập trình khác cho backend.
  - Kết nối DB qua Eloquent ORM / Query Builder (`mysql`, `utf8mb4`, truy vấn tham số hóa)
  - Xác thực **Bearer JWT HS256** + mật khẩu `PASSWORD_BCRYPT` (`Hash::make` / `password_verify`)
  - Hợp đồng API chuẩn tại `docs/api-contract.md`
- **Cơ sở dữ liệu**:
  - **MySQL 8.0** (`clothing_store`), định nghĩa schema & dữ liệu mẫu tại `backend/database.sql`
  - 6 bảng: `users`, `categories`, `products`, `product_variants`, `orders`, `order_items`

## 2. Cấu trúc thư mục

```text
DeTai/
├── GEMINI.md                     # Quy tắc xử lý lỗi (phân tích trước, chỉ sửa khi được yêu cầu)
├── AGENTS.md                     # Tài liệu hướng dẫn dự án cho agent
├── docs/
│   ├── api-contract.md           # Hợp đồng REST API chuẩn giữa Frontend và Backend
│   └── frontend-structure.md     # Tài liệu cấu trúc Frontend
├── tasks/                        # Danh sách task giao cho Codex (backend-*.md)
├── backend/                      # Laravel REST API (mặc định & bắt buộc dùng Laravel)
│   ├── .env                      # Cấu hình DB, APP_KEY, JWT_SECRET, CORS (không commit)
│   ├── .env.example              # Mẫu cấu hình môi trường Laravel
│   ├── composer.json             # Dependencies Laravel & JWT
│   ├── artisan                   # Laravel CLI
│   ├── database.sql              # Schema & seed data MySQL (clothing_store)
│   ├── app/                      # Models, Http/Controllers, Http/Middleware, Http/Requests, Services
│   ├── bootstrap/                # Khởi tạo ứng dụng Laravel
│   ├── config/                   # Cấu hình app, database, cors, auth...
│   ├── routes/
│   │   └── api.php               # Toàn bộ API routes (/api/*)
│   └── tests/Feature/            # Feature tests cho REST API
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

### Chạy Backend Laravel
Mở terminal tại `D:\Code\DeTai\backend`:
```powershell
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```
- Kiểm tra nhanh: `http://127.0.0.1:8000/api/health`
- Kiểm tra danh sách route API:
  ```powershell
  C:\xampp\php\php.exe artisan route:list --path=api
  ```
- Chạy test backend:
  ```powershell
  C:\xampp\php\php.exe artisan test
  ```

### Chạy Frontend React
Mở terminal thứ hai tại `D:\Code\DeTai\frontend` (trên Windows PowerShell nếu `npm.ps1` bị chặn ExecutionPolicy, dùng `npm.cmd`):
```powershell
npm.cmd run dev       # Chạy dev server tại http://localhost:5173
npm.cmd run lint      # Chạy oxlint
npm.cmd run build     # Build production ra frontend/dist/
```

## 4. Quy ước code & Kiến trúc

### Backend (Laravel — Mặc định & Bắt buộc)
- **Framework bắt buộc**: Mọi tính năng backend mới hoặc chỉnh sửa phải triển khai trên **Laravel** (`backend/`). Không tạo backend bằng PHP thuần, framework khác hoặc ngôn ngữ lập trình khác.
- **Strict types & Chuẩn Laravel**: Các file PHP tự viết dùng `declare(strict_types=1);`, tuân thủ cấu trúc Laravel (`App\Http\Controllers`, `App\Http\Middleware`, `App\Http\Requests`, `App\Models`, `routes/api.php`).
- **Chuẩn JSON Response** (theo `docs/api-contract.md`):
  - Thành công: `{ "success": true, "message": "...", "data": ..., "meta"?: { page, limit, total, total_pages } }`
  - Lỗi: `{ "success": false, "message": "...", "errors"?: { field: "..." } }` kèm HTTP status chuẩn (`400`, `401`, `403`, `404`, `409`, `422`, `500`, `503`).
- **Bảo mật & Giao dịch DB**:
  - Luôn dùng Eloquent / Query Builder tham số hóa; không ghép chuỗi dữ liệu người dùng vào SQL.
  - Validate input bằng FormRequest hoặc `Validator` và kiểm tra phân quyền (`CUSTOMER`, `ADMIN`) trên từng endpoint.
  - Mọi thao tác tạo đơn, cập nhật tồn kho biến thể (`PATCH /api/variants/{id}/stock`), tạo/chuyển trạng thái đơn phải chạy trong `DB::transaction()` với `lockForUpdate()` (sắp xếp `variant_id` tăng dần khi khóa nhiều dòng để tránh deadlock).
  - Giữ đúng ràng buộc DB: `users.role` (`CUSTOMER`, `ADMIN`), `products.gender` (`MEN`, `WOMEN`, `UNISEX`), `orders.status` (`PENDING`, `CONFIRMED`, `SHIPPING`, `COMPLETED`, `CANCELLED`, `DELIVERY_FAILED`, `RETURN_REQUESTED`, `RETURNED`). Khi đơn chuyển sang `CANCELLED` hoặc `RETURNED`, phải hoàn lại tồn kho `product_variants.stock`.
  - Không trả `password_hash`, stack trace hay chi tiết lỗi SQL trong bất kỳ response nào.

### Frontend (React)
- **Code sạch & Lint**: Code phải pass `npm.cmd run lint` (`oxlint`) với **0 warnings, 0 errors** (tuân thủ `react/rules-of-hooks`, `react/only-export-components`, tránh `setState` đồng bộ trong `useEffect`).
- **Gọi API**: Tập trung qua `src/api/client.js`, truyền `AbortController.signal` trong `useEffect` để hủy request cũ khi người dùng đổi bộ lọc/từ khóa nhanh. Không hardcode URL `http://localhost:8000` trực tiếp trong component — dùng đường dẫn tương đối `/api/...` (qua proxy Vite hoặc `VITE_API_BASE_URL`).
- **Hiển thị dữ liệu**: Xử lý an toàn trường hợp `image_url === null` bằng placeholder theo danh mục thay vì để ảnh lỗi; định dạng tiền tệ VND qua `formatPriceVND`.

### Quy tắc làm việc chung
- Tuân thủ [GEMINI.md](file:///D:/Code/DeTai/GEMINI.md): khi người dùng báo lỗi, phân tích **Dấu hiệu nhận biết**, **Lỗi ở đâu**, **Cách sửa** trước; chỉ chỉnh sửa code khi người dùng yêu cầu sửa.
