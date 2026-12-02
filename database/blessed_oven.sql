-- Blessed Oven database structure
-- Create a database named "blessed_oven", then import this file in phpMyAdmin.

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

-- Default admin account: username "admin", password "admin123" (change this after setup)
INSERT INTO admins (username, password) VALUES ('admin', '$2y$10$lvertSuwExsibC.Wa/ncIeZiIFgKM8AcE.pgajvC62ph3AGMJPasa');

CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL
);

CREATE TABLE products (
  product_id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

CREATE TABLE inventory (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id VARCHAR(50) NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantity_stocks INT NOT NULL DEFAULT 0
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_number VARCHAR(20) NOT NULL,
  name VARCHAR(150),
  category VARCHAR(100),
  product VARCHAR(150),
  quantity INT,
  price DECIMAL(10,2),
  total_amount DECIMAL(10,2),
  downpayment VARCHAR(20),
  downpayment_amount DECIMAL(10,2),
  gcash_reference_number VARCHAR(50),
  phone VARCHAR(20),
  address TEXT,
  delivery_date DATE,
  delivery_time VARCHAR(20),
  create_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_number VARCHAR(20) NOT NULL,
  name VARCHAR(150),
  category VARCHAR(100),
  product VARCHAR(150),
  quantity INT,
  price DECIMAL(10,2),
  total_amount DECIMAL(10,2),
  downpayment VARCHAR(20),
  downpayment_amount DECIMAL(10,2),
  gcash_reference_number VARCHAR(50),
  phone VARCHAR(20),
  address TEXT,
  delivery_date DATE,
  delivery_time VARCHAR(20),
  create_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE remarks_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  transaction_number VARCHAR(20) NOT NULL,
  name VARCHAR(150),
  category VARCHAR(100),
  product VARCHAR(150),
  quantity INT,
  price DECIMAL(10,2),
  total_amount DECIMAL(10,2),
  transaction_date DATETIME,
  gcash_reference_number VARCHAR(50),
  phone VARCHAR(20),
  address TEXT,
  delivery_date DATE,
  delivery_time VARCHAR(20),
  status VARCHAR(20),
  create_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE transaction_counters (
  prefix VARCHAR(4) PRIMARY KEY,
  last_number INT DEFAULT 0
);
