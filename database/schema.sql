-- offers-php — مخطط MySQL أولي (يمكن توسيعه ليطابق مشروع Offers بالكامل)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'merchant', 'citizen') NOT NULL DEFAULT 'citizen',
    phone VARCHAR(20) NULL,
    status VARCHAR(20) DEFAULT 'active',
    avatar_url VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    name_ar VARCHAR(100) NULL,
    name_en VARCHAR(100) NULL,
    description TEXT NULL,
    icon VARCHAR(100) NULL,
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_categories_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    original_price DECIMAL(10,2) NOT NULL,
    discount_price DECIMAL(10,2) NULL,
    image_url VARCHAR(255) NULL,
    category VARCHAR(50) NULL,
    expiry_date DATE NOT NULL,
    quantity_available INT DEFAULT 1,
    merchant_id INT UNSIGNED NOT NULL,
    approved TINYINT(1) DEFAULT 0,
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_merchant FOREIGN KEY (merchant_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_products_merchant (merchant_id),
    INDEX idx_products_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- مستخدم إداري تجريبي: كلمة المرور يجب استبدالها بـ bcrypt لاحقاً (هنا نص عادي للتطوير فقط — غيّرها فوراً)
-- في الإنتاج استخدم: password_hash('your_password', PASSWORD_BCRYPT)
INSERT INTO users (name, email, password, role, status) VALUES
('مدير النظام', 'admin@local.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

INSERT INTO categories (name, name_ar, name_en, icon, active) VALUES
('الأغذية والمشروبات', 'الأغذية والمشروبات', 'Food & Beverages', '🍔', 1),
('الإلكترونيات', 'الإلكترونيات', 'Electronics', '📱', 1);
