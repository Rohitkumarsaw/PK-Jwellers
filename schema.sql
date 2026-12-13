CREATE DATABASE IF NOT EXISTS pk_jewellers CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pk_jewellers;

CREATE TABLE IF NOT EXISTS metal_rates (
    id INT PRIMARY KEY DEFAULT 1,
    gold_24k DECIMAL(10,2) NOT NULL DEFAULT 7850.00,
    gold_22k DECIMAL(10,2) NOT NULL DEFAULT 7200.00,
    gold_18k DECIMAL(10,2) NOT NULL DEFAULT 5890.00,
    silver_1g DECIMAL(10,2) NOT NULL DEFAULT 94.00,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO metal_rates (id, gold_24k, gold_22k, gold_18k, silver_1g)
VALUES (1, 7850.00, 7200.00, 5890.00, 94.00)
ON DUPLICATE KEY UPDATE id=1;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category ENUM('Necklace','Ring','Earrings','Bangles','Bridal','Mens') NOT NULL,
    metal ENUM('Yellow Gold','Rose Gold','White Gold','Silver') NOT NULL DEFAULT 'Yellow Gold',
    purity ENUM('22K','18K','14K','925 Silver') NOT NULL DEFAULT '22K',
    net_weight DECIMAL(8,3) NOT NULL,
    making_charge_pct DECIMAL(5,2) NOT NULL DEFAULT 12.00,
    image_url VARCHAR(255) NOT NULL,
    tag VARCHAR(50) DEFAULT 'BIS 916 Hallmarked',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO products (sku, name, category, metal, purity, net_weight, making_charge_pct, image_url, tag) VALUES
('PK-NK101', 'Rajwada Bridal Choker Set', 'Bridal', 'Yellow Gold', '22K', 42.500, 14.00, 'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=800&q=80', 'BIS 916 Hallmarked'),
('PK-RG204', 'Solitaire Royal Crown Ring', 'Ring', 'Rose Gold', '18K', 5.200, 12.00, 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=800&q=80', 'IGI Certified'),
('PK-ER309', 'Peacock Jhumka Earrings', 'Earrings', 'Yellow Gold', '22K', 14.800, 11.50, 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=800&q=80', 'Bestseller'),
('PK-BG412', 'Kundan Heritage Kada Pair', 'Bangles', 'Yellow Gold', '22K', 28.400, 13.00, 'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=800&q=80', 'BIS 916 Hallmarked');

CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    inquiry_type ENUM('Store Visit','Video Call','Custom Design','Gold Scheme') NOT NULL,
    preferred_date DATE NULL,
    notes TEXT,
    status ENUM('New','Contacted','Closed') DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
