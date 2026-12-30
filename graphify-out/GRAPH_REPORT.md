# Graph Report - DeTai  (2026-12-30)

## Corpus Check
- 109 files · ~30,407 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 21 file(s) not represented in the graph (top: (none) 18, .example 1, .xml 1)

## Summary
- 530 nodes · 839 edges · 44 communities (21 shown, 23 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 25 edges (avg confidence: 0.93)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `571b7fe6`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Illuminate\Http\Request
- Frontend Catalog Components
- Frontend Package Dependencies
- Architecture Docs & Specs
- User
- composer.json
- OrderController.php
- Illuminate\Database\Schema\Blueprint
- backend/package.json
- Public Icon Sprite
- Oxlint Configuration
- Hero Isometric Graphic
- Favicon Vector Asset
- Vite Logo Asset
- React Logo Asset
- ApiContractTest
- 2. Endpoints
- UserFactory.php
- bootstrap/app.php
- AppServiceProvider
- Task backend-03: Triển khai Orders, Admin Stats & hoàn thiện Product/Variant
- ExampleTest
- Task backend-05: Sửa lỗi Feature Test và chạy `artisan test` từ thư mục `backend/`
- Controller.php
- client.js
- Task backend-06: Thêm ghi chú tiếng Việt ngắn gọn cho mỗi hàm trong Backend
- Task backend-07: Hỗ trợ danh mục cha–con (`parent_id`) và cập nhật 28 danh mục con + 16 sản phẩm mẫu
- TestCase
- ProductController.php
- apiGet
- Task backend-02: Triển khai Auth, Users, Categories, Products & Variants API

## God Nodes (most connected - your core abstractions)
1. `HomePage()` - 15 edges
2. `react` - 11 edges
3. `ApiResponse` - 11 edges
4. `User` - 11 edges
5. `OrderController` - 10 edges
6. `ProductController` - 10 edges
7. `JwtService` - 10 edges
8. `scripts` - 9 edges
9. `apiGet()` - 8 edges
10. `AuthController` - 8 edges

## Surprising Connections (you probably didn't know these)
- `4. Kiểm tra bắt buộc` --references--> `OrderController`  [INFERRED]
  tasks/backend-04.md → backend/app/Http/Controllers/Api/OrderController.php
- `4. Kiểm tra bắt buộc` --references--> `ProductController`  [INFERRED]
  tasks/backend-04.md → backend/app/Http/Controllers/Api/ProductController.php
- `1. Mục tiêu` --references--> `HealthController`  [INFERRED]
  tasks/backend-01.md → backend/app/Http/Controllers/Api/HealthController.php
- `1. Mục tiêu` --references--> `AdminMiddleware`  [INFERRED]
  tasks/backend-01.md → backend/app/Http/Middleware/AdminMiddleware.php
- `1. Mục tiêu` --references--> `JwtAuthMiddleware`  [INFERRED]
  tasks/backend-01.md → backend/app/Http/Middleware/JwtAuthMiddleware.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Clothing Store Full-Stack Architecture** — agents_clothing_store, agents_frontend_stack, agents_backend_stack, agents_mysql_schema [EXTRACTED 1.00]

## Communities (44 total, 23 thin omitted)

### Community 0 - "Illuminate\Http\Request"
Cohesion: 0.06
Nodes (18): AdminController, AuthController, CategoryController, HealthController, OrderController, ProductController, {closure#2}(), UserController (+10 more)

### Community 1 - "Frontend Catalog Components"
Cohesion: 0.09
Nodes (28): App(), CatalogToolbar(), CategoryTabs(), FilterControls(), ProductCard(), ProductGrid(), ProductModal(), ProductSkeleton() (+20 more)

### Community 2 - "Frontend Package Dependencies"
Cohesion: 0.07
Nodes (32): dependencies, bootstrap@^5.3.9, react@^19.3.1, react-dom@^19.3.1, devDependencies, oxlint@^1.97.0, @types/react@^19.3.3, @types/react-dom@^19.3.0 (+24 more)

### Community 3 - "Architecture Docs & Specs"
Cohesion: 0.07
Nodes (17): Backend Stack (Pure PHP >= 8.0, PDO, JWT HS256), Clothing Store (DeTai), Frontend Stack (React 19, Vite 8, oxlint), MySQL 8.0 Database (clothing_store), Admin Stats API (/api/admin/stats), Auth API (/api/auth/*), Categories API (/api/categories/*), Orders API & State Machine (/api/orders/*) (+9 more)

### Community 6 - "composer.json"
Cohesion: 0.04
Nodes (48): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+40 more)

### Community 7 - "OrderController.php"
Cohesion: 0.11
Nodes (9): {closure#4}(), Category, Order, OrderItem, Product, ProductVariant, 2. File / Thư mục được phép sửa, 3. Lưu ý thực hiện (+1 more)

### Community 8 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.10
Nodes (15): SyncSubcategories, {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}() (+7 more)

### Community 9 - "backend/package.json"
Cohesion: 0.11
Nodes (20): devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, tailwindcss@^4.0.0, @tailwindcss/vite@^4.0.0, vite@^8.0.0, vite, optionalDependencies (+12 more)

### Community 10 - "Public Icon Sprite"
Cohesion: 0.29
Nodes (6): bluesky-icon, discord-icon, documentation-icon, github-icon, social-icon, x-icon

### Community 11 - "Oxlint Configuration"
Cohesion: 0.33
Nodes (5): plugins, rules, react/only-export-components, react/rules-of-hooks, $schema

### Community 12 - "Hero Isometric Graphic"
Cohesion: 0.83
Nodes (3): Dashed Alignment Guides, Lower Purple Gradient Slab, Upper Wireframe Slab

### Community 16 - "ApiContractTest"
Cohesion: 0.19
Nodes (6): ApiContractTest, 1. Mục tiêu, 2. File / Thư mục được phép sửa, 3. Yêu cầu Feature Test (`ApiContractTest.php`), 4. Kiểm tra bắt buộc, Task backend-04: Viết Feature Tests và kiểm tra toàn bộ API Laravel

### Community 17 - "2. Endpoints"
Cohesion: 0.14
Nodes (13): 1. Quy ước chung, 2.1 Health, 2.2 Auth, 2.3 Users *(ADMIN)*, 2.4 Categories, 2.5 Products, 2.6 Product Variants, 2.7 Orders *(Bearer)* (+5 more)

### Community 19 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 22 - "Task backend-03: Triển khai Orders, Admin Stats & hoàn thiện Product/Variant"
Cohesion: 0.40
Nodes (4): 1. Mục tiêu, 2. Chi tiết triển khai (chỉ sửa trong `backend/`), 3. Kiểm tra, Task backend-03: Triển khai Orders, Admin Stats & hoàn thiện Product/Variant

### Community 25 - "Task backend-05: Sửa lỗi Feature Test và chạy `artisan test` từ thư mục `backend/`"
Cohesion: 0.50
Nodes (3): 1. Mục tiêu, 2. Lưu ý thực hiện, Task backend-05: Sửa lỗi Feature Test và chạy `artisan test` từ thư mục `backend/`

### Community 36 - "client.js"
Cohesion: 0.36
Nodes (6): API_BASE, formatPriceVND(), GENDER_LABELS, CategoryArtwork(), ProductCard(), ProductModal()

### Community 37 - "Task backend-06: Thêm ghi chú tiếng Việt ngắn gọn cho mỗi hàm trong Backend"
Cohesion: 0.33
Nodes (5): 1. Mục tiêu, 2. File / Thư mục được phép sửa, 3. Yêu cầu thực hiện, 4. Tiêu chí hoàn thành, Task backend-06: Thêm ghi chú tiếng Việt ngắn gọn cho mỗi hàm trong Backend

### Community 39 - "Task backend-07: Hỗ trợ danh mục cha–con (`parent_id`) và cập nhật 28 danh mục con + 16 sản phẩm mẫu"
Cohesion: 0.25
Nodes (7): 1. Mục tiêu, 2. File / Thư mục được phép sửa, 3. Hợp đồng API phải tuân thủ (`docs/api-contract.md`), 4. Yêu cầu dữ liệu (`backend/database.sql` & lệnh `app:sync-subcategories`), 5. Yêu cầu kỹ thuật & Bảo mật, 6. Tiêu chí hoàn thành, Task backend-07: Hỗ trợ danh mục cha–con (`parent_id`) và cập nhật 28 danh mục con + 16 sản phẩm mẫu

### Community 42 - "apiGet"
Cohesion: 0.35
Nodes (7): getCategories(), checkHealth(), API_BASE, apiGet(), getProductById(), getProducts(), useHealthCheck()

### Community 43 - "Task backend-02: Triển khai Auth, Users, Categories, Products & Variants API"
Cohesion: 0.50
Nodes (3): 1. Mục tiêu, 2. File / Thư mục được phép sửa, Task backend-02: Triển khai Auth, Users, Categories, Products & Variants API

## Knowledge Gaps
- **19 isolated node(s):** `MySQL 8.0 Database (clothing_store)`, `Admin Stats API (/api/admin/stats)`, `Auth API (/api/auth/*)`, `Categories API (/api/categories/*)`, `Products & Variants API (/api/products/*, /api/variants/*)` (+14 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 195 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **23 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `react` connect `Frontend Catalog Components` to `Frontend Package Dependencies`, `client.js`, `apiGet`?**
  _High betweenness centrality (0.036) - this node is a cross-community bridge._
- **What connects `MySQL 8.0 Database (clothing_store)`, `Admin Stats API (/api/admin/stats)`, `Auth API (/api/auth/*)` to the rest of the system?**
  _19 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.06317954745812518 - nodes in this community are weakly interconnected._
- **Why does `@vitejs/plugin-react` connect `Frontend Package Dependencies` to `backend/package.json`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `Frontend Catalog Components` be split into smaller, more focused modules?**
  _Cohesion score 0.08928571428571429 - nodes in this community are weakly interconnected._
- **Why does `ApiResponse` connect `Illuminate\Http\Request` to `OrderController.php`?**
  _High betweenness centrality (0.016) - this node is a cross-community bridge._
- **Should `Frontend Package Dependencies` be split into smaller, more focused modules?**
  _Cohesion score 0.06612685560053981 - nodes in this community are weakly interconnected._