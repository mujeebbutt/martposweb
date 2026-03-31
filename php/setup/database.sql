-- Mart POS System Database Schema (Simplified for PHP Execution)
-- Created: 2024-01-15

-- Create database
CREATE DATABASE IF NOT EXISTS mart_pos 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE mart_pos;

-- ============================================
-- 1. USERS TABLE (for authentication)
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    role ENUM('admin', 'manager', 'cashier') DEFAULT 'cashier',
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    profile_image VARCHAR(255),
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status)
);

-- ============================================
-- 2. CATEGORIES TABLE
-- ============================================
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_name (name),
    INDEX idx_parent (parent_id)
);

-- ============================================
-- 3. PRODUCTS TABLE
-- ============================================
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barcode VARCHAR(100) UNIQUE,
    sku VARCHAR(50) UNIQUE,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    brand VARCHAR(100),
    unit VARCHAR(20) DEFAULT 'pcs',
    price DECIMAL(12,2) NOT NULL,
    cost DECIMAL(12,2) NOT NULL,
    stock INT DEFAULT 0,
    min_stock INT DEFAULT 10,
    max_stock INT DEFAULT 100,
    reorder_level INT DEFAULT 20,
    tax_rate DECIMAL(5,2) DEFAULT 0.00,
    discount_rate DECIMAL(5,2) DEFAULT 0.00,
    image_url VARCHAR(255),
    supplier VARCHAR(100),
    expiry_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_name (name),
    INDEX idx_category (category_id),
    INDEX idx_barcode (barcode),
    INDEX idx_sku (sku),
    INDEX idx_stock (stock),
    INDEX idx_active (is_active)
);

-- ============================================
-- 4. CUSTOMERS TABLE
-- ============================================
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_code VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(20),
    country VARCHAR(50) DEFAULT 'India',
    customer_type ENUM('retail', 'wholesale', 'corporate') DEFAULT 'retail',
    loyalty_points INT DEFAULT 0,
    total_spent DECIMAL(12,2) DEFAULT 0.00,
    credit_limit DECIMAL(12,2) DEFAULT 0.00,
    balance_due DECIMAL(12,2) DEFAULT 0.00,
    last_purchase_date DATE,
    notes TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_customer_code (customer_code),
    INDEX idx_name (full_name),
    INDEX idx_phone (phone),
    INDEX idx_email (email),
    INDEX idx_type (customer_type)
);

-- ============================================
-- 5. SALES TABLE (Main sales transactions)
-- ============================================
CREATE TABLE sales (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_no VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT,
    user_id INT NOT NULL,
    sale_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    items_count INT NOT NULL DEFAULT 0,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discount_amount DECIMAL(12,2) DEFAULT 0.00,
    tax_amount DECIMAL(12,2) DEFAULT 0.00,
    shipping_charge DECIMAL(12,2) DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance_due DECIMAL(12,2) DEFAULT 0.00,
    payment_method ENUM('cash', 'card', 'upi', 'bank_transfer', 'credit', 'wallet') DEFAULT 'cash',
    payment_status ENUM('paid', 'partial', 'pending', 'refunded') DEFAULT 'paid',
    sale_status ENUM('completed', 'pending', 'cancelled', 'refunded') DEFAULT 'completed',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_invoice (invoice_no),
    INDEX idx_sale_date (sale_date),
    INDEX idx_customer (customer_id),
    INDEX idx_user (user_id),
    INDEX idx_status (sale_status),
    INDEX idx_payment_status (payment_status)
);

-- ============================================
-- 6. SALE_ITEMS TABLE (Items in each sale)
-- ============================================
CREATE TABLE sale_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    discount_percentage DECIMAL(5,2) DEFAULT 0.00,
    discount_amount DECIMAL(12,2) DEFAULT 0.00,
    tax_amount DECIMAL(12,2) DEFAULT 0.00,
    total_price DECIMAL(12,2) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_sale (sale_id),
    INDEX idx_product (product_id)
);

-- ============================================
-- 7. INVENTORY_LOGS TABLE (Stock movement)
-- ============================================
CREATE TABLE inventory_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    transaction_type ENUM('purchase', 'sale', 'return', 'adjustment', 'damage', 'transfer') NOT NULL,
    reference_id INT, -- Links to sale_id, purchase_id, etc.
    quantity_change INT NOT NULL, -- Positive for stock in, Negative for stock out
    previous_stock INT NOT NULL,
    new_stock INT NOT NULL,
    unit_cost DECIMAL(12,2),
    total_cost DECIMAL(12,2),
    notes TEXT,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_product (product_id),
    INDEX idx_type (transaction_type),
    INDEX idx_date (transaction_date),
    INDEX idx_reference (reference_id)
);

-- ============================================
-- 8. EXPENSES TABLE
-- ============================================
CREATE TABLE expenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    expense_date DATE NOT NULL,
    category ENUM('rent', 'utilities', 'salaries', 'supplies', 'maintenance', 'marketing', 'transport', 'other') NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash', 'card', 'bank_transfer', 'upi') DEFAULT 'cash',
    vendor VARCHAR(100),
    receipt_image VARCHAR(255),
    user_id INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_date (expense_date),
    INDEX idx_category (category),
    INDEX idx_user (user_id)
);

