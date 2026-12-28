# Task backend-03: Triển khai Orders, Admin Stats & hoàn thiện Product/Variant

## 1. Mục tiêu
Hoàn thiện phần controller & routes còn lại của **Laravel 13** theo `docs/api-contract.md`:
1. `backend/app/Http/Controllers/Api/OrderController.php`
2. `backend/app/Http/Controllers/Api/AdminController.php`
3. Cập nhật `backend/routes/api.php` (đăng ký Orders + Admin Stats)
4. Cập nhật `ProductController.php` (đủ `sort`: `newest`, `oldest`, `price_asc`, `price_desc`, `name_asc`) và `VariantController.php` (bắt trùng `(product_id, size, color)` -> `409`).

## 2. Chi tiết triển khai (chỉ sửa trong `backend/`)
- **OrderController**:
  - `POST /api/orders` *(jwt.auth)*: validate `receiver_name`, `receiver_phone`, `shipping_address`, `items` (`variant_id`, `quantity > 0`). Trong `DB::transaction`, sắp xếp `variant_id` tăng dần, khóa `ProductVariant::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()`, kiểm tra `product.active` và `stock >= quantity`, trừ `stock`, lưu `unit_price = product.price`, trả `201` kèm `total_amount` và `items`.
  - `GET /api/orders` *(jwt.auth)*: Customer chỉ xem đơn của mình; Admin xem tất cả (lọc `status`, `user_id`, `q`, `page`, `limit`).
  - `GET /api/orders/{id}` *(jwt.auth)*: Customer chỉ xem đơn của mình (`403` nếu không sở hữu); Admin xem mọi đơn.
  - `PATCH /api/orders/{id}/status` *(jwt.auth)*:
    - Customer: `PENDING -> CANCELLED`, `COMPLETED -> RETURN_REQUESTED`.
    - Admin: `PENDING -> CONFIRMED|CANCELLED`, `CONFIRMED -> SHIPPING|CANCELLED`, `SHIPPING -> COMPLETED|DELIVERY_FAILED`, `DELIVERY_FAILED -> SHIPPING|CANCELLED`, `RETURN_REQUESTED -> RETURNED|COMPLETED`.
    - Khi chuyển sang `CANCELLED` hoặc `RETURNED`, hoàn lại `product_variants.stock` trong `DB::transaction` với `lockForUpdate()` (theo `variant_id ASC`).
  - `POST /api/orders/{id}/cancel` và `POST /api/orders/{id}/return-request` *(jwt.auth)*.
- **AdminController**:
  - `GET /api/admin/stats` *(jwt.auth, admin)*: trả `total_users`, `total_categories`, `active_products`, `total_orders`, `completed_revenue`, `orders_by_status`, `low_stock_variants` (`stock <= 5`, limit 20).

## 3. Kiểm tra
Chạy `C:\xampp\php\php.exe backend/artisan route:list --path=api` để xác nhận đủ 31 routes API.
Không đọc `backend/.env` hay `backend/database.sql` (chỉ cần đọc `docs/api-contract.md` và các file trong `backend/app/`).
