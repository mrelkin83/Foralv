-- ══════════════════════════════════════════════════════════════════
-- MIGRACIÓN: Funciones de Super Administrador
-- Agrega campos y tablas para funcionalidades avanzadas de admin
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- Agregar segunda clave para operaciones críticas del admin
ALTER TABLE usuarios
ADD COLUMN segunda_clave VARCHAR(255) DEFAULT NULL COMMENT 'Clave secundaria para eliminar registros',
ADD COLUMN puede_eliminar TINYINT(1) DEFAULT 0 COMMENT 'Permiso para eliminar registros',
ADD COLUMN puede_gestionar_usuarios TINYINT(1) DEFAULT 0 COMMENT 'Permiso para gestionar usuarios',
ADD COLUMN ultimo_cambio_password TIMESTAMP NULL DEFAULT NULL COMMENT 'Última vez que cambió su contraseña';

-- Tabla de auditoría para eliminaciones
CREATE TABLE IF NOT EXISTS auditoria_eliminaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tabla VARCHAR(50) NOT NULL COMMENT 'Nombre de la tabla',
  registro_id INT NOT NULL COMMENT 'ID del registro eliminado',
  datos_eliminados TEXT COMMENT 'JSON con los datos del registro eliminado',
  razon VARCHAR(500) COMMENT 'Razón de la eliminación',
  eliminado_por INT NOT NULL COMMENT 'ID del usuario que eliminó',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_tabla (tabla),
  INDEX idx_eliminado_por (eliminado_por),
  FOREIGN KEY (eliminado_por) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de intentos de acceso con segunda clave
CREATE TABLE IF NOT EXISTS intentos_segunda_clave (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  operacion VARCHAR(100) NOT NULL COMMENT 'Tipo de operación intentada',
  exitoso TINYINT(1) DEFAULT 0,
  ip_address VARCHAR(45),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  INDEX idx_usuario (usuario_id),
  INDEX idx_fecha (created_at),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dar permisos completos al administrador principal (ID = 1)
UPDATE usuarios
SET
    puede_eliminar = 1,
    puede_gestionar_usuarios = 1,
    rol = 'admin'
WHERE id = 1;

-- Comentarios informativos
SELECT 'Migración completada: Funciones de super admin agregadas' as mensaje;
SELECT CONCAT('Usuario admin (ID=1) actualizado con permisos completos') as mensaje;
