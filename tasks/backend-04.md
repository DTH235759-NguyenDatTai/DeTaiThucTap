# Task backend-04: Viết Feature Tests và kiểm tra toàn bộ API Laravel

## 1. Mục tiêu
Viết bộ Feature tests trong `backend/tests/Feature/ApiContractTest.php` kiểm tra các luồng API chính theo `docs/api-contract.md`, chạy `C:\xampp\php\php.exe backend/artisan route:list --path=api` và `C:\xampp\php\php.exe backend/artisan test` cho đến khi pass 100% (sửa lỗi trong `backend/` nếu test phát hiện sai sót).

## 2. File / Thư mục được phép sửa
- Chỉ sửa/tạo trong `backend/`:
  - `backend/tests/Feature/ApiContractTest.php`
  - Các file controller/model/route/config trong `backend/` nếu `artisan test` hoặc `route:list` phát hiện lỗi.

## 3. Yêu cầu Feature Test (`ApiContractTest.php`)
- Cấu hình trong test dùng SQLite `:memory:` (hoặc `config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:'])` + đặt `JWT_SECRET` test đủ 32 ký tự) và tạo 6 bảng (`users`, `categories`, `products`, `product_variants`, `orders`, `order_items`) khớp schema `backend/database.sql` trong `setUp()`.
- Các test cases tối thiểu cần có:
  1. `GET /api/health` -> `200`, `success: true`, `data.database: "connected"`.
  2. `POST /api/auth/register` -> `201`, trả `token` + `user` (không có `password_hash`), trùng email -> `409`.
  3. `POST /api/auth/login` -> `200` + `GET /api/auth/me` -> `200`.
  4. `GET /api/categories` -> `200`, `GET /api/products` -> `200` kèm `meta` và `variants`.
  5. Phân quyền: Customer gọi `POST /api/categories` hoặc `GET /api/admin/stats` -> `403`.
  6. `POST /api/orders` -> `201`, trừ `stock` trong `product_variants`; sau đó `POST /api/orders/{id}/cancel` -> `200`, hoàn lại `stock`.
  7. `GET /api/admin/stats` (với token ADMIN) -> `200` có đủ `total_users`, `total_categories`, `active_products`, `total_orders`, `completed_revenue`, `orders_by_status`, `low_stock_variants`.

## 4. Kiểm tra bắt buộc
- Chạy `C:\xampp\php\php.exe backend/artisan route:list --path=api` (xác nhận đủ 31 routes).
- Chạy `C:\xampp\php\php.exe backend/artisan test` (xác nhận tất cả test pass, 0 failed).
- Nếu phát hiện bất kỳ lỗi nào trong controller/route/middleware (ví dụ `ProductController` sort `oldest` dùng `desc` thay vì `asc`, hoặc `VariantController::update` thiếu check trùng 409, hoặc `OrderController` lỗi cú pháp), hãy sửa luôn trong `backend/` cho đến khi `artisan test` pass hoàn toàn.
