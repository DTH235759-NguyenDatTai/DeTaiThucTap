# Task backend-07: Hỗ trợ danh mục cha–con (`parent_id`) và cập nhật 28 danh mục con + 16 sản phẩm mẫu

## 1. Mục tiêu
Nâng cấp hệ thống danh mục từ 1 cấp sang 2 cấp (`parent_id` tự tham chiếu trong `categories`), bổ sung 28 danh mục con theo yêu cầu, cập nhật 16 sản phẩm mẫu trong `backend/database.sql` về đúng danh mục con tương ứng, đồng thời cập nhật API Laravel và bộ test theo đúng `docs/api-contract.md`.

## 2. File / Thư mục được phép sửa
Chỉ sửa hoặc thêm file trong `backend/`:
- `backend/database.sql`
- `backend/app/Models/Category.php`
- `backend/app/Http/Controllers/Api/CategoryController.php`
- `backend/app/Http/Controllers/Api/ProductController.php`
- `backend/app/Console/Commands/SyncSubcategories.php` (tạo mới lệnh Artisan idempotent để đồng bộ vào MySQL đang chạy nếu cần)
- `backend/tests/Feature/ApiContractTest.php`

Tuyệt đối không sửa file trong `frontend/`, `docs/`, `tasks/` và không đọc, in ra hay gửi nội dung `backend/.env`.

## 3. Hợp đồng API phải tuân thủ (`docs/api-contract.md`)
- **`GET /api/categories`** *(Public)*:
  - `200`: `data: [{ id, name, parent_id, active_product_count, total_product_count }]`, sắp xếp `id ASC`.
  - `parent_id` là `int|null` (`null` cho danh mục cha).
  - Với danh mục cha (`parent_id === null`), `active_product_count` và `total_product_count` phải bao gồm cả sản phẩm gắn trực tiếp vào danh mục cha lẫn sản phẩm thuộc các danh mục con trực tiếp (`parent_id = parent.id`), không đếm trùng.
- **`GET /api/categories/{id}`** *(Public)*:
  - `200`: `data: { id, name, parent_id }`
- **`POST /api/categories`** *(ADMIN)*:
  - Body: `{ "name": string (max 100, unique), "parent_id"?: int|null }`
  - `parent_id` nếu khác `null` phải tồn tại trong `categories.id` và danh mục cha được chọn phải là danh mục gốc (`parent_id === null`, tối đa 2 cấp). Vi phạm trả `422`. Trùng tên trả `409`.
  - `201`: `data: { id, name, parent_id }`, `message: "Category created"`
- **`PUT /api/categories/{id}`** *(ADMIN)*:
  - Body: `{ "name": string (max 100, unique), "parent_id"?: int|null }`
  - Không cho phép tự trỏ chính mình (`parent_id == id`), không cho trỏ vào danh mục con, và không cho gán `parent_id != null` nếu danh mục hiện tại đang có danh mục con (trả `422`). Trùng tên khác `id` trả `409`.
  - `200`: `data: { id, name, parent_id }`, `message: "Category updated"`
- **`DELETE /api/categories/{id}`** *(ADMIN)*:
  - Trả `409` nếu danh mục còn sản phẩm **hoặc** còn danh mục con (`parent_id = id`).
  - `200`: `data: null`, `message: "Category deleted"`
- **`GET /api/products`** & **`GET /api/products/{id}`**:
  - Mỗi sản phẩm trả về có thêm `category_parent_id` (`int|null`, lấy từ `category.parent_id`) bên cạnh `category_id` và `category_name`.
  - `GET /api/products?category_id={id}`: lọc các sản phẩm có `category_id = {id}` **hoặc** thuộc các danh mục con trực tiếp có `parent_id = {id}`.

## 4. Yêu cầu dữ liệu (`backend/database.sql` & lệnh `app:sync-subcategories`)
1. Bảng `categories`:
   - Thêm cột `parent_id bigint DEFAULT NULL`, index `KEY parent_id (parent_id)`, và `CONSTRAINT categories_ibfk_1 FOREIGN KEY (parent_id) REFERENCES categories (id)`.
   - Giữ 5 danh mục cha:
     - `1`: `'Áo'` (`parent_id = NULL`)
     - `2`: `'Quần'` (`parent_id = NULL`)
     - `3`: `'Váy'` (`parent_id = NULL`)
     - `4`: `'Giày'` (`parent_id = NULL`)
     - `5`: `'Phụ kiện'` (`parent_id = NULL`)
   - Thêm 28 danh mục con (`id` từ `6` đến `33`, `AUTO_INCREMENT=34`):
     - Cha `1` (`Áo`): `(6,'Áo thun',1)`, `(7,'Áo polo',1)`, `(8,'Áo sơ mi',1)`, `(9,'Áo khoác',1)`, `(10,'Áo ba lỗ',1)`, `(11,'Áo hoodie',1)`
     - Cha `2` (`Quần`): `(12,'Quần jean',2)`, `(13,'Quần âu',2)`, `(14,'Quần short',2)`, `(15,'Quần kaki',2)`, `(16,'Quần nỉ',2)`
     - Cha `3` (`Váy`): `(17,'Váy ngắn',3)`, `(18,'Váy dài',3)`, `(19,'Đầm',3)`
     - Cha `4` (`Giày`): `(20,'Giày thể thao',4)`, `(21,'Giày da',4)`, `(22,'Sandal',4)`, `(23,'Giày cao gót',4)`, `(24,'Giày búp bê',4)`, `(25,'Sandal cao gót',4)`, `(26,'Giày đế xuồng',4)`, `(27,'Boot nữ',4)`, `(28,'Giày Crocs',4)`, `(29,'Dép',4)`
     - Cha `5` (`Phụ kiện`): `(30,'Thắt lưng',5)`, `(31,'Nón',5)`, `(32,'Túi xách',5)`, `(33,'Charm Crocs',5)`
