# Task backend-01: Cấu hình lõi Laravel, Models, JWT, Middleware, CORS & Health

## 1. Mục tiêu
Thiết lập phần lõi cho **Laravel 13** trong `backend/`: Models khớp schema `clothing_store` (`backend/database.sql`), `JwtService` (dùng `firebase/php-jwt` HS256), Middleware phân quyền (`JwtAuthMiddleware`, `OptionalJwtAuthMiddleware`, `AdminMiddleware`), helper chuẩn JSON response theo `docs/api-contract.md`, cấu hình CORS, `bootstrap/app.php`, `.env.example`, và `HealthController` (`GET /api/health`).

## 2. File / Thư mục được phép sửa
- Chỉ sửa/tạo trong `backend/`:
  - `backend/.env.example` (thêm `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=clothing_store`, `DB_USERNAME=root`, `DB_PASSWORD=`, `JWT_SECRET=change-this-to-a-long-random-secret-key-at-least-32-chars`, `JWT_TTL_SECONDS=86400`, `CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173`)
  - `backend/config/cors.php` (cho phép origins từ `CORS_ALLOWED_ORIGINS`, methods `*`, headers `*`, paths `api/*`)
  - `backend/bootstrap/app.php` (đăng ký `api: __DIR__.'/../routes/api.php'`, alias middleware `jwt.auth`, `jwt.optional`, `admin`, và exception rendering JSON chuẩn `{ "success": false, "message": "..." }` cho `api/*` — không lộ stack trace hay lỗi SQL khi `APP_DEBUG=false`)
  - `backend/app/Support/ApiResponse.php` (helper `success($data, $message, $status, $meta)` và `error($message, $status, $errors)`)
  - `backend/app/Services/JwtService.php` (issue & decode HS256 token dùng `Firebase\JWT\JWT` và `Firebase\JWT\Key`, đọc `JWT_SECRET` và `JWT_TTL_SECONDS`)
  - `backend/app/Models/User.php` (`$timestamps = false`, `fillable`: `full_name`, `email`, `password_hash`, `phone`, `role`; `hidden`: `password_hash`)
  - `backend/app/Models/Category.php` (`$timestamps = false`, `fillable`: `name`)
  - `backend/app/Models/Product.php` (`$timestamps = false`, `fillable`: `category_id`, `name`, `description`, `gender`, `price`, `image_url`, `active`, `created_at`; quan hệ `category()`, `variants()`)
  - `backend/app/Models/ProductVariant.php` (`$timestamps = false`, `fillable`: `product_id`, `size`, `color`, `stock`; quan hệ `product()`)
  - `backend/app/Models/Order.php` (`$timestamps = false`, `fillable`: `user_id`, `status`, `receiver_name`, `receiver_phone`, `shipping_address`, `created_at`; quan hệ `user()`, `items()`)
  - `backend/app/Models/OrderItem.php` (`$timestamps = false`, `fillable`: `order_id`, `variant_id`, `quantity`, `unit_price`; quan hệ `order()`, `variant()`)
  - `backend/app/Http/Middleware/JwtAuthMiddleware.php`, `OptionalJwtAuthMiddleware.php`, `AdminMiddleware.php`
  - `backend/app/Http/Controllers/Api/HealthController.php` (`GET /api/health` kiểm tra `DB::select('SELECT 1')`)
  - `backend/routes/api.php` (khai báo `GET /health` -> `HealthController::index`)

## 3. Lưu ý thực hiện
- Dùng `apply_patch` để tạo/sửa file PHP sạch sẽ, tránh viết chuỗi lớn trong PowerShell.
- Dùng `declare(strict_types=1);` cho mọi file PHP mới.
- Không đọc hay sửa `backend/.env` chứa secret thật; chỉ cập nhật `backend/.env.example`.
- Cuối cùng chạy `C:\xampp\php\php.exe backend/artisan route:list --path=api` để xác nhận route `/api/health` đã đăng ký thành công.
