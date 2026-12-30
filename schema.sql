CREATE DATABASE IF NOT EXISTS projekt2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE projekt2;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL,
 role ENUM('admin','agent','buyer') NOT NULL DEFAULT 'buyer'
) ENGINE=InnoDB;
CREATE TABLE categories (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE properties (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL, category_id INT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL, description TEXT NOT NULL,
 city VARCHAR(100) NOT NULL, address VARCHAR(180) NOT NULL,
 area_m2 DECIMAL(10,2) NOT NULL, price DECIMAL(12,2) NOT NULL,
 latitude DECIMAL(10,7) NULL, longitude DECIMAL(10,7) NULL,
 listing_type ENUM('Sale','Rent') NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 offer_label ENUM('none','new','discount','reserved','sold') NOT NULL DEFAULT 'none',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_properties_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_properties_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
CREATE TABLE property_images (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL, image_path VARCHAR(255) NOT NULL,
 mime_type VARCHAR(32) NULL, image_data LONGBLOB NULL,
 CONSTRAINT fk_images_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE property_favorites (
 user_id INT UNSIGNED NOT NULL,
 property_id INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, property_id),
 KEY idx_property_favorites_property (property_id),
 CONSTRAINT fk_favorites_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_favorites_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE property_ratings (
 user_id INT UNSIGNED NOT NULL,
 property_id INT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, property_id),
 KEY idx_property_ratings_property (property_id),
 CONSTRAINT fk_ratings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_ratings_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE property_shares (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL,
 sender_id INT UNSIGNED NOT NULL,
 recipient_id INT UNSIGNED NOT NULL,
 shared_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_property_shares_pair (property_id,sender_id,recipient_id),
 KEY idx_property_shares_recipient (recipient_id,shared_at),
 CONSTRAINT fk_property_shares_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
 CONSTRAINT fk_property_shares_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_property_shares_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE inquiries (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 property_id INT UNSIGNED NOT NULL, buyer_id INT UNSIGNED NULL,
 inquiry_type ENUM('contact','purchase') NOT NULL DEFAULT 'contact',
 offer_price DECIMAL(12,2) NULL,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL, phone VARCHAR(30) NOT NULL, message TEXT NOT NULL,
 status ENUM('New','Read','Closed','Pending','Accepted','Rejected') NOT NULL DEFAULT 'New',
 decided_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_inquiries_property FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
 CONSTRAINT fk_inquiries_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE contact_messages (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 email VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 subject VARCHAR(180) NOT NULL,
 message TEXT NOT NULL,
 admin_reply TEXT NULL,
 replied_at DATETIME NULL,
 status ENUM('New','Read','Closed') NOT NULL DEFAULT 'New',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT IGNORE INTO users (name,email,password,role) VALUES
('Administrator','admin@realestate.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin');
INSERT IGNORE INTO categories (name) VALUES ('Apartament'),('Shtepi'),('Zyre'),('Tokë');
INSERT IGNORE INTO users (name,email,password,role) VALUES
('Demo Shites','seller@realestate.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','agent');
INSERT IGNORE INTO properties (user_id,category_id,title,description,city,address,area_m2,price,latitude,longitude,listing_type,status)
SELECT u.id,c.id,'Apartament modern ne qender','Apartament i ri, 2 dhoma gjumi, kuzhine moderne dhe parking.','Tirane','Bulevardi Bajram Curri',95.00,145000.00,41.3275,19.8187,'Sale','active'
FROM users u JOIN categories c ON c.name='Apartament'
WHERE u.email='seller@realestate.com';
