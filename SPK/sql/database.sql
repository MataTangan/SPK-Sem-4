CREATE DATABASE IF NOT EXISTS spk_laptop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spk_laptop;

CREATE TABLE IF NOT EXISTS laptops (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(100) NOT NULL,
    model VARCHAR(500) NOT NULL,
    harga DECIMAL(15,2) NOT NULL DEFAULT 0,
    rating DECIMAL(6,2) NOT NULL DEFAULT 0,
    ram_gb INT UNSIGNED NOT NULL DEFAULT 0,
    storage_gb INT UNSIGNED NOT NULL DEFAULT 0,
    cpu_cores INT UNSIGNED NOT NULL DEFAULT 0,
    gpu_type TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_brand (brand),
    INDEX idx_harga (harga),
    INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE laptops MODIFY model VARCHAR(500) NOT NULL;

CREATE TABLE IF NOT EXISTS criteria (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    field_key VARCHAR(50) NOT NULL,
    attribute ENUM('benefit', 'cost') NOT NULL DEFAULT 'benefit',
    weight DECIMAL(8,4) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active_order (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO criteria (code, name, field_key, attribute, weight, sort_order, is_active) VALUES
('C1', 'Harga', 'harga', 'cost', 0.30, 1, 1),
('C2', 'Rating', 'rating', 'benefit', 0.15, 2, 1),
('C3', 'RAM', 'ram_gb', 'benefit', 0.15, 3, 1),
('C4', 'Storage', 'storage_gb', 'benefit', 0.15, 4, 1),
('C5', 'Jumlah Core CPU', 'cpu_cores', 'benefit', 0.15, 5, 1),
('C6', 'GPU Type', 'gpu_type', 'benefit', 0.10, 6, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    field_key = VALUES(field_key),
    attribute = VALUES(attribute),
    weight = VALUES(weight),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

-- Import dataset bawaan setelah schema dibuat:
-- 1. Buka aplikasi, jalankan install.php, lalu klik "Install database & import dataset".
-- 2. Atau gunakan fitur upload/import CSV di halaman Data Laptop.
-- File dataset: data/laptop_kriteria_saw_topsis.csv
