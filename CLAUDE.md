# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

A clothing store e-commerce application with:
- **Backend**: Spring Boot 4.2.0 (Java 25, Maven)
- **Frontend**: React 19 + Vite + Oxlint
- **Database**: MySQL 8.0.16+

## Repository Structure

```
DeTaiThucTap/
├── clothingStore/          # Spring Boot backend
│   ├── src/main/java/...   # Java source code
│   ├── src/main/resources/application.properties
│   ├── src/test/...        # Tests
│   ├── pom.xml             # Maven config
│   └── mvnw / mvnw.cmd     # Maven wrapper
├── frontend/               # React + Vite frontend
│   ├── src/                # React source
│   ├── package.json
│   ├── vite.config.js
│   └── .oxlintrc.json
├── database/
│   └── clothing_store.sql  # MySQL schema + seed data
└── .idea/                  # IntelliJ IDEA config
```

## Backend Development

### Build & Run

```bash
cd clothingStore
./mvnw spring-boot:run          # Run dev server (with devtools hot reload)
./mvnw clean compile            # Compile only
./mvnw clean package            # Build JAR
./mvnw test                     # Run tests
./mvnw clean verify             # Full build + tests
```

### Key Dependencies (pom.xml)
- `spring-boot-starter-data-jpa` — JPA/Hibernate
- `spring-boot-starter-validation` — Bean Validation
- `spring-boot-starter-webmvc` — Spring MVC (web layer)
- `mysql-connector-j` — MySQL driver
- `lombok` — Boilerplate reduction
- `spring-boot-devtools` — Hot reload (runtime)

### Configuration
- `src/main/resources/application.properties` — Currently only sets `spring.application.name`
- Database config not yet added (needs datasource URL, username, password, JPA/Hibernate properties)

### Testing
```bash
./mvnw test                                    # All tests
./mvnw test -Dtest=ClothingStoreApplicationTests  # Single test class
```

## Frontend Development

### Commands (from `frontend/`)

```bash
npm run dev       # Start Vite dev server (HMR)
npm run build     # Production build to dist/
npm run lint      # Run Oxlint
npm run preview   # Preview production build
```

### Tech Stack
- React 19.3.1
- Vite 8.4.0 with `@vitejs/plugin-react`
- Oxlint 1.94.0 for linting (configured in `.oxlintrc.json`)
- ES modules (`"type": "module"` in package.json)

### Project Structure
```
frontend/src/
├── main.jsx      # Entry point
├── App.jsx       # Root component (currently template boilerplate)
├── App.css       # Component styles
├── index.css     # Global styles
└── assets/       # Static assets
```

## Database

### Schema (`database/clothing_store.sql`)

Tables:
- **users** — id, full_name, email, password_hash (BCrypt), phone, role (CUSTOMER/ADMIN)
- **categories** — id, name
- **products** — id, category_id, name, description, gender (MEN/WOMEN/UNISEX), price (VND), image_url, active
- **product_variants** — id, product_id, size, color, stock (unique per product+size+color)
- **orders** — id, user_id, status (PENDING/CONFIRMED/SHIPPING/COMPLETED/CANCELLED/DELIVERY_FAILED/RETURN_REQUESTED/RETURNED), receiver info, shipping_address
- **order_items** — id, order_id, variant_id, quantity, unit_price (price at purchase time)

### Seed Data
Includes 5 categories, 16 products, and variants with stock levels.

### Setup
```bash
mysql -u root -p < database/clothing_store.sql
```

## Development Notes

### Backend - Missing Implementation
The backend currently only has the Spring Boot application entry point. You'll need to implement:
- Entity classes (User, Category, Product, ProductVariant, Order, OrderItem)
- JPA Repositories
- Services
- Controllers (REST API)
- Security (JWT authentication, BCrypt password encoding)
- Database configuration in `application.properties`

### Frontend - Template State
The frontend is a fresh Vite + React template. You'll need to:
- Replace `App.jsx` with actual store UI
- Add routing (React Router)
- Add state management (Context API, Zustand, or Redux)
- Create API service layer to communicate with backend
- Build components: product listing, cart, checkout, user auth, admin panel

### CORS
When developing locally, backend runs on port 8080 (default) and frontend on port 5173 (Vite default). Configure CORS in Spring Boot to allow frontend origin.

## Common Tasks

