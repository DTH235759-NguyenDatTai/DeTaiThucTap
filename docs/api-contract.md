# API Contract — Clothing Store (`DeTai`)

Tài liệu này định nghĩa hợp đồng REST API chuẩn giữa `frontend/` (React + Vite) và `backend/` (**Laravel**). Mọi thay đổi backend **không được phép phá vỡ** hợp đồng này.

## 1. Quy ước chung

- **Base URL**: `/api` (Frontend proxy `/api` -> `http://localhost:8000` qua Vite).
- **Content-Type**: `application/json; charset=utf-8`.
- **Xác thực**: Bearer Token (`Authorization: Bearer <token>`) dạng JWT HS256 (hoặc token tương thích Bearer header; không trả `password_hash` trong bất kỳ response nào).
- **Mật khẩu**: Băm bằng BCrypt (`PASSWORD_BCRYPT`).
- **Phân quyền (`users.role`)**: `CUSTOMER` | `ADMIN`.

### Định dạng JSON Response chuẩn

**Thành công:**
```json
{
  "success": true,
  "message": "OK",
  "data": {},
  "meta": {
    "page": 1,
    "limit": 12,
    "total": 16,
    "total_pages": 2
  }
}
```
*(Trường `meta` chỉ có ở các endpoint phân trang).*

**Lỗi:**
```json
{
  "success": false,
  "message": "Mô tả lỗi",
  "errors": {
    "field": "Chi tiết lỗi validate"
  }
}
```
*(Trường `errors` tùy chọn khi có lỗi validation/field; không bao giờ trả stack trace hay chi tiết lỗi SQL ra JSON response ở production).*

### Mã trạng thái HTTP
- `200`: Thành công
- `201`: Tạo mới thành công
- `400`: Bad Request
- `401`: Chưa xác thực hoặc token/thông tin đăng nhập không hợp lệ
- `403`: Không có quyền truy cập (ví dụ không phải `ADMIN` hoặc không sở hữu tài nguyên)
- `404`: Không tìm thấy tài nguyên
- `409`: Xung đột dữ liệu (email đã tồn tại, trùng tên danh mục, trùng biến thể, không thể xóa do còn ràng buộc)
- `422`: Lỗi validation / tham số không hợp lệ
- `500`: Lỗi server nội bộ
- `503`: Lỗi kết nối Database

---

## 2. Endpoints

### 2.1 Health
- **`GET /api/health`** *(Public)*
  - `200`: `data: { "status": "ok", "database": "connected", "timestamp": "<ISO-8601>" }`, `message: "Service is healthy"`
  - `503`: `success: false, message: "Database connection failed"`

### 2.2 Auth
- **`POST /api/auth/register`** *(Public)*
  - Body: `{ "full_name": string (max 100), "email": string (max 150, email), "password": string (6..72), "phone"?: string|null (max 20) }`
  - `201`: `data: { "token": string, "token_type": "Bearer", "user": { id, full_name, email, phone, role, created_at } }`, `message: "Registration successful"`
  - `409`: Email đã tồn tại
  - `422`: Lỗi validation

- **`POST /api/auth/login`** *(Public)*
  - Body: `{ "email": string, "password": string }`
  - `200`: `data: { "token": string, "token_type": "Bearer", "user": { id, full_name, email, phone, role, created_at } }`, `message: "Login successful"`
  - `401`: Sai email hoặc mật khẩu
  - `422`: Lỗi validation

- **`GET /api/auth/me`** *(Bearer)*
  - `200`: `data: { id, full_name, email, phone, role, created_at }`

- **`PUT /api/auth/me`** *(Bearer)*
  - Body: `{ "full_name"?: string (max 100), "phone"?: string|null (max 20) }`
  - `200`: `data: { id, full_name, email, phone, role, created_at }`, `message: "Profile updated"`

- **`PUT /api/auth/change-password`** *(Bearer)*
  - Body: `{ "current_password": string, "new_password": string (6..72) }`
  - `200`: `data: null`, `message: "Password updated"` (hoặc thông báo thành công)
  - `401` / `422`: Sai mật khẩu hiện tại hoặc validation lỗi

