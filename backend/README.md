# Clothing Store PHP REST API

Backend PHP thuần (không cần Composer) xây dựng dựa trên schema MySQL trong `database.sql` (`clothing_store`), hỗ trợ JWT authentication, phân quyền `CUSTOMER` / `ADMIN`, CORS cho React + Vite.

## 1. Yêu cầu & Cài đặt

- PHP >= 8.0 (cùng extension `pdo_mysql`, `mbstring`, `json`)
- MySQL 8.0 (XAMPP hoặc MySQL Server độc lập)

### Import database

Tạo database `clothing_store` và import file `backend/database.sql`:

```sql
CREATE DATABASE IF NOT EXISTS clothing_store CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE clothing_store;
SOURCE D:/Code/DeTai/backend/database.sql;
```

### Cấu hình `.env`

File `.env` đã được tạo sẵn từ `.env.example`. Kiểm tra lại thông tin kết nối MySQL và đổi `JWT_SECRET` trước khi deploy:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=clothing_store
DB_USER=root
DB_PASS=
JWT_SECRET=clothing-store-dev-secret-key-please-change-in-production-2026
JWT_TTL_SECONDS=86400
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
APP_ENV=development
```

### Chạy server (PHP built-in server)

```powershell
cd D:\Code\DeTai\backend
C:\xampp\php\php.exe -S localhost:8000 -t public
```

Kiểm tra: `GET http://localhost:8000/api/health`

## 2. Tạo tài khoản Admin đầu tiên

Đăng ký bình thường qua `POST /api/auth/register`, sau đó nâng quyền trong MySQL:

```sql
UPDATE users SET role = 'ADMIN' WHERE email = 'admin@example.com';
```

## 3. Danh sách API

### Health
- `GET /api/health` — Kiểm tra API và kết nối MySQL

### Auth
- `POST /api/auth/register` — Đăng ký (`full_name`, `email`, `password`, `phone?`) -> trả về `token` + `user`
- `POST /api/auth/login` — Đăng nhập (`email`, `password`) -> trả về `token` + `user`
- `GET /api/auth/me` — Lấy thông tin tài khoản hiện tại *(Bearer token)*
- `PUT /api/auth/me` — Cập nhật `full_name`, `phone` *(Bearer token)*
- `PUT /api/auth/change-password` — Đổi mật khẩu (`current_password`, `new_password`) *(Bearer token)*

### Users *(ADMIN)*
- `GET /api/users?page=1&limit=20&role=CUSTOMER&q=...` — Danh sách người dùng
- `GET /api/users/{id}` — Chi tiết người dùng
- `PATCH /api/users/{id}/role` — Đổi quyền (`role`: `CUSTOMER` | `ADMIN`)

### Categories
- `GET /api/categories` — Danh sách danh mục kèm số sản phẩm
- `GET /api/categories/{id}` — Chi tiết danh mục
- `POST /api/categories` — Tạo danh mục (`name`) *(ADMIN)*
- `PUT /api/categories/{id}` — Sửa danh mục (`name`) *(ADMIN)*
- `DELETE /api/categories/{id}` — Xóa danh mục *(ADMIN)*

### Products
- `GET /api/products` — Danh sách sản phẩm + `variants` (`category_id`, `gender`, `q`, `min_price`, `max_price`, `in_stock=1`, `active=all|1|0` *(ADMIN)*, `sort=newest|oldest|price_asc|price_desc|name_asc`, `page`, `limit`)
- `GET /api/products/{id}` — Chi tiết sản phẩm kèm toàn bộ `variants`
- `POST /api/products` — Tạo sản phẩm (có thể gửi kèm mảng `variants: [{ size, color, stock }]`) *(ADMIN)*
- `PUT /api/products/{id}` — Cập nhật sản phẩm *(ADMIN)*
- `DELETE /api/products/{id}` — Ẩn sản phẩm (`active = 0`), hoặc `?hard=true` để xóa cứng nếu chưa có đơn hàng *(ADMIN)*

### Product Variants
- `GET /api/products/{productId}/variants` — Danh sách biến thể (size, color, stock) của sản phẩm
- `POST /api/products/{productId}/variants` — Thêm biến thể (`size`, `color`, `stock`) *(ADMIN)*
- `PUT /api/variants/{id}` — Cập nhật biến thể (`size`, `color`, `stock`) *(ADMIN)*
- `PATCH /api/variants/{id}/stock` — Cập nhật tồn kho theo giá trị tuyệt đối (`{ "stock": 20 }`) hoặc cộng/trừ (`{ "delta": 5 }`) *(ADMIN)*
- `DELETE /api/variants/{id}` — Xóa biến thể *(ADMIN)*

### Orders *(Bearer token)*
- `POST /api/orders` — Tạo đơn hàng (`receiver_name`, `receiver_phone`, `shipping_address`, `items: [{ variant_id, quantity }]`). Tự động kiểm tra `active`, trừ tồn kho trong transaction (`FOR UPDATE`), lưu `unit_price` theo giá sản phẩm tại thời điểm đặt.
- `GET /api/orders` — Customer xem đơn của chính mình; Admin xem tất cả (lọc theo `status`, `user_id`, `q`, `page`, `limit`).
- `GET /api/orders/{id}` — Chi tiết đơn hàng kèm `items` và `total_amount`.
- `PATCH /api/orders/{id}/status` — Chuyển trạng thái đơn hàng (`{ "status": "..." }`):
  - **Customer**: `PENDING -> CANCELLED` (hoàn tồn kho), `COMPLETED -> RETURN_REQUESTED`
  - **Admin**: `PENDING -> CONFIRMED | CANCELLED`, `CONFIRMED -> SHIPPING | CANCELLED`, `SHIPPING -> COMPLETED | DELIVERY_FAILED`, `DELIVERY_FAILED -> SHIPPING | CANCELLED`, `RETURN_REQUESTED -> RETURNED | COMPLETED`
  - Khi đơn chuyển sang `CANCELLED` hoặc `RETURNED`, tồn kho các `product_variants` trong đơn được hoàn lại tự động.
- `POST /api/orders/{id}/cancel` — Hủy đơn nhanh (tương đương `PATCH /status` -> `CANCELLED`)
- `POST /api/orders/{id}/return-request` — Yêu cầu trả hàng nhanh (tương đương `PATCH /status` -> `RETURN_REQUESTED`)

### Admin Dashboard
- `GET /api/admin/stats` — Thống kê tổng quan (`total_users`, `total_categories`, `active_products`, `total_orders`, `completed_revenue`, `orders_by_status`, `low_stock_variants`) *(ADMIN)*
