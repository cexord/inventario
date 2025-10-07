-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS ad_inventory;
USE ad_inventory;

-- Tabla de usuarios
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    full_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de categorías principales
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de subcategorías
CREATE TABLE subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Tabla de productos
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    subcategory_id INT,
    current_stock INT DEFAULT 0,
    min_stock INT DEFAULT 0,
    image_path VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subcategory_id) REFERENCES subcategories(id) ON DELETE SET NULL
);

-- Insertar categorías principales
INSERT INTO categories (name, description) VALUES 
('Gigantografía', 'Productos para gigantografía'),
('Impresión digital', 'Productos para impresión digital');

-- Insertar subcategorías para Gigantografía
INSERT INTO subcategories (category_id, name, description) VALUES 
(1, 'Lona 3.20mtrs', ''),
(1, 'Lona 1.80mtrs', ''),
(1, 'Lona 1.60mtrs', ''),
(1, 'Lona 1.40mtrs', ''),
(1, 'Lona 1.00mtrs', ''),
(1, 'Lona Blackout 3.20mtrs', ''),
(1, 'Lona Blackout 1.80mtrs', ''),
(1, 'Lona Blackout 1.60mtrs', ''),
(1, 'Lona Blackout 1.40mtrs', ''),
(1, 'Lona Blackout 1.00mtrs', ''),
(1, 'Vinil pega Blanca 1.37mtrs', ''),
(1, 'Vinil pega Blackout 1.37mtrs', ''),
(1, 'Microperforado 1.37mtrs', ''),
(1, 'Microperforado 1.50mtrs', ''),
(1, 'Roll up 0.85x200mtrs', ''),
(1, 'Pendon Araña 0.60x1.60mtrs', ''),
(1, 'Pendon Araña 0.80x1.80mtrs', ''),
(1, 'Stand Publicitario PVC', ''),
(1, 'Photoprint 1.20mtrs', ''),
(1, 'Vinil Imantado 0.60mtrs', ''),
(1, 'Lamina de Acrilico Transparente 3mm', ''),
(1, 'Lamina de Acrilico Transparente 5mm', ''),
(1, 'Lamina de Acrilico Transparente 8mm', ''),
(1, 'Lamina de Acrilico Transparente 9mm', ''),
(1, 'Lamina de Acrilico Blanco 3mm', ''),
(1, 'Lamina de Acrilico Negro 3mm', ''),
(1, 'Lamina de Acrilico Rojo 3mm', ''),
(1, 'Lamina de Acrilico Azul 3mm', ''),
(1, 'Lamina de PVC 3mm', ''),
(1, 'Lamina de PVC 5mm', ''),
(1, 'Lamina de PVC 9mm', ''),
(1, 'Tinta Nutec Cian', ''),
(1, 'Tinta Nutec Magenta', ''),
(1, 'Tinta Nutec Amarilla', ''),
(1, 'Tinta Nutec Negra', ''),
(1, 'Tinta Mimaki Cian', ''),
(1, 'Tinta Mimaki Magenta', ''),
(1, 'Tinta Mimaki Amarilla', ''),
(1, 'Tinta Mimaki Negra', ''),
(1, 'Tinta Mimaki Blanca', '');

-- Insertar subcategorías para Impresión digital
INSERT INTO subcategories (category_id, name, description) VALUES 
(2, 'Glase 150', ''),
(2, 'Glase 250', ''),
(2, 'Glase 300', ''),
(2, 'Glase 350', ''),
(2, 'Lito Adhesivo Arclad', ''),
(2, 'Polipropileno P4', ''),
(2, 'Toner Cian', ''),
(2, 'Toner Magenta', ''),
(2, 'Toner Amarillo', ''),
(2, 'Toner Negro', '');

-- Insertar un usuario administrador y uno normal (contraseña: password123)
INSERT INTO users (username, password, role, full_name) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrador Principal'),
('usuario', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'Usuario Normal');