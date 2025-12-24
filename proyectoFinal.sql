CREATE DATABASE proyectoFinal;
USE proyectoFinal;

CREATE TABLE USUARIOS (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    correo VARCHAR(150) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    nivel_acceso ENUM('empleado', 'administrador', 'gerente') NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE CLIENTE (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    direccion TEXT,
    fecha_nacimiento DATE,
    telefono VARCHAR(15),
    email VARCHAR(150)
);

CREATE TABLE MODO_PAGO (
    num_pago INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    otros_detalles TEXT
);

CREATE TABLE FACTURA (
    num_factura INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    num_pago INT NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES CLIENTE(id_cliente),
    FOREIGN KEY (num_pago) REFERENCES MODO_PAGO(num_pago)
);

CREATE TABLE CATEGORIA (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT
);

CREATE TABLE PRODUCTO (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL,
    descripcion VARCHAR(150) NOT NULL,
    imgURL VARCHAR(100) NOT NULL,
    id_categoria INT NOT NULL,
    FOREIGN KEY (id_categoria) REFERENCES CATEGORIA(id_categoria)
);

CREATE TABLE DETALLE (
    num_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_factura INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_factura) REFERENCES FACTURA(num_factura),
    FOREIGN KEY (id_producto) REFERENCES PRODUCTO(id_producto)
);

INSERT INTO USUARIOS (correo, contrasena, nivel_acceso)
VALUES 
('empleado@empresa.com', '123456', 'empleado'),
('admin@empresa.com', '123456', 'administrador'),
('gerente@empresa.com', '123456', 'gerente');

INSERT INTO CLIENTE (nombre, apellido, direccion, fecha_nacimiento, telefono, email) VALUES
('Juan', 'Pérez', 'Av. Principal 123', '1990-05-15', '5551234567', 'juan.perez@email.com'),
('María', 'Gómez', 'Calle Secundaria 456', '1985-08-22', '5557654321', 'maria.gomez@email.com'),
('Carlos', 'Rodríguez', 'Boulevard Norte 789', '1995-03-10', '5559876543', 'carlos.rod@email.com'),
('Ana', 'Martínez', 'Calle Sur 321', '1988-11-30', '5554567890', 'ana.martinez@email.com'),
('Luis', 'García', 'Av. Central 654', '1992-07-18', '5552345678', 'luis.garcia@email.com'),
('Sofía', 'López', 'Calle Este 987', '1993-09-25', '5558765432', 'sofia.lopez@email.com'),
('Pedro', 'Sánchez', 'Av. Oeste 159', '1987-12-05', '5553456789', 'pedro.sanchez@email.com'),
('Laura', 'Díaz', 'Calle Norte 753', '1991-04-20', '5555678901', 'laura.diaz@email.com'),
('Miguel', 'Torres', 'Av. Sur 951', '1989-06-15', '5556789012', 'miguel.torres@email.com'),
('Elena', 'Hernández', 'Calle 10 357', '1994-02-28', '5557890123', 'elena.hernandez@email.com'),
('Jorge', 'Flores', 'Av. 20 468', '1986-10-12', '5558901234', 'jorge.flores@email.com'),
('Patricia', 'Vargas', 'Calle 30 579', '1996-01-07', '5559012345', 'patricia.vargas@email.com'),
('Ricardo', 'Castro', 'Av. 40 680', '1997-08-19', '5550123456', 'ricardo.castro@email.com'),
('Isabel', 'Morales', 'Calle 50 791', '1984-03-22', '5551234509', 'isabel.morales@email.com'),
('Fernando', 'Ortiz', 'Av. 60 802', '1998-05-30', '5552345601', 'fernando.ortiz@email.com'),
('Gabriela', 'Silva', 'Calle 70 913', '1983-07-14', '5553456702', 'gabriela.silva@email.com'),
('Oscar', 'Mendoza', 'Av. 80 124', '1999-09-08', '5554567803', 'oscar.mendoza@email.com'),
('Diana', 'Reyes', 'Calle 90 235', '1982-11-11', '5555678904', 'diana.reyes@email.com'),
('Roberto', 'Jiménez', 'Av. 100 346', '2000-12-24', '5556789015', 'roberto.jimenez@email.com'),
('Lucía', 'Gutiérrez', 'Calle 110 457', '1981-04-17', '5557890126', 'lucia.gutierrez@email.com');

INSERT INTO MODO_PAGO (nombre, otros_detalles) VALUES
('Efectivo', 'Pago en moneda local en efectivo'),
('QR', 'Pago mediante código QR con apps móviles');

INSERT INTO FACTURA (id_cliente, num_pago, fecha) VALUES
(1, 1, '2024-12-01 10:00:00'),
(2, 2, '2024-12-02 11:15:00'),
(3, 1, '2024-12-03 14:30:00'),
(4, 2, '2024-12-04 09:45:00'),
(5, 1, '2024-12-05 16:20:00'),
(6, 2, '2024-12-06 12:10:00'),
(7, 1, '2024-12-07 08:50:00'),
(8, 2, '2024-12-08 17:40:00'),
(9, 1, '2024-12-09 19:30:00');