2. Cập nhật `category_id` của 16 sản phẩm mẫu trong `backend/database.sql` về đúng danh mục con tương ứng:
   - ID `1` (`Áo thun basic`) -> `6` (`Áo thun`)
   - ID `2` (`Áo sơ mi tay dài`) -> `8` (`Áo sơ mi`)
   - ID `3` (`Áo hoodie nỉ`) -> `11` (`Áo hoodie`)
   - ID `4` (`Quần jean ống suông`) -> `12` (`Quần jean`)
   - ID `5` (`Quần short kaki`) -> `14` (`Quần short`)
   - ID `6` (`Quần tây công sở`) -> `13` (`Quần âu`)
   - ID `7` (`Váy hoa nhí`) -> `18` (`Váy dài`)
   - ID `8` (`Chân váy chữ A`) -> `17` (`Váy ngắn`)
   - ID `9` (`Đầm suông công sở`) -> `19` (`Đầm`)
   - ID `10` (`Giày sneaker trắng`) -> `20` (`Giày thể thao`)
   - ID `11` (`Giày lười da`) -> `21` (`Giày da`)
   - ID `12` (`Dép sandal quai ngang`) -> `22` (`Sandal`)
   - ID `13` (`Nón lưỡi trai`) -> `31` (`Nón`)
   - ID `14` (`Thắt lưng da`) -> `30` (`Thắt lưng`)
   - ID `15` (`Túi tote vải`) -> `32` (`Túi xách`)
   - ID `16` (`Áo kiểu nữ tay phồng`) -> `8` (`Áo sơ mi`)
3. Tạo Artisan command `app:sync-subcategories` (`backend/app/Console/Commands/SyncSubcategories.php`):
   - Viết theo kiểu idempotent: kiểm tra nếu cột `parent_id` chưa tồn tại trên `categories` thì thêm cột + khóa ngoại; sau đó trong `DB::transaction()` chèn/cập nhật 5 danh mục cha + 28 danh mục con theo `name` (tra cứu ID thực tế theo `name` để an toàn kể cả khi auto-increment lệch), và cập nhật `category_id` cho 16 sản phẩm mẫu (chỉ cập nhật khi sản phẩm khớp `name` và đang trỏ vào danh mục cha gốc).
   - Bắt lỗi kết nối DB gọn gàng (không in thông tin nhạy cảm).

## 5. Yêu cầu kỹ thuật & Bảo mật
- Dùng `apply_patch` để tạo/sửa file sạch sẽ, tránh viết nội dung file lớn qua PowerShell.
- Dùng `declare(strict_types=1);` cho mọi file PHP mới/sửa, giữ ghi chú tiếng Việt ngắn gọn trên các hàm mới/sửa.
- Truy vấn tham số hóa qua Eloquent / Query Builder, kiểm tra input bằng `Validator`, kiểm tra phân quyền `ADMIN` giữ nguyên.
- Không trả `password_hash`, stack trace hay chi tiết lỗi SQL trong JSON response.
- Không tự ý sửa `docs/api-contract.md`; nếu thấy hợp đồng sai thì báo lại trong báo cáo.

## 6. Tiêu chí hoàn thành
- Chạy từ `D:\Code\DeTai\backend`:
  - `C:\xampp\php\php.exe artisan route:list --path=api`
  - `C:\xampp\php\php.exe artisan test` (pass 100%, bao gồm test mới cho danh mục cha–con, đếm sản phẩm cha gồm con, lọc sản phẩm theo danh mục cha, validation 2 cấp và chặn xóa cha còn con).
  - Thử chạy `C:\xampp\php\php.exe artisan app:sync-subcategories` (nếu MySQL đang chạy và kết nối được thì áp dụng luôn, nếu không kết nối được trong sandbox thì báo rõ trong báo cáo).
- Báo cáo cuối ngắn gọn gồm: danh sách file đã sửa/tạo, kết quả các lệnh kiểm tra và trạng thái đồng bộ DB.
