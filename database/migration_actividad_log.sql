-- ================================================================
-- MIGRACIÓN: Tabla de Auditoría (v2 - sin FK problemática)
-- ================================================================

USE u862006659_foralv;

CREATE TABLE IF NOT EXISTS actividad_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  accion ENUM('crear','editar','eliminar','liquidar','renovar') NOT NULL,
  modulo VARCHAR(50) NOT NULL,
  registro_id INT NULL,
  descripcion VARCHAR(500) NOT NULL,
  datos_json TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_usuario (usuario_id),
  INDEX idx_accion (accion),
  INDEX idx_modulo (modulo),
  INDEX idx_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'Tabla actividad_log creada.' as mensaje;
