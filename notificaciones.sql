-- =====================================================
-- TP N°11 - Diseño de Interface - IES N°11
-- Notificaciones en tiempo real con WebSockets
-- Requisito: haber importado antes control_stock_tp8_tp9.sql y ventas.sql (TP10).
-- =====================================================
SET NAMES utf8mb4;
USE control_stock;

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
