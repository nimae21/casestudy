-- POS System Database Schema

CREATE DATABASE IF NOT EXISTS pos_system;
USE pos_system;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'cashier') DEFAULT 'cashier',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    low_stock_threshold INT DEFAULT 5
);

-- Sales table
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Sale items table
CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Inventory logs table
CREATE TABLE inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    change_type ENUM('in', 'out') NOT NULL,
    quantity INT NOT NULL,
    date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Transaction Logs table
CREATE TABLE transaction_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- CSRF Tokens table
CREATE TABLE csrf_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Stored Procedure for adding a sale
DELIMITER //
CREATE PROCEDURE add_sale(IN p_user_id INT, IN p_items JSON)
BEGIN
    DECLARE sale_id INT;
    DECLARE total DECIMAL(10,2) DEFAULT 0;
    DECLARE item JSON;
    DECLARE i INT DEFAULT 0;
    DECLARE item_count INT;

    -- Insert sale
    INSERT INTO sales (user_id, total_amount) VALUES (p_user_id, 0);
    SET sale_id = LAST_INSERT_ID();

    -- Parse items
    SET item_count = JSON_LENGTH(p_items);
    WHILE i < item_count DO
        SET item = JSON_EXTRACT(p_items, CONCAT('$[', i, ']'));
        INSERT INTO sale_items (sale_id, product_id, quantity, price)
        VALUES (
            sale_id,
            JSON_UNQUOTE(JSON_EXTRACT(item, '$.product_id')),
            JSON_UNQUOTE(JSON_EXTRACT(item, '$.quantity')),
            JSON_UNQUOTE(JSON_EXTRACT(item, '$.price'))
        );
        SET total = total + (JSON_UNQUOTE(JSON_EXTRACT(item, '$.quantity')) * JSON_UNQUOTE(JSON_EXTRACT(item, '$.price')));
        SET i = i + 1;
    END WHILE;

    -- Update total
    UPDATE sales SET total_amount = total WHERE id = sale_id;

    -- Update stock
    SET i = 0;
    WHILE i < item_count DO
        SET item = JSON_EXTRACT(p_items, CONCAT('$[', i, ']'));
        UPDATE products SET stock_quantity = stock_quantity - JSON_UNQUOTE(JSON_EXTRACT(item, '$.quantity'))
        WHERE id = JSON_UNQUOTE(JSON_EXTRACT(item, '$.product_id'));
        SET i = i + 1;
    END WHILE;
END //
DELIMITER ;

-- Trigger for inventory log on sale
DELIMITER //
CREATE TRIGGER after_sale_insert AFTER INSERT ON sale_items
FOR EACH ROW
BEGIN
    INSERT INTO inventory_logs (product_id, change_type, quantity, user_id)
    SELECT NEW.product_id, 'out', NEW.quantity, s.user_id FROM sales s WHERE s.id = NEW.sale_id;
END //
DELIMITER ;

-- Stored Procedure for stock in
DELIMITER //
CREATE PROCEDURE stock_in(IN p_product_id INT, IN p_quantity INT, IN p_user_id INT)
BEGIN
    UPDATE products SET stock_quantity = stock_quantity + p_quantity WHERE id = p_product_id;
    INSERT INTO inventory_logs (product_id, change_type, quantity, user_id) VALUES (p_product_id, 'in', p_quantity, p_user_id);
END //
DELIMITER ;

-- Insert default admin user (password: admin123)
INSERT INTO users (username, password_hash, role) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');