### Add a new entity (backend)
1. Create entity class in `src/main/java/com/store/clothingStore/entity/`
2. Create repository interface extending `JpaRepository`
3. Create service class with `@Service`
4. Create controller with `@RestController` and `@RequestMapping`

### Add a new page (frontend)
1. Create component in `src/components/` or `src/pages/`
2. Add route in `App.jsx` (after adding React Router)
3. Style with CSS modules or plain CSS

### Run full stack locally
```bash
# Terminal 1: Backend
cd clothingStore && ./mvnw spring-boot:run

# Terminal 2: Frontend
cd frontend && npm run dev
```

### Database migration
For schema changes, either:
- Update `clothing_store.sql` and re-run (dev only)
- Use Flyway/Liquibase (recommended for production)

## Quy tắc giao việc

### Phân vai
- **Claude (quản lý):** phân tích yêu cầu, chia việc, chốt API trước khi giao, kiểm tra kết quả. Không tự viết code thay agy/Codex.
- **agy (frontend):** chỉ làm trong `frontend/`. Gọi bằng lệnh terminal `agy -p "..."`, không dùng Agent/subagent của Claude Code để thay agy.
- **Codex (backend, Spring Boot):** chỉ làm trong `backend/` và `database/`. Gọi qua subagent `codex:codex-rescue` của plugin Codex.

### Quy trình
1. Việc đụng cả frontend và backend: Claude chốt trước endpoint, method, dữ liệu gửi lên, JSON trả về, mã lỗi và yêu cầu đăng nhập/phân quyền, rồi ghi nguyên nội dung đó vào prompt của cả hai bên.
2. Với đăng nhập, phân quyền, đặt hàng, tồn kho, database: Claude trình bày kế hoạch và chờ người dùng đồng ý trước khi giao Codex, sau đó review kỹ.
3. Làm lần lượt: Codex làm backend trước, Claude kiểm tra đạt rồi mới giao agy làm frontend.
4. agy và Codex không thấy cuộc trò chuyện này: prompt phải ghi rõ file, yêu cầu, tiêu chí hoàn thành, thư mục được phép sửa và các quy tắc ở mục An toàn.
5. Trước mỗi lần giao: chạy `git status --untracked-files=all`. Project phải có Git và một commit làm mốc. Nếu chưa có Git hoặc còn thay đổi chưa commit, hỏi người dùng trước. Không tự xóa hay hoàn tác thay đổi.
6. Sau mỗi lần giao:
   - Kiểm tra lỗi trả về (với agy, đọc cả stderr).
   - Xem `git status --untracked-files=all`, `git diff HEAD` và đọc các file mới.
   - Báo ngay nếu có file bị sửa ngoài phạm vi.
7. Kiểm tra backend: chạy `./mvnw test` (Windows: `.\mvnw.cmd test`) trong `backend/`. Báo rõ nếu test không chạy được hoặc chưa có test cho phần vừa làm.
8. Kiểm tra frontend: chạy `npm run lint` và `npm run build` trong `frontend/`.
9. Nếu kết quả chưa đạt: gửi lại đúng bên đó kèm lỗi cụ thể, tối đa 2 lần. Vẫn lỗi thì dừng và báo người dùng. Nếu công cụ không chạy được hoặc sửa file ngoài phạm vi thì dừng và báo ngay.
10. Nếu cần đổi API đã chốt: dừng lại, cập nhật cho cả hai bên rồi mới làm tiếp. Nếu thuộc phần ở bước 2, phải được người dùng đồng ý lại.
11. Cuối cùng: Claude kiểm tra frontend gọi API có khớp backend không, rồi báo ai làm gì, kết quả kiểm tra và phần nào chưa test.

### An toàn
- Không dùng `--dangerously-skip-permissions`.
- Không gửi mật khẩu, API key hay dữ liệu nhạy cảm cho agy hoặc Codex.
- Mật khẩu và key để trong biến môi trường, không ghi thẳng vào code hay file cấu hình.
- Không giao agy hoặc Codex đọc hay sửa `.env` và bất kỳ file nào chứa mật khẩu, key.
- Không commit file chứa bí mật; thêm chúng vào `.gitignore`.
- Không chạy lệnh xóa database hoặc xóa dữ liệu (`DROP`, `TRUNCATE`, `DELETE`) trên database đang dùng khi chưa được người dùng đồng ý.
- Không tự commit hay push khi người dùng chưa yêu cầu.