### 2.3 Users *(ADMIN)*
- **`GET /api/users`**
  - Query: `page` (default 1), `limit` (default 20, max 100), `role` (`CUSTOMER` | `ADMIN`), `q` (tìm theo `full_name`, `email`, `phone`)
  - `200`: `data: [{ id, full_name, email, phone, role, created_at }]`, `meta: { page, limit, total, total_pages }`

- **`GET /api/users/{id}`**
  - `200`: `data: { id, full_name, email, phone, role, created_at }`
  - `404` / `422`

- **`PATCH /api/users/{id}/role`**
  - Body: `{ "role": "CUSTOMER" | "ADMIN" }`
  - `200`: `data: { id, full_name, email, phone, role, created_at }`

### 2.4 Categories
Hỗ trợ cấu trúc danh mục 2 cấp (`parent_id = null` là danh mục cha, `parent_id != null` là danh mục con trực tiếp của một danh mục cha).

- **`GET /api/categories`** *(Public)*
  - `200`: `data: [{ id, name, parent_id, active_product_count, total_product_count }]` (sắp xếp `id ASC`; `parent_id` là `int|null`. Đối với danh mục cha có danh mục con, `active_product_count` và `total_product_count` bao gồm cả sản phẩm trực thuộc danh mục cha lẫn các danh mục con trực tiếp của nó)

- **`GET /api/categories/{id}`** *(Public)*
  - `200`: `data: { id, name, parent_id }`

- **`POST /api/categories`** *(ADMIN)*
  - Body: `{ "name": string (max 100, unique), "parent_id"?: int|null (phải tồn tại trong categories.id và bản thân danh mục cha đó phải có parent_id = null) }`
  - `201`: `data: { id, name, parent_id }`, `message: "Category created"`
  - `409`: Trùng tên danh mục
  - `422`: Lỗi validation (`name` không hợp lệ, `parent_id` không tồn tại hoặc vượt quá 2 cấp)

- **`PUT /api/categories/{id}`** *(ADMIN)*
  - Body: `{ "name": string (max 100, unique), "parent_id"?: int|null }`
  - `200`: `data: { id, name, parent_id }`, `message: "Category updated"`
  - `409`: Trùng tên danh mục
  - `422`: Lỗi validation (`parent_id` tự trỏ chính nó, trỏ vào danh mục con, hoặc biến danh mục đang có con thành danh mục con)

- **`DELETE /api/categories/{id}`** *(ADMIN)*
  - `200`: `data: null`, `message: "Category deleted"`
  - `409`: Không thể xóa nếu danh mục còn sản phẩm hoặc còn danh mục con

### 2.5 Products
- **`GET /api/products`** *(Optional Auth — Admin xem được cả `active=0` qua `active=all|1|0`, khách chỉ thấy `active=1`)*
  - Query: `category_id` (nếu `category_id` là danh mục cha, trả về sản phẩm thuộc chính danh mục đó **và** thuộc các danh mục con trực tiếp có `parent_id = category_id`), `gender` (`MEN` | `WOMEN` | `UNISEX`), `q`, `min_price`, `max_price`, `in_stock` (`1` | `true`), `active` (`all` | `1` | `0`, chỉ ADMIN), `sort` (`newest` | `oldest` | `price_asc` | `price_desc` | `name_asc`), `page` (default 1), `limit` (default 12, max 100)
  - `200`: `data: [{ id, category_id, category_name, category_parent_id, name, description, gender, price, image_url, active, created_at, variants: [{ id, product_id, size, color, stock }] }]`, `meta: { page, limit, total, total_pages }`

- **`GET /api/products/{id}`** *(Optional Auth)*
  - `200`: `data: { id, category_id, category_name, category_parent_id, name, description, gender, price, image_url, active, created_at, variants: [...] }`
  - `404`: Không tìm thấy hoặc sản phẩm bị ẩn với người dùng thường

- **`POST /api/products`** *(ADMIN)*
  - Body: `{ category_id, name, description?, gender?, price, image_url?, active?, variants?: [{ size, color, stock }] }`
  - `201`: `data: { ...product, variants: [...] }`

- **`PUT /api/products/{id}`** *(ADMIN)*
  - Body: các trường cập nhật của sản phẩm
  - `200`: `data: { ...product, variants: [...] }`

