-- EyeZone Database Schema
-- Run this in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS eyezone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eyezone;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    remember_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    sku VARCHAR(100),
    brand VARCHAR(100),
    frame_material VARCHAR(100),
    frame_color VARCHAR(100),
    lens_type VARCHAR(100),
    gender ENUM('men', 'women', 'unisex') DEFAULT 'unisex',
    image VARCHAR(255),
    images TEXT, -- JSON array of additional images
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Cart table
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    shipping_amount DECIMAL(10,2) DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'processing', 'shipped', 'out_for_delivery', 'delivered', 'cancelled', 'refunded') DEFAULT 'pending',
    payment_method ENUM('cod', 'online', 'card') DEFAULT 'cod',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    shipping_name VARCHAR(100),
    shipping_phone VARCHAR(20),
    shipping_address TEXT,
    shipping_city VARCHAR(100),
    shipping_state VARCHAR(100),
    shipping_pincode VARCHAR(20),
    tracking_number VARCHAR(100) DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order Items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200),
    product_image VARCHAR(255),
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Order Tracking table
CREATE TABLE IF NOT EXISTS order_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status VARCHAR(100) NOT NULL,
    message TEXT,
    location VARCHAR(200),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Wishlist table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);

-- Coupons table
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    expires_at DATE DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: Admin@123)
INSERT INTO users (name, email, password, role) VALUES 
('Admin', 'admin@eyezone.com', '$2y$10$g.5mWA678XH2j.wPTcpfoudkZ5.CWvXCfKTUUqGiwyo9TMoxP3fNu', 'admin')
ON DUPLICATE KEY UPDATE name=name;

-- Insert categories
INSERT INTO categories (name, slug, description) VALUES 
('Eyeglasses', 'eyeglasses', 'Premium eyeglasses for vision correction'),
('Sunglasses', 'sunglasses', 'Stylish sunglasses for UV protection'),
('Contact Lenses', 'contact-lenses', 'Comfortable contact lenses'),
('Reading Glasses', 'reading-glasses', 'Magnifying reading glasses'),
('Kids Glasses', 'kids-glasses', 'Durable glasses for children')
ON DUPLICATE KEY UPDATE name=name;

-- Insert sample products
INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, brand, frame_material, frame_color, lens_type, gender, is_featured) VALUES
(1, 'Vincent Chase Rimless Eyeglasses', 'vc-rimless-eyeglasses', 'Premium rimless eyeglasses with ultra-light frame perfect for daily wear.', 1299.00, 899.00, 50, 'Vincent Chase', 'Metal', 'Silver', 'Anti-Glare', 'unisex', 1),
(1, 'Lenskart Air Flex TR90', 'lenskart-air-flex-tr90', 'Flexible TR90 frame that withstands daily wear and tear.', 1499.00, 1099.00, 30, 'Lenskart Air', 'TR90', 'Black', 'Blue Cut', 'men', 1),
(2, 'John Jacobs Aviator Sunglasses', 'jj-aviator-sunglasses', 'Classic aviator style with UV400 protection lenses.', 2499.00, 1899.00, 20, 'John Jacobs', 'Metal', 'Gold', 'UV400', 'unisex', 1),
(2, 'Fastrack Wayfarer UV Sunglasses', 'fastrack-wayfarer', 'Bold wayfarer frame with 100% UV protection.', 999.00, 799.00, 45, 'Fastrack', 'Acetate', 'Tortoise', 'Polarized', 'women', 0),
(1, 'Titan Rectangle Frame', 'titan-rectangle-frame', 'Modern rectangular frame with spring hinges for comfort.', 1799.00, NULL, 25, 'Titan', 'Acetate', 'Brown', 'Anti-Glare', 'men', 0),
(3, 'Bausch & Lomb Monthly Lenses', 'bl-monthly-lenses', 'High-oxygen monthly contact lenses for comfortable all-day wear.', 650.00, NULL, 100, 'Bausch & Lomb', NULL, NULL, 'Monthly', 'unisex', 0),
(4, 'ProDesign Reading Glasses +2.0', 'prodesign-reading-glasses', 'Lightweight reading glasses with anti-reflective coating.', 799.00, 599.00, 60, 'ProDesign', 'Metal', 'Gunmetal', 'Reading', 'unisex', 0),
(5, 'Ray-Ban Kids RJ9050S', 'rayban-kids-rj9050s', 'Durable rubber frame sunglasses designed for active kids.', 1999.00, 1599.00, 15, 'Ray-Ban', 'Rubber', 'Blue', 'UV400', 'unisex', 1)
ON DUPLICATE KEY UPDATE name=name;

-- Insert sample coupon
INSERT INTO coupons (code, type, value, min_order) VALUES ('EYEZONE10', 'percentage', 10, 500), ('FLAT200', 'fixed', 200, 1000)
ON DUPLICATE KEY UPDATE code=code;
