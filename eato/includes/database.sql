-- =========================================
-- EATO DATABASE - CS619 VU PROJECT
-- Run this in phpMyAdmin SQL tab
-- =========================================

CREATE DATABASE IF NOT EXISTS eato_db;
USE eato_db;

CREATE TABLE customers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) UNIQUE NOT NULL,
    phone       VARCHAR(20),
    password    VARCHAR(255) NOT NULL,
    address     TEXT,
    city        VARCHAR(100),
    status      ENUM('active','inactive') DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE restaurants (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    address     TEXT,
    city        VARCHAR(100),
    contact     VARCHAR(20),
    email       VARCHAR(150) UNIQUE NOT NULL,
    logo        VARCHAR(255),
    owner_name  VARCHAR(100),
    password    VARCHAR(255) NOT NULL,
    status      ENUM('pending','approved','rejected','inactive') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE menu_items (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    name          VARCHAR(150) NOT NULL,
    description   TEXT,
    price         DECIMAL(10,2) NOT NULL,
    image         VARCHAR(255),
    category      VARCHAR(100),
    is_available  TINYINT(1) DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
);

CREATE TABLE orders (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    customer_id      INT NOT NULL,
    restaurant_id    INT NOT NULL,
    total_amount     DECIMAL(10,2) NOT NULL,
    delivery_address TEXT NOT NULL,
    status           ENUM('pending','accepted','delivered','cancelled','rejected') DEFAULT 'pending',
    payment_method   VARCHAR(50) DEFAULT 'Cash on Delivery',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id)   REFERENCES customers(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id)
);

CREATE TABLE order_items (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    order_id  INT NOT NULL,
    item_id   INT NOT NULL,
    quantity  INT NOT NULL,
    price     DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id)  REFERENCES menu_items(id)
);

CREATE TABLE reviews (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT NOT NULL,
    restaurant_id INT NOT NULL,
    order_id      INT NOT NULL,
    rating        TINYINT NOT NULL CHECK(rating BETWEEN 1 AND 5),
    comment       TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY one_review (customer_id, order_id),
    FOREIGN KEY (customer_id)   REFERENCES customers(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (order_id)      REFERENCES orders(id)
);

CREATE TABLE admin (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Default admin (password: admin123)
INSERT INTO admin (username, password) VALUES ('admin', MD5('admin123'));