-- ============================================
-- 9. PURCHASES TABLE (Optional - for inventory restocking)
-- ============================================
CREATE TABLE purchases (
    id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_no VARCHAR(50) UNIQUE NOT NULL,
    supplier VARCHAR(100),
    purchase_date DATE NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'received', 'cancelled') DEFAULT 'pending',
    user_id INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_purchase_no (purchase_no),
    INDEX idx_date (purchase_date),
    INDEX idx_status (status)
);

-- ============================================
-- 10. SESSIONS TABLE (For session management)
-- ============================================
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload TEXT,
    last_activity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_last_activity (last_activity)
);

-- ============================================
-- INSERT DEFAULT DATA
-- ============================================

-- Default admin user (password: admin123)
-- Password hash for 'admin123'
INSERT INTO users (username, password, full_name, email, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@martpos.com', 'admin'),
('manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Store Manager', 'manager@martpos.com', 'manager'),
('cashier1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', 'cashier@martpos.com', 'cashier');

-- Default categories
INSERT INTO categories (name, description) VALUES 
('Grocery', 'Food and household items'),
('Beverages', 'Drinks and beverages'),
('Snacks & Chips', 'Snacks, chips, and quick bites'),
('Dairy Products', 'Milk, cheese, yogurt, butter'),
('Bakery', 'Bread, cakes, pastries'),
('Fruits & Vegetables', 'Fresh fruits and vegetables'),
('Frozen Foods', 'Frozen meals and items'),
('Personal Care', 'Soap, shampoo, toothpaste'),
('Cleaning Supplies', 'Detergents, cleaners'),
('Electronics', 'Small electronics and accessories');

-- Sample products
INSERT INTO products (barcode, name, category_id, price, cost, stock, unit) VALUES
('8901234567890', 'Basmati Rice 5kg', 1, 450.00, 380.00, 50, 'bag'),
('8901234567891', 'Wheat Flour 10kg', 1, 320.00, 270.00, 40, 'bag'),
('8901234567892', 'Coca Cola 2L', 2, 90.00, 70.00, 100, 'bottle'),
('8901234567893', 'Pepsi 2L', 2, 85.00, 65.00, 80, 'bottle'),
('8901234567894', 'Lays Potato Chips', 3, 20.00, 15.00, 200, 'packet'),
('8901234567895', 'Amul Milk 1L', 4, 60.00, 50.00, 150, 'packet'),
('8901234567896', 'Britannia Bread', 5, 40.00, 32.00, 60, 'loaf'),
('8901234567897', 'Apples 1kg', 6, 120.00, 90.00, 75, 'kg'),
('8901234567898', 'Dove Soap', 8, 45.00, 35.00, 120, 'piece'),
('8901234567899', 'Surf Excel 1kg', 9, 180.00, 150.00, 45, 'packet');

-- Sample customers
INSERT INTO customers (customer_code, full_name, phone, email, customer_type) VALUES
('CUST001', 'Rahul Sharma', '9876543210', 'rahul@gmail.com', 'retail'),
('CUST002', 'Priya Patel', '9876543211', 'priya@gmail.com', 'wholesale'),
('CUST003', 'Tech Solutions Pvt Ltd', '9876543212', 'info@techsolutions.com', 'corporate'),
('CUST004', 'Walk-in Customer', NULL, NULL, 'retail');

-- ============================================
-- CREATE VIEWS FOR REPORTING
-- ============================================

-- Daily sales summary view
CREATE VIEW daily_sales_summary AS
SELECT 
    DATE(sale_date) as sale_day,
    COUNT(*) as total_sales,
    SUM(total_amount) as total_revenue,
    SUM(amount_paid) as total_collected,
    SUM(balance_due) as total_due,
    AVG(total_amount) as avg_sale_value
FROM sales
WHERE sale_status = 'completed'
GROUP BY DATE(sale_date);

-- Product performance view
CREATE VIEW product_performance AS
SELECT 
    p.id,
    p.name,
    p.category_id,
    c.name as category_name,
    p.stock,
    p.price,
    p.cost,
    (p.price - p.cost) as profit_margin,
    COALESCE(SUM(si.quantity), 0) as total_sold,
    COALESCE(SUM(si.total_price), 0) as total_revenue
FROM products p
LEFT JOIN categories c ON p.category_id = c.id
LEFT JOIN sale_items si ON p.id = si.product_id
LEFT JOIN sales s ON si.sale_id = s.id AND s.sale_status = 'completed'
GROUP BY p.id, p.name, p.category_id, c.name, p.stock, p.price, p.cost;

-- Low stock alert view
CREATE VIEW low_stock_alert AS
SELECT 
    id,
    barcode,
    name,
    stock,
    min_stock,
    reorder_level,
    (stock <= min_stock) as is_low_stock,
    (stock <= reorder_level) as needs_reorder
FROM products
WHERE is_active = TRUE AND stock <= reorder_level;