# Task backend-06: Thêm ghi chú tiếng Việt ngắn gọn cho mỗi hàm trong Backend

## 1. Mục tiêu
Bổ sung comment tiếng Việt ngắn gọn (`// ...` hoặc `/** ... */`) ngay phía trên **tất cả các hàm / phương thức** trong thư mục `backend/app/` để giải thích chức năng của từng hàm.

## 2. File / Thư mục được phép sửa
- Chỉ sửa các file PHP trong `backend/app/`:
  - `backend/app/Http/Controllers/Controller.php`
  - `backend/app/Http/Controllers/Api/AdminController.php`
  - `backend/app/Http/Controllers/Api/AuthController.php`
  - `backend/app/Http/Controllers/Api/CategoryController.php`
  - `backend/app/Http/Controllers/Api/HealthController.php`
  - `backend/app/Http/Controllers/Api/OrderController.php`
  - `backend/app/Http/Controllers/Api/ProductController.php`
  - `backend/app/Http/Controllers/Api/UserController.php`
  - `backend/app/Http/Controllers/Api/VariantController.php`
  - `backend/app/Http/Middleware/AdminMiddleware.php`
  - `backend/app/Http/Middleware/JwtAuthMiddleware.php`
  - `backend/app/Http/Middleware/OptionalJwtAuthMiddleware.php`
  - `backend/app/Models/Category.php`
  - `backend/app/Models/Order.php`
  - `backend/app/Models/OrderItem.php`
  - `backend/app/Models/Product.php`
  - `backend/app/Models/ProductVariant.php`
  - `backend/app/Models/User.php`
  - `backend/app/Providers/AppServiceProvider.php`
  - `backend/app/Services/JwtService.php`
  - `backend/app/Support/ApiResponse.php`
- Tuyệt đối không sửa file trong `frontend/`, `docs/`, `tasks/` hay đọc/in `backend/.env`.

## 3. Yêu cầu thực hiện
- Nếu file PHP nào đang viết dồn trên một dòng, hãy tách dòng rõ ràng theo chuẩn PSR-12 trước khi chèn ghi chú để không làm hỏng cú pháp PHP.
- Thêm ghi chú tiếng Việt ngắn gọn (1 dòng `// ...` hoặc docblock `/** ... */`) ngay phía trên mỗi phương thức (`public`/`protected`/`private function ...`), mô tả đúng chức năng thực tế của hàm đó.
- Giữ nguyên toàn bộ logic nghiệp vụ, truy vấn tham số hóa, kiểm tra input, băm mật khẩu, kiểm tra quyền từng endpoint, `declare(strict_types=1);` và hợp đồng API (`docs/api-contract.md`); không để lộ `password_hash`, stack trace hay chi tiết lỗi SQL trong response.
- Nếu phát hiện điều gì không khớp hợp đồng API, báo lại trong báo cáo, không tự ý đổi hợp đồng.

## 4. Tiêu chí hoàn thành
- Chạy từ `D:\Code\DeTai\backend`:
  - `C:\xampp\php\php.exe artisan route:list --path=api` (không lỗi cú pháp, đủ routes).
  - `C:\xampp\php\php.exe artisan test` (pass 100%).
- Trả về báo cáo ngắn gọn gồm danh sách file đã sửa và kết quả chạy thử.
