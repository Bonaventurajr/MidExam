-- Database: business_system
CREATE DATABASE IF NOT EXISTS business_system;
USE business_system;

-- Table: Product (untuk Customer Sales Order)
CREATE TABLE IF NOT EXISTS product (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Customer Order
CREATE TABLE IF NOT EXISTS customer_order (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_ref VARCHAR(100) NOT NULL,
    order_date DATE NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Customer Order Details
CREATE TABLE IF NOT EXISTS order_detail (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    discount DECIMAL(5,2) DEFAULT 0,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES customer_order(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES product(id)
);

-- Table: Material (untuk Raw Material Work Order)
CREATE TABLE IF NOT EXISTS material (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    days INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Work Order
CREATE TABLE IF NOT EXISTS work_order (
    id INT PRIMARY KEY AUTO_INCREMENT,
    work_order_no VARCHAR(50) UNIQUE NOT NULL,
    client VARCHAR(100) NOT NULL,
    work_date DATE NOT NULL,
    finish_date DATE NOT NULL,
    total_days INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: Work Order Details
CREATE TABLE IF NOT EXISTS work_order_detail (
    id INT PRIMARY KEY AUTO_INCREMENT,
    work_order_id INT NOT NULL,
    material_id INT NOT NULL,
    days INT NOT NULL,
    percentage DECIMAL(5,2) NOT NULL,
    FOREIGN KEY (work_order_id) REFERENCES work_order(id) ON DELETE CASCADE,
    FOREIGN KEY (material_id) REFERENCES material(id)
);

-- Insert sample data
INSERT INTO product (name, price) VALUES
('BATTERY', 50000.00),
('CHARGER', 100000.00),
('CABLE', 25000.00),
('ADAPTER', 75000.00);

INSERT INTO material (name, days) VALUES
('CABLE', 2),
('BOLT', 1),
('CAP', 3),
('SCREW', 2),
('NUT', 1);