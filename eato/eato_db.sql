-- ============================================
-- EATO - Database Schema
-- File: eato_db.sql
-- Import this in phpMyAdmin
-- ============================================

CREATE DATABASE IF NOT EXISTS eato_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eato_db;

-- ADMIN TABLE
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: admin@eato.com / admin123
INSERT INTO admin (name, email, password) VALUES
('Super Admin', 'admin@eato.com', MD5('admin123'));

-- CUSTOMERS TABLE
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    profile_pic VARCHAR(255) DEFAULT 'default.png',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- RESTAURANTS TABLE
CREATE TABLE restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    logo VARCHAR(255) DEFAULT 'default_restaurant.png',
    description TEXT,
    status ENUM('pending','approved','rejected','inactive') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- MENU ITEMS TABLE
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT 'default_food.png',
    category VARCHAR(100),
    is_available TINYINT(1) DEFAULT 1,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
);

-- ORDERS TABLE
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    delivery_address TEXT NOT NULL,
    status ENUM('pending','accepted','delivered','cancelled','rejected') DEFAULT 'pending',
    payment_method ENUM('cod') DEFAULT 'cod',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id)
);

-- ORDER ITEMS TABLE
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(id)
);

-- REVIEWS TABLE
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    order_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    UNIQUE KEY unique_review (customer_id, order_id)
);

-- Sample Restaurants (approved)
INSERT INTO restaurants (name, owner_name, email, password, phone, address, city, status, description) VALUES
('Bundoo Khan', 'Ahmed Khan', 'bundoo@eato.com', MD5('rest123'), '021-1234567', 'Burns Road, Karachi', 'Karachi', 'approved', 'Famous for BBQ and traditional food'),
('Pizza Point', 'Sara Ali', 'pizza@eato.com', MD5('rest123'), '021-9876543', 'Gulshan-e-Iqbal, Karachi', 'Karachi', 'approved', 'Best pizzas in town'),
('Waheed Kebab', 'Waheed Bhai', 'waheed@eato.com', MD5('rest123'), '021-5554433', 'Clifton, Karachi', 'Karachi', 'approved', 'Authentic Desi Taste');

-- Sample Menu Items
INSERT INTO menu_items (restaurant_id, name, description, price, category) VALUES
(1, 'Beef Seekh Kebab', 'Juicy grilled seekh kebab with naan', 350.00, 'BBQ'),
(1, 'Chicken Karahi', 'Spicy chicken karahi with roti', 550.00, 'Main Course'),
(1, 'Mutton Biryani', 'Dum cooked mutton biryani', 450.00, 'Biryani'),
(2, 'Margherita Pizza', 'Classic cheese pizza', 650.00, 'Pizza'),
(2, 'BBQ Chicken Pizza', 'Loaded BBQ pizza', 850.00, 'Pizza'),
(3, 'Beef Chapli Kebab', 'Peshwari style chapli kebab', 300.00, 'BBQ'),
(3, 'Nihari', 'Slow-cooked beef nihari', 400.00, 'Main Course');
