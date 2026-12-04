CREATE DATABASE IF NOT EXISTS farmlink_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE farmlink_db;

CREATE TABLE IF NOT EXISTS users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('farmer','buyer','admin') NOT NULL DEFAULT 'buyer',
 phone VARCHAR(30) NULL,
 address VARCHAR(190) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- FarmLink is specifically for Saba bananas. Each listing represents a Saba banana batch.
CREATE TABLE IF NOT EXISTS products (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 farmer_id INT UNSIGNED NOT NULL,
 produce_name VARCHAR(120) NOT NULL DEFAULT 'Saba Banana',
 category VARCHAR(60) NOT NULL DEFAULT 'Saba Banana',
 description TEXT NULL,
 quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
 unit ENUM('kg','bundle','piece','sack','dozen') NOT NULL DEFAULT 'kg',
 price DECIMAL(10,2) NOT NULL DEFAULT 0,
 image_url VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_product_farmer FOREIGN KEY(farmer_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_product_farmer(farmer_id), INDEX idx_product_stock(quantity)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_code VARCHAR(30) NOT NULL UNIQUE,
 buyer_id INT UNSIGNED NOT NULL,
 total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
 delivery_address VARCHAR(255) NOT NULL,
 status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_order_buyer FOREIGN KEY(buyer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NULL,
 farmer_id INT UNSIGNED NOT NULL,
 product_name VARCHAR(120) NOT NULL DEFAULT 'Saba Banana',
 quantity DECIMAL(10,2) NOT NULL,
 unit VARCHAR(20) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 line_total DECIMAL(10,2) NOT NULL,
 CONSTRAINT fk_item_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL,
 CONSTRAINT fk_item_farmer FOREIGN KEY(farmer_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reservation_code VARCHAR(30) NOT NULL UNIQUE,
 buyer_id INT UNSIGNED NOT NULL,
 farmer_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NOT NULL,
 quantity DECIMAL(10,2) NOT NULL,
 status ENUM('Pending','Approved','Rejected','Cancelled','Converted to Order') NOT NULL DEFAULT 'Pending',
 requested_pickup DATE NULL,
 notes VARCHAR(500) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_res_buyer FOREIGN KEY(buyer_id) REFERENCES users(id),
 CONSTRAINT fk_res_farmer FOREIGN KEY(farmer_id) REFERENCES users(id),
 CONSTRAINT fk_res_product FOREIGN KEY(product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS surplus_listings (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 farmer_id INT UNSIGNED NOT NULL,
 product_id INT UNSIGNED NULL,
 quantity DECIMAL(10,2) NOT NULL,
 unit VARCHAR(20) NOT NULL DEFAULT 'kg',
 discounted_price DECIMAL(10,2) NOT NULL,
 description VARCHAR(500) NULL,
 status ENUM('Active','Reserved','Sold','Closed') NOT NULL DEFAULT 'Active',
 expires_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_surplus_farmer FOREIGN KEY(farmer_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_surplus_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 title VARCHAR(150) NOT NULL,
 message VARCHAR(500) NOT NULL,
 related_type VARCHAR(40) NULL,
 related_id INT UNSIGNED NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_notification_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_notification_user(user_id,is_read)
) ENGINE=InnoDB;

-- One scan may contain several Saba bananas; individual detected bananas are stored separately.
CREATE TABLE IF NOT EXISTS maturity_scans (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 farmer_id INT UNSIGNED NOT NULL,
 image_path VARCHAR(500) NOT NULL,
 image_quality ENUM('Accepted','Retake Required','Pending Review') NOT NULL DEFAULT 'Pending Review',
 detected_count INT UNSIGNED NOT NULL DEFAULT 0,
 model_status ENUM('Pending Model','Processed','Failed','Manually Reviewed') NOT NULL DEFAULT 'Pending Model',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_scan_farmer FOREIGN KEY(farmer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maturity_detections (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 scan_id INT UNSIGNED NOT NULL,
 banana_number INT UNSIGNED NOT NULL,
 estimated_stage ENUM('Unripe','Semi-ripe','Ripe','Pending') NOT NULL DEFAULT 'Pending',
 confidence DECIMAL(5,2) NULL,
 farmer_corrected_stage ENUM('Unripe','Semi-ripe','Ripe') NULL,
 reviewed_at DATETIME NULL,
 CONSTRAINT fk_detection_scan FOREIGN KEY(scan_id) REFERENCES maturity_scans(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Optional administrator account: register normally, then assign admin role.
-- UPDATE users SET role='admin' WHERE email='admin@example.com';
