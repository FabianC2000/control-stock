-- =====================================================
-- TP N°10 - Diseño de Interface - IES N°11
-- Dashboard administrativo con datos dinámicos (ventas)
-- Requisito: haber importado antes control_stock_tp8_tp9.sql (TP8 + TP9), que crea
-- productos, categorías y usuarios.
-- =====================================================
SET NAMES utf8mb4;
USE control_stock;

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
