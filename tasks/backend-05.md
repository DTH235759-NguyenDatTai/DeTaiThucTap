# Task backend-05: Sửa lỗi Feature Test và chạy `artisan test` từ thư mục `backend/`

## 1. Mục tiêu
Sửa lỗi cú pháp ở `backend/tests/Feature/ApiContractTest.php` dòng 57 (`Unclosed '[' does not match ')'`) và chạy `Set-Location D:\Code\DeTai\backend; C:\xampp\php\php.exe artisan test` cho đến khi toàn bộ test pass (nếu test phát hiện lỗi trong controller/model/route nào ở `backend/`, sửa luôn trong `backend/`).

## 2. Lưu ý thực hiện
- Chỉ sửa trong `backend/`.
- Chạy `artisan test` từ thư mục `D:\Code\DeTai\backend` (không chạy từ root `D:\Code\DeTai` vì PHPUnit tìm `vendor/phpunit/phpunit/phpunit` tương đối theo thư mục hiện tại).
- Báo cáo kết quả cuối cùng của `artisan test`.
