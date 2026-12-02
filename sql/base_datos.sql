-- =====================================================
-- Sistema de Control de Stock - Base de datos completa (TP8 a TP11)
-- IES N°11 - Diseño de Interface - TP N°12 (publicación y deploy)
--
-- Pensado para importar en una base YA CREADA (por ejemplo, la que da
-- el servicio de base de datos en la nube): no crea la base ni la selecciona.
-- Borra y vuelve a crear todas las tablas del sistema.
-- Usuarios de prueba: ver README.md (cambiar las contraseñas al publicar).
-- =====================================================
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notificaciones;
DROP TABLE IF EXISTS venta_items;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- TP N°9 - Diseño de Interface - IES N°11
-- Sistema de autenticación y roles de usuario (Control de Stock)
-- =====================================================

-- Tablas del TP8 (si ya las tenés, no se tocan)
CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL,
  categoria_id INT NOT NULL,
  precio DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 5,
  descripcion TEXT,
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO categorias (nombre) VALUES
 ('Almacén'), ('Bebidas'), ('Limpieza'), ('Fiambres'), ('Otros');

INSERT IGNORE INTO productos (codigo, nombre, categoria_id, precio, stock, stock_minimo, descripcion) VALUES
 ('ALM-001', 'Arroz largo fino 1 kg', 1, 1850.00, 40, 10, 'Paquete de 1 kg'),
 ('BEB-001', 'Gaseosa cola 2,25 L', 2, 3200.50, 3, 8, 'Botella descartable'),
 ('LIM-001', 'Detergente 750 ml', 3, 2100.00, 25, 6, NULL),
 ('FIA-001', 'Queso cremoso x kg', 4, 9800.00, 0, 4, 'Venta al corte'),
 ('ALM-002', 'Fideos tirabuzón 500 g', 1, 1250.00, 6, 10, NULL);

-- Tabla de usuarios (contraseñas siempre hasheadas con bcrypt)
DROP TABLE IF EXISTS usuarios;
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  apellido VARCHAR(60) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol ENUM('admin','encargado','empleado','invitado') NOT NULL DEFAULT 'invitado',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuarios de prueba (cambiar las contraseñas en un entorno real)
--   admin@controlstock.local      Admin2026!
--   encargado@controlstock.local  Encargado2026!
--   empleado@controlstock.local   Empleado2026!
--   invitado@controlstock.local   Invitado2026!
INSERT INTO usuarios (nombre, apellido, email, password, rol) VALUES
('Ana', 'Torres', 'admin@controlstock.local', '$2y$10$GE.omlfn0yi2M6TceuBjju7TfcZvxucE/EQOR3THb6p/o33a.CWJ6', 'admin'),
('Luis', 'Pérez', 'encargado@controlstock.local', '$2y$10$9I2JzL43KVR7rUhYxyxox.shfXJDWseBmqxgwmbY.4/fNbt24YB82', 'encargado'),
('María', 'Gómez', 'empleado@controlstock.local', '$2y$10$FgoJZ0.P2gidryaRzamEdOg7sA1W89eHW4zLthFLDGjnxr8836om6', 'empleado'),
('Carlos', 'Ruiz', 'invitado@controlstock.local', '$2y$10$gaaIwt7sbYbcIW8gx4QReuwc4rCKS0eyuW0opHvXOOY9zeIadNcm2', 'invitado');


-- =====================================================
-- TP N°10 - Diseño de Interface - IES N°11
-- Dashboard administrativo con datos dinámicos (ventas)
-- Requisito: haber importado antes usuarios.sql (TP9), que crea
-- productos, categorías y usuarios.
-- =====================================================

DROP TABLE IF EXISTS venta_items;
DROP TABLE IF EXISTS ventas;

CREATE TABLE ventas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  cliente VARCHAR(80) NOT NULL DEFAULT 'Consumidor final',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  INDEX idx_fecha (fecha),
  INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE venta_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  venta_id INT NOT NULL,
  producto_id INT NOT NULL,
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Datos de ejemplo (el vendedor es el usuario Empleado de prueba)
SET @vend = (SELECT id FROM usuarios WHERE email = 'empleado@controlstock.local');

INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Almacén Don Pedro', 'pendiente', NOW() - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 3 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'pendiente', NOW() - INTERVAL 1 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'pendiente', NOW() - INTERVAL 2 DAY - INTERVAL 6 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Restaurante Jujuy', 'pendiente', NOW() - INTERVAL 3 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Restaurante Jujuy', 'entregado', NOW() - INTERVAL 58 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 143 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 141 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 113 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 21 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 116 DAY - INTERVAL 10 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 126 DAY - INTERVAL 3 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 102 DAY - INTERVAL 5 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Almacén Don Pedro', 'cancelado', NOW() - INTERVAL 97 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Restaurante Jujuy', 'entregado', NOW() - INTERVAL 20 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Restaurante Jujuy', 'entregado', NOW() - INTERVAL 143 DAY - INTERVAL 4 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 118 DAY - INTERVAL 10 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 148 DAY - INTERVAL 5 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Almacén Don Pedro', 'entregado', NOW() - INTERVAL 94 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Panadería La Espiga', 'entregado', NOW() - INTERVAL 103 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 128 DAY - INTERVAL 6 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 130 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 126 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 67 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 123 DAY - INTERVAL 0 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 148 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'cancelado', NOW() - INTERVAL 13 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 27 DAY - INTERVAL 6 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Mercadito Central', 'entregado', NOW() - INTERVAL 121 DAY - INTERVAL 3 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Mercadito Central', 'entregado', NOW() - INTERVAL 32 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 121 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Panadería La Espiga', 'entregado', NOW() - INTERVAL 65 DAY - INTERVAL 10 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 79 DAY - INTERVAL 10 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Mercadito Central', 'entregado', NOW() - INTERVAL 129 DAY - INTERVAL 6 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 111 DAY - INTERVAL 4 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Consumidor final', 'entregado', NOW() - INTERVAL 3 DAY - INTERVAL 10 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Mercadito Central', 'entregado', NOW() - INTERVAL 118 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 93 DAY - INTERVAL 4 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 125 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Consumidor final', 'entregado', NOW() - INTERVAL 112 DAY - INTERVAL 0 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Consumidor final', 'entregado', NOW() - INTERVAL 75 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 113 DAY - INTERVAL 8 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Almacén Don Pedro', 'entregado', NOW() - INTERVAL 67 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 109 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 17 DAY - INTERVAL 7 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Almacén Don Pedro', 'entregado', NOW() - INTERVAL 95 DAY - INTERVAL 6 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 38 DAY - INTERVAL 0 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 6 DAY - INTERVAL 0 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Fiambrería Norte', 'entregado', NOW() - INTERVAL 29 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 35 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 40 DAY - INTERVAL 3 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 16 DAY - INTERVAL 1 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Mercadito Central', 'entregado', NOW() - INTERVAL 40 DAY - INTERVAL 0 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 35 DAY - INTERVAL 4 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Juan Martínez', 'entregado', NOW() - INTERVAL 23 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'María López', 'entregado', NOW() - INTERVAL 1 DAY - INTERVAL 5 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 38 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 4, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Consumidor final', 'entregado', NOW() - INTERVAL 32 DAY - INTERVAL 2 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 5, precio FROM productos WHERE codigo = 'FIA-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-002';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 6, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 35 DAY - INTERVAL 3 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Ana Quiroga', 'entregado', NOW() - INTERVAL 31 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 1, precio FROM productos WHERE codigo = 'BEB-001';
INSERT INTO ventas (usuario_id, cliente, estado, fecha) VALUES (@vend, 'Kiosco El Sol', 'entregado', NOW() - INTERVAL 9 DAY - INTERVAL 9 HOUR);
SET @v = LAST_INSERT_ID();
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'ALM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 3, precio FROM productos WHERE codigo = 'LIM-001';
INSERT INTO venta_items (venta_id, producto_id, cantidad, precio_unitario) SELECT @v, id, 2, precio FROM productos WHERE codigo = 'ALM-002';

-- Total de cada venta = suma de sus renglones
UPDATE ventas SET total = (SELECT COALESCE(SUM(cantidad * precio_unitario), 0) FROM venta_items WHERE venta_id = ventas.id);


-- =====================================================
-- TP N°11 - Diseño de Interface - IES N°11
-- Notificaciones en tiempo real con WebSockets
-- Requisito: haber importado antes usuarios.sql (TP9).
-- =====================================================

DROP TABLE IF EXISTS notificaciones;
CREATE TABLE notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,                       -- quién la recibe
  emisor_id INT NULL,                            -- quién la generó (NULL = el sistema)
  tipo ENUM('mensaje','venta','stock','sistema') NOT NULL DEFAULT 'sistema',
  titulo VARCHAR(120) NOT NULL,
  mensaje TEXT NOT NULL,
  url VARCHAR(255) NULL,                         -- página a la que lleva el botón "Ver"
  leida TINYINT(1) NOT NULL DEFAULT 0,
  fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (emisor_id) REFERENCES usuarios(id) ON DELETE SET NULL,
  INDEX idx_destino (usuario_id, leida, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Aviso de bienvenida para cada usuario existente
INSERT INTO notificaciones (usuario_id, tipo, titulo, mensaje, url)
SELECT id, 'sistema', 'Notificaciones activadas',
       'Vas a recibir avisos de ventas, stock bajo y mensajes de tu equipo en tiempo real.', 'notificaciones.php'
FROM usuarios;
