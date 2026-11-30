-- Database cửa hàng quần áo (MySQL 8.0.16+)
CREATE DATABASE IF NOT EXISTS clothing_store CHARACTER SET utf8mb4;
USE clothing_store;
SET NAMES utf8mb4;

CREATE TABLE users (
    id            BIGINT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,          -- chỉ lưu mật khẩu đã mã hóa (BCrypt)
    phone         VARCHAR(20),
    role          VARCHAR(20)  NOT NULL DEFAULT 'CUSTOMER',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (role IN ('CUSTOMER', 'ADMIN'))
);

CREATE TABLE categories (
    id   BIGINT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE products (
    id          BIGINT AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT        NOT NULL,
    name        VARCHAR(200)  NOT NULL,
    description TEXT,
    gender      VARCHAR(10)   NOT NULL DEFAULT 'UNISEX',  -- nam, nữ, cả hai
    price       DECIMAL(12,0) NOT NULL,           -- VND
    image_url   VARCHAR(500),
    active      BOOLEAN       NOT NULL DEFAULT TRUE,  -- ngừng bán thì tắt, không xóa
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    CHECK (price >= 0),
    CHECK (gender IN ('MEN', 'WOMEN', 'UNISEX'))
);

-- Mỗi size + màu của một sản phẩm có tồn kho riêng
CREATE TABLE product_variants (categories
    id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT      NOT NULL,
    size       VARCHAR(10) NOT NULL,
    color      VARCHAR(30) NOT NULL,
    stock      INT         NOT NULL DEFAULT 0,
    UNIQUE (product_id, size, color),
    FOREIGN KEY (product_id) REFERENCES products(id),
    CHECK (stock >= 0)
);

CREATE TABLE orders (
    id               BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id          BIGINT       NOT NULL,
    status           VARCHAR(20)  NOT NULL DEFAULT 'PENDING',
    receiver_name    VARCHAR(100) NOT NULL,
    receiver_phone   VARCHAR(20)  NOT NULL,
    shipping_address VARCHAR(300) NOT NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    CHECK (status IN ('PENDING', 'CONFIRMED', 'SHIPPING', 'COMPLETED', 'CANCELLED', 'DELIVERY_FAILED', 'RETURN_REQUESTED', 'RETURNED'))
);

CREATE TABLE order_items (
    id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id   BIGINT        NOT NULL,
    variant_id BIGINT        NOT NULL,
    quantity   INT           NOT NULL,
    unit_price DECIMAL(12,0) NOT NULL,            -- giá lúc mua
    UNIQUE (order_id, variant_id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (variant_id) REFERENCES product_variants(id),
    CHECK (quantity > 0),
    CHECK (unit_price >= 0)
);

-- Dữ liệu mẫu
INSERT INTO categories (id, name) VALUES
    (1, 'Áo'), (2, 'Quần'), (3, 'Váy'), (4, 'Giày'), (5, 'Phụ kiện');

INSERT INTO products (id, category_id, name, description, price, gender) VALUES
    (1,  1, 'Áo thun basic',        'Vải cotton, cổ tròn, dễ phối đồ',            150000, 'UNISEX'),
    (2,  1, 'Áo sơ mi tay dài',     'Vải cotton pha, phù hợp đi làm',             280000, 'MEN'),
    (3,  1, 'Áo hoodie nỉ',         'Nỉ bông dày, có mũ và túi trước',            350000, 'UNISEX'),
    (4,  2, 'Quần jean ống suông',  'Vải denim, lưng vừa, ống suông',             390000, 'UNISEX'),
    (5,  2, 'Quần short kaki',      'Vải kaki, thoáng mát, mặc hằng ngày',        220000, 'MEN'),
    (6,  2, 'Quần tây công sở',     'Vải ít nhăn, dáng đứng',                     360000, 'MEN'),
    (7,  3, 'Váy hoa nhí',          'Vải voan họa tiết hoa, dáng xòe',            320000, 'WOMEN'),
    (8,  3, 'Chân váy chữ A',       'Lưng cao, dễ phối với áo thun và sơ mi',     250000, 'WOMEN'),
    (9,  3, 'Đầm suông công sở',    'Thiết kế đơn giản, thanh lịch',              420000, 'WOMEN'),
    (10, 4, 'Giày sneaker trắng',   'Đế cao su, đi êm, dễ phối đồ',               550000, 'UNISEX'),
    (11, 4, 'Giày lười da',         'Da tổng hợp, kiểu xỏ chân tiện lợi',         480000, 'MEN'),
    (12, 4, 'Dép sandal quai ngang','Nhẹ, đế chống trượt',                        190000, 'WOMEN'),
    (13, 5, 'Nón lưỡi trai',        'Vải kaki, có khóa chỉnh vòng đầu',           120000, 'UNISEX'),
    (14, 5, 'Thắt lưng da',         'Da tổng hợp, mặt khóa kim loại',             180000, 'MEN'),
    (15, 5, 'Túi tote vải',         'Vải canvas dày, đựng vừa laptop 14 inch',    160000, 'UNISEX'),
    (16, 1, 'Áo kiểu nữ tay phồng', 'Vải voan nhẹ, tay phồng nữ tính',            240000, 'WOMEN');

INSERT INTO product_variants (product_id, size, color, stock) VALUES
    (1,'M','Trắng',20), (1,'M','Đen',12), (1,'L','Trắng',5), (1,'L','Đen',15),
    (2,'M','Trắng',10), (2,'L','Xanh nhạt',8),
    (3,'M','Xám',12), (3,'L','Đen',9),
    (4,'29','Xanh',7), (4,'30','Xanh',10),
    (5,'M','Be',14), (5,'L','Đen',11),
    (6,'30','Đen',8), (6,'31','Xám',6),
    (7,'S','Hồng',8), (7,'M','Trắng',6),
    (8,'S','Đen',10), (8,'M','Be',9),
    (9,'M','Đen',5), (9,'L','Be',4),
    (10,'38','Trắng',10), (10,'40','Trắng',8),
    (11,'40','Nâu',6), (11,'41','Đen',7),
    (12,'38','Be',12), (12,'41','Đen',10),
    (13,'FREE','Đen',25), (13,'FREE','Be',18),
    (14,'FREE','Đen',15), (14,'FREE','Nâu',12),
    (15,'FREE','Kem',20), (15,'FREE','Đen',16),
    (16,'S','Trắng',10), (16,'M','Hồng',8);