INSERT INTO CATEGORIA (nombre, descripcion) VALUES
('Laptops', 'Computadoras portátiles de diferentes marcas'),
('Componentes PC', 'Partes para armar computadoras'),
('Periféricos', 'Dispositivos de entrada/salida'),
('Software', 'Programas y sistemas operativos'),
('Almacenamiento', 'Discos duros y unidades SSD'),
('Redes', 'Equipos de conectividad'),
('Impresión', 'Impresoras y suministros'),
('Gaming', 'Productos para videojuegos'),
('Monitores', 'Pantallas y displays'),
('Audio', 'Equipos de sonido'),
('Seguridad', 'Productos de seguridad informática'),
('Accesorios', 'Complementos varios'),
('Servidores', 'Equipos para centros de datos'),
('Tablets', 'Dispositivos tablet'),
('Celulares', 'Teléfonos inteligentes'),
('Smart Home', 'Dispositivos para hogar inteligente'),
('Cables', 'Cables y conectores'),
('Energía', 'UPS y reguladores de voltaje'),
('Refrigeración', 'Sistemas de enfriamiento'),
('Workstations', 'Equipos para trabajo especializado');

INSERT INTO PRODUCTO (nombre, precio, stock, descripcion, imgURL, id_categoria) VALUES
('Laptop HP Pavilion 15', 899.99, 25, 'Laptop HP con i5, 8GB RAM, 512GB SSD', 'https://m.media-amazon.com/images/I/71S8U9VzLTL._AC_SL1500_.jpg', 1),
('Laptop Dell XPS 13', 1299.99, 15, 'Laptop Dell con i7, 16GB RAM, 1TB SSD', 'https://m.media-amazon.com/images/I/71LXY0hXJVL._AC_SL1500_.jpg', 1),
('MacBook Air M1', 999.99, 20, 'Apple MacBook Air con chip M1, 8GB RAM', 'https://m.media-amazon.com/images/I/71vFKBpKakL._AC_SL1500_.jpg', 1),
('Intel Core i9-12900K', 599.99, 30, 'Procesador Intel Core i9 16 núcleos', 'https://m.media-amazon.com/images/I/61H4IG6VxQL._AC_SL1500_.jpg', 2),
('NVIDIA RTX 3080', 799.99, 10, 'Tarjeta gráfica NVIDIA RTX 3080 10GB', 'https://m.media-amazon.com/images/I/71zAjGQj5BL._AC_SL1500_.jpg', 2),
('Monitor Dell 27" 4K', 399.99, 18, 'Monitor Dell UltraSharp 27" 4K UHD', 'https://m.media-amazon.com/images/I/81QpkIctqPL._AC_SL1500_.jpg', 9),
('Teclado Corsair K95', 179.99, 22, 'Teclado mecánico gaming RGB', 'https://m.media-amazon.com/images/I/71WjXdc3UIL._AC_SL1500_.jpg', 3),
('Mouse Logitech MX Master', 99.99, 35, 'Mouse inalámbrico avanzado', 'https://m.media-amazon.com/images/I/61xKiCADaJL._AC_SL1500_.jpg', 3),
('Windows 11 Pro', 199.99, 50, 'Licencia Windows 11 Professional', 'https://m.media-amazon.com/images/I/61qL1h0D1RL._AC_SL1500_.jpg', 4),
('Office 2021', 249.99, 40, 'Suite Microsoft Office 2021', 'https://m.media-amazon.com/images/I/61q5+7KLN5L._AC_SL1500_.jpg', 4),
('Disco SSD Samsung 1TB', 129.99, 28, 'Disco sólido Samsung 1TB', 'https://m.media-amazon.com/images/I/71w9Q9XwTlL._AC_SL1500_.jpg', 5),
('Router TP-Link Archer', 89.99, 32, 'Router WiFi 6 AX3000', 'https://m.media-amazon.com/images/I/61WkTK6yqjL._AC_SL1500_.jpg', 6),
('Impresora Epson EcoTank', 299.99, 12, 'Impresora de tanque de tinta', 'https://m.media-amazon.com/images/I/71SXfXpXDwL._AC_SL1500_.jpg', 7),
('Silla Gaming Razer', 249.99, 8, 'Silla ergonómica para gamers', 'https://m.media-amazon.com/images/I/61tL5e8QqVL._AC_SL1500_.jpg', 8),
('Webcam Logitech C920', 69.99, 25, 'Webcam HD con micrófono', 'https://m.media-amazon.com/images/I/71iNwni9TsL._AC_SL1500_.jpg', 3),
('UPS APC 1500VA', 199.99, 10, 'Batería para PC y equipos', 'https://m.media-amazon.com/images/I/71ZxK+gC5RL._AC_SL1500_.jpg', 18),
('Cooler Master Hyper 212', 39.99, 40, 'Ventilador para CPU', 'https://m.media-amazon.com/images/I/71wSZdWZQhL._AC_SL1500_.jpg', 19),
('Tablet Samsung Galaxy S7', 449.99, 15, 'Tablet Android de 11"', 'https://m.media-amazon.com/images/I/71KCwNV6MuL._AC_SL1500_.jpg', 14),
('Smartphone Xiaomi Redmi Note', 299.99, 20, 'Teléfono 128GB, 6GB RAM', 'https://m.media-amazon.com/images/I/71LRBrbL1GL._AC_SL1500_.jpg', 15),
('Google Nest Mini', 49.99, 30, 'Altavoz inteligente Google', 'https://m.media-amazon.com/images/I/71I+7S+WDmL._AC_SL1500_.jpg', 16);

INSERT INTO DETALLE (id_factura, id_producto, cantidad, precio) VALUES
(1, 1, 2, 599.99),
(2, 2, 5, 19.99),
(3, 3, 10, 4.99),
(4, 4, 1, 29.99),
(5, 5, 3, 14.99),
(6, 6, 2, 24.99),
(7, 7, 4, 9.99),
(8, 8, 1, 899.99),
(9, 9, 6, 12.99);