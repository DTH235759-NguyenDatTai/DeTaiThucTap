# Task backend-01: Chuyển đổi Backend từ PHP thuần sang Laravel

## 1. Mục tiêu
Chuyển toàn bộ `backend/` từ PHP thuần sang **Laravel** (mặc định và bắt buộc dùng Laravel cho toàn bộ backend, không dùng framework hay ngôn ngữ lập trình khác), giữ nguyên 100% hợp đồng API trong `docs/api-contract.md` và tương thích hoàn toàn với database MySQL `clothing_store` (`backend/database.sql`) cũng như `frontend/`.

## 2. File / Thư mục được phép sửa
- Chỉ được sửa, tạo, xóa trong `backend/`.
- **KHÔNG** được sửa bất kỳ file nào trong `frontend/`, `docs/`, `tasks/`, `AGENTS.md`, `GEMINI.md`.
- Giữ lại `backend/database.sql` và `backend/.env.example` (cập nhật `.env.example` theo chuẩn Laravel + `JWT_SECRET`, `JWT_TTL_SECONDS`, `CORS_ALLOWED_ORIGINS` nếu cần, nhưng không làm lộ secret thật trong `.env`).

## 3. Hợp đồng API phải tuân thủ
Tuân thủ tuyệt đối `docs/api-contract.md`:
- Toàn bộ JSON response dùng format chuẩn:
  - Thành công: `{ "success": true, "message": "...", "data": ..., "meta"?: { page, limit, total, total_pages } }`
  - Lỗi: `{ "success": false, "message": "...", "errors"?: { field: "..." } }` với đúng HTTP status (`400`, `401`, `403`, `404`, `409`, `422`, `500`, `503`).
- Xác thực Bearer JWT HS256 (hoặc thư viện JWT tương thích chuẩn Bearer token trên header `Authorization: Bearer <token>`), mật khẩu băm `bcrypt` (`password_hash`/`Hash::make` tương thích `users.password_hash`).
- Không bao giờ trả `password_hash`, stack trace hay chi tiết lỗi SQL trong JSON response khi `APP_DEBUG=false` / production.
- Giữ nguyên toàn bộ các endpoint:
  - `GET /api/health`
  - `POST /api/auth/register`, `POST /api/auth/login`, `GET /api/auth/me`, `PUT /api/auth/me`, `PUT /api/auth/change-password`
  - `GET /api/users`, `GET /api/users/{id}`, `PATCH /api/users/{id}/role`
  - `GET /api/categories`, `GET /api/categories/{id}`, `POST /api/categories`, `PUT /api/categories/{id}`, `DELETE /api/categories/{id}`
  - `GET /api/products`, `GET /api/products/{id}`, `POST /api/products`, `PUT /api/products/{id}`, `DELETE /api/products/{id}`
  - `GET /api/products/{productId}/variants`, `POST /api/products/{productId}/variants`, `PUT /api/variants/{id}`, `PATCH /api/variants/{id}/stock`, `DELETE /api/variants/{id}`
  - `POST /api/orders`, `GET /api/orders`, `GET /api/orders/{id}`, `PATCH /api/orders/{id}/status`, `POST /api/orders/{id}/cancel`, `POST /api/orders/{id}/return-request`
  - `GET /api/admin/stats`
- Ràng buộc DB & Giao dịch:
  - Sử dụng Eloquent / Query Builder tham số hóa (không ghép chuỗi dữ liệu người dùng vào SQL).
  - Kiểm tra input (FormRequest / Validator) trả `422` với `errors`.
  - Kiểm tra quyền `CUSTOMER` / `ADMIN` từng endpoint qua Middleware.
  - Tạo đơn hàng, cập nhật tồn kho (`PATCH /api/variants/{id}/stock`), chuyển trạng thái đơn (`CANCELLED` / `RETURNED`) phải chạy trong `DB::transaction` với `lockForUpdate()` (khóa `variant_id` theo thứ tự tăng dần để tránh deadlock).
  - Cấu hình CORS cho phép `http://localhost:5173` và `http://127.0.0.1:5173`.

## 4. Tiêu chí hoàn thành
- Khung dự án **Laravel 13** và toàn bộ `vendor/` (bao gồm `firebase/php-jwt`) đã được cài đặt sẵn trong `backend/` — **không cần chạy `composer` hay bất kỳ lệnh mạng nào**.
- Triển khai đầy đủ Models (`User`, `Category`, `Product`, `ProductVariant`, `Order`, `OrderItem`), Controllers, FormRequests/Validation, Middleware (`JwtAuthMiddleware`, `OptionalJwtAuthMiddleware`, `AdminMiddleware`), Exception/JSON response handling chuẩn `docs/api-contract.md`, `routes/api.php` (đăng ký trong `bootstrap/app.php`), và `config/cors.php`.
- Cập nhật `backend/.env.example` theo chuẩn Laravel (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=clothing_store`, `DB_USERNAME=root`, `DB_PASSWORD=...`, `JWT_SECRET=...`, `JWT_TTL_SECONDS=86400`, `CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173`).
- `php backend/artisan route:list --path=api` (hoặc `C:\xampp\php\php.exe backend/artisan route:list --path=api`) liệt kê đầy đủ các route `/api/...`.
- Viết Feature tests trong `backend/tests/Feature/` (có thể dùng migrations / SQLite `:memory:` hoặc MySQL test DB cho PHPUnit) kiểm tra các endpoint chính (`/api/health`, `/api/auth/register`, `/api/auth/login`, `/api/categories`, `/api/products`, `/api/orders` + hoàn kho khi `CANCELLED`) và chạy `php backend/artisan test` pass.

## 5. Yêu cầu làm việc
- Người dùng đã xác nhận cho phép chuyển đổi sang Laravel; không cần hỏi lại về việc cài package hay chạy lệnh mạng vì `vendor/` đã có sẵn.
- Không đổi hợp đồng trong `docs/api-contract.md`; nếu thấy hợp đồng có điểm chưa rõ hoặc sai, báo lại, không tự sửa `docs/api-contract.md`.
- Báo cáo cuối ngắn gọn gồm: danh sách file/thư mục đã đổi, các endpoint đã kiểm tra, kết quả test, và cách chạy thử backend Laravel.