- **`DELETE /api/products/{id}`** *(ADMIN)*
  - Query: `hard=true` để xóa cứng (nếu chưa có đơn hàng); mặc định ẩn (`active = 0`).
  - `200`: `data: null`

### 2.6 Product Variants
- **`GET /api/products/{productId}/variants`** *(Optional Auth)*
  - `200`: `data: [{ id, product_id, size, color, stock }]`

- **`POST /api/products/{productId}/variants`** *(ADMIN)*
  - Body: `{ "size": string (max 10), "color": string (max 30), "stock"?: int >= 0 }`
  - `201`: `data: { id, product_id, size, color, stock }`
  - `409`: Trùng `(product_id, size, color)`

- **`PUT /api/variants/{id}`** *(ADMIN)*
  - Body: `{ "size"?, "color"?, "stock"? }`
  - `200`: `data: { id, product_id, size, color, stock }`

- **`PATCH /api/variants/{id}/stock`** *(ADMIN)*
  - Body: `{ "stock": int >= 0 }` hoặc `{ "delta": int }` (trong DB transaction `SELECT ... FOR UPDATE`, không cho `stock < 0`)
  - `200`: `data: { id, product_id, size, color, stock }`

- **`DELETE /api/variants/{id}`** *(ADMIN)*
  - `200`: `data: null`
  - `409`: Không xóa nếu đã có `order_items` tham chiếu

### 2.7 Orders *(Bearer)*
Trạng thái hợp lệ (`orders.status`): `PENDING`, `CONFIRMED`, `SHIPPING`, `COMPLETED`, `CANCELLED`, `DELIVERY_FAILED`, `RETURN_REQUESTED`, `RETURNED`.

- **`POST /api/orders`**
  - Body: `{ "receiver_name": string, "receiver_phone": string, "shipping_address": string, "items": [{ "variant_id": int, "quantity": int > 0 }] }`
  - Chạy trong DB transaction, khóa `product_variants` theo `variant_id ASC` (`FOR UPDATE`), kiểm tra `active = 1` và `stock >= quantity`, trừ `stock`, lưu `unit_price` theo `products.price` hiện tại.
  - `201`: `data: { id, user_id, status, receiver_name, receiver_phone, shipping_address, created_at, total_amount, items: [...] }`

- **`GET /api/orders`**
  - Customer chỉ xem đơn của chính mình; Admin xem tất cả (lọc `status`, `user_id`, `q`, `page`, `limit`).
  - `200`: `data: [...]`, `meta: { page, limit, total, total_pages }`

- **`GET /api/orders/{id}`**
  - Customer chỉ xem đơn của mình; Admin xem mọi đơn.
  - `200`: `data: { id, user_id, status, receiver_name, receiver_phone, shipping_address, created_at, total_amount, items: [...] }`

- **`PATCH /api/orders/{id}/status`**
  - Body: `{ "status": string }`
  - Customer transitions: `PENDING -> CANCELLED`, `COMPLETED -> RETURN_REQUESTED`
  - Admin transitions: `PENDING -> CONFIRMED | CANCELLED`, `CONFIRMED -> SHIPPING | CANCELLED`, `SHIPPING -> COMPLETED | DELIVERY_FAILED`, `DELIVERY_FAILED -> SHIPPING | CANCELLED`, `RETURN_REQUESTED -> RETURNED | COMPLETED`
  - Khi chuyển sang `CANCELLED` hoặc `RETURNED`, hoàn lại `product_variants.stock` trong transaction (`FOR UPDATE`).
  - `200`: `data: { ...order }`

- **`POST /api/orders/{id}/cancel`**
  - Tương đương `PATCH /api/orders/{id}/status` với `status = "CANCELLED"`.

- **`POST /api/orders/{id}/return-request`**
  - Tương đương `PATCH /api/orders/{id}/status` với `status = "RETURN_REQUESTED"`.

### 2.8 Admin Dashboard *(ADMIN)*
- **`GET /api/admin/stats`**
  - `200`: `data: { total_users, total_categories, active_products, total_orders, completed_revenue, orders_by_status, low_stock_variants }`
