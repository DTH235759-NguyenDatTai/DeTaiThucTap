# Task backend-02: Triển khai Auth, Users, Categories, Products & Variants API

## 1. Mục tiêu
Triển khai các Controllers và Routes cho Auth, Users, Categories, Products, và Product Variants trong `backend/` bằng **Laravel 13**, tuân thủ tuyệt đối `docs/api-contract.md` và tương thích hoàn toàn với `frontend/`.

## 2. File / Thư mục được phép sửa
- Chỉ sửa/tạo trong `backend/`:
  - `backend/app/Http/Controllers/Api/AuthController.php`:
    - `POST /api/auth/register` (`full_name`, `email`, `password`, `phone?` -> bcrypt `Hash::make` lưu vào `password_hash`, `role = 'CUSTOMER'`, trả `201` `{ token, token_type: "Bearer", user }`, `409` nếu email đã tồn tại, `422` nếu lỗi validate).
    - `POST /api/auth/login` (`email`, `password` -> kiểm tra `Hash::check` với `password_hash`, `401` nếu sai, trả `{ token, token_type: "Bearer", user }`).
    - `GET /api/auth/me` (trả user hiện tại từ `$request->attributes->get('user')`).
    - `PUT /api/auth/me` (cập nhật `full_name`, `phone`).
    - `PUT /api/auth/change-password` (`current_password`, `new_password` -> cập nhật `password_hash`).
  - `backend/app/Http/Controllers/Api/UserController.php` *(middleware `jwt.auth`, `admin`)*:
    - `GET /api/users` (phân trang `page`, `limit`, lọc `role`, `q`).
    - `GET /api/users/{id}`.
    - `PATCH /api/users/{id}/role` (`CUSTOMER` | `ADMIN`).
  - `backend/app/Http/Controllers/Api/CategoryController.php`:
    - `GET /api/categories` (trả `id`, `name`, `active_product_count`, `total_product_count`, sắp xếp `id ASC`).
    - `GET /api/categories/{id}`.
    - `POST /api/categories` *(admin)* (`201`, `409` nếu trùng tên).
    - `PUT /api/categories/{id}` *(admin)*.
    - `DELETE /api/categories/{id}` *(admin)* (`409` nếu còn sản phẩm).
  - `backend/app/Http/Controllers/Api/ProductController.php`:
    - `GET /api/products` *(middleware `jwt.optional`)*: lọc `category_id`, `gender` (`MEN|WOMEN|UNISEX`), `q`, `min_price`, `max_price`, `in_stock`, `active` (`all|1|0`, chỉ ADMIN), `sort` (`newest|oldest|price_asc|price_desc|name_asc`), phân trang `page` (default 1), `limit` (default 12, max 100). Trả kèm `category_name` và `variants`.
    - `GET /api/products/{id}` *(middleware `jwt.optional`)*: trả kèm `category_name` và `variants`; `404` nếu `active = 0` và không phải ADMIN.
    - `POST /api/products` *(admin)*: hỗ trợ tạo kèm mảng `variants`.
    - `PUT /api/products/{id}` *(admin)*.
    - `DELETE /api/products/{id}` *(admin)*: mặc định `active = 0`, nếu `?hard=true` thì xóa cứng (kiểm tra ràng buộc `order_items` -> `409`).
  - `backend/app/Http/Controllers/Api/VariantController.php`:
    - `GET /api/products/{productId}/variants` *(middleware `jwt.optional`)*.
    - `POST /api/products/{productId}/variants` *(admin)* (`409` nếu trùng `(product_id, size, color)`).
    - `PUT /api/variants/{id}` *(admin)*.
    - `PATCH /api/variants/{id}/stock` *(admin)*: hỗ trợ `{ "stock": int >= 0 }` hoặc `{ "delta": int }` trong `DB::transaction` với `lockForUpdate()`, trả `422` nếu `stock < 0`.
    - `DELETE /api/variants/{id}` *(admin)* (`409` nếu có `order_items`).
  - `backend/routes/api.php`: đăng ký toàn bộ các routes trên kèm middleware `jwt.auth`, `jwt.optional`, `admin`.

## 3. Lưu ý thực hiện
- Dùng `apply_patch` để tạo/sửa file PHP sạch sẽ. Dùng `declare(strict_types=1);`.
- Luôn dùng Eloquent / Query Builder tham số hóa; không ghép chuỗi user input vào SQL.
- Dùng `ApiResponse::success` / `ApiResponse::error` theo đúng `docs/api-contract.md`. Không bao giờ trả `password_hash` trong JSON.
- Chạy `C:\xampp\php\php.exe backend/artisan route:list --path=api` để xác nhận toàn bộ routes đã đăng ký.
