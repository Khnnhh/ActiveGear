-- ============================================================
-- Database: shopthethao1  (Website bán đồ thể thao - Trần Anh Dũng)
-- Tạo lại từ báo cáo đồ án + các truy vấn trong mã nguồn PHP
-- Cách dùng: phpMyAdmin -> Import (file tự tạo database)
-- ============================================================
CREATE DATABASE IF NOT EXISTS `shopthethao1` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `shopthethao1`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, discount_usages, discounts, cart_items, order_items, orders,
  product_images, product_sizes, products, banners, brands, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT(11) NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  reset_token VARCHAR(100) DEFAULT NULL,
  reset_token_expiry DATETIME DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  discount_percent DECIMAL(5,2) DEFAULT 0.00,
  discount_start_date DATETIME DEFAULT NULL,
  discount_end_date DATETIME DEFAULT NULL,
  discount_label VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE brands (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  discount_percent DECIMAL(5,2) DEFAULT 0.00,
  discount_start_date DATETIME DEFAULT NULL,
  discount_end_date DATETIME DEFAULT NULL,
  discount_label VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id INT(11) NOT NULL AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  image VARCHAR(255) DEFAULT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1,
  category_id INT(11) DEFAULT NULL,
  brand_id INT(11) DEFAULT NULL,
  discount_percent DECIMAL(5,2) DEFAULT 0.00,
  discount_start_date DATETIME DEFAULT NULL,
  discount_end_date DATETIME DEFAULT NULL,
  discount_label VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_products_category (category_id),
  KEY idx_products_brand (brand_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_products_brand FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE product_sizes (
  id INT(11) NOT NULL AUTO_INCREMENT,
  product_id INT(11) NOT NULL,
  size VARCHAR(20) NOT NULL,
  stock INT(11) NOT NULL DEFAULT 0,
  color VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_product_size_color (product_id, size, color),
  CONSTRAINT fk_sizes_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE product_images (
  id INT(11) NOT NULL AUTO_INCREMENT,
  product_id INT(11) NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  display_order INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_images_product (product_id),
  CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id INT(11) NOT NULL AUTO_INCREMENT,
  order_code VARCHAR(20) NOT NULL,
  user_id INT(11) DEFAULT NULL,
  order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  full_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  address TEXT,
  note TEXT,
  payment_method VARCHAR(50) DEFAULT 'cod',
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code (order_code),
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- product_size_id KHÔNG đặt khóa ngoại: admin có thể xóa size, đơn cũ vẫn phải giữ nguyên
CREATE TABLE order_items (
  id INT(11) NOT NULL AUTO_INCREMENT,
  order_id INT(11) NOT NULL,
  product_size_id INT(11) DEFAULT NULL,
  product_name VARCHAR(255) NOT NULL,
  product_size VARCHAR(20) DEFAULT NULL,
  quantity INT(11) NOT NULL DEFAULT 1,
  price_at_purchase DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  product_color VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_items_order (order_id),
  KEY idx_items_size (product_size_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE cart_items (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  product_size_id INT(11) NOT NULL,
  quantity INT(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_user_size (user_id, product_size_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_cart_size FOREIGN KEY (product_size_id) REFERENCES product_sizes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE discounts (
  id INT(11) NOT NULL AUTO_INCREMENT,
  code VARCHAR(50) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  target_audience ENUM('all','new','loyal') NOT NULL DEFAULT 'all',
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  min_order_value DECIMAL(15,2) DEFAULT 0.00,
  usage_limit INT(11) DEFAULT NULL,
  max_discount_amount DECIMAL(15,2) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_discounts_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE discount_usages (
  id INT(11) NOT NULL AUTO_INCREMENT,
  discount_id INT(11) NOT NULL,
  order_id INT(11) NOT NULL,
  user_id INT(11) NOT NULL,
  used_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_usage_discount (discount_id),
  KEY idx_usage_user (user_id),
  CONSTRAINT fk_usage_discount FOREIGN KEY (discount_id) REFERENCES discounts(id) ON DELETE CASCADE,
  CONSTRAINT fk_usage_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE banners (
  id INT(11) NOT NULL AUTO_INCREMENT,
  title VARCHAR(255) DEFAULT NULL,
  image VARCHAR(500) NOT NULL,
  link VARCHAR(500) DEFAULT NULL,
  display_order INT(11) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reviews (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  order_id INT(11) NOT NULL,
  product_id INT(11) NOT NULL,
  rating TINYINT(4) NOT NULL,
  comment TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reviews_product (product_id),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DỮ LIỆU MẪU (mật khẩu lưu dạng chữ thường vì code so sánh trực tiếp)
-- ============================================================
INSERT INTO users (full_name, email, phone, address, password, role) VALUES
('Quản trị viên', 'admin@shopthethao.com', '0900000000', 'Hà Nội', 'admin123', 'admin'),
('Khách hàng mẫu', 'user@shopthethao.com', '0911111111', 'Hà Nội', 'user123', 'user');

INSERT INTO categories (name, status) VALUES
('Giày chạy bộ', 1), ('Giày bóng đá', 1), ('Áo thể thao', 1), ('Quần thể thao', 1), ('Balo - Túi', 1), ('Phụ kiện', 1);

INSERT INTO brands (name, status) VALUES
('Nike', 1), ('Adidas', 1), ('Hoka', 1), ('Crocs', 1);

INSERT INTO products (name, description, price, status, category_id, brand_id) VALUES
('Giày chạy bộ mẫu', 'Sản phẩm mẫu để kiểm tra hệ thống.', 1500000, 1, 1, 1),
('Áo thể thao mẫu', 'Sản phẩm mẫu để kiểm tra hệ thống.', 450000, 1, 3, 2);

INSERT INTO product_sizes (product_id, size, stock, color) VALUES
(1, '40', 10, 'Đen'), (1, '41', 10, 'Đen'), (1, '42', 10, 'Trắng'),
(2, 'M', 20, 'Xanh'), (2, 'L', 20, 'Xanh');

INSERT INTO discounts (code, description, discount_type, amount, active, target_audience, start_date, end_date, min_order_value, usage_limit, max_discount_amount) VALUES
('GIAM10', 'Giảm 10% cho đơn từ 500.000đ', 'percent', 10, 1, 'all', '2026-01-01', '2030-12-31', 500000, 1000, 200000);
