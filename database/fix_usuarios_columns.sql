-- ══════════════════════════════════════════════════════════════════
-- MIGRACIÓN: Agregar campos de Usuario y Teléfono a la tabla usuarios
-- Ejecutar si no puede ingresar con usuario o teléfono en el servidor
-- ══════════════════════════════════════════════════════════════════

-- Usar la base de datos configurada
-- USE u862006659_foralv; 

ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS nombre_usuario VARCHAR(50) UNIQUE AFTER email,
ADD COLUMN IF NOT EXISTS telefono VARCHAR(20) AFTER nombre_usuario;

-- Crear índices para mejorar la velocidad de búsqueda en el login
CREATE INDEX IF NOT EXISTS idx_nombre_usuario ON usuarios(nombre_usuario);
CREATE INDEX IF NOT EXISTS idx_telefono ON usuarios(telefono);

-- Mensaje de éxito
SELECT 'Columnas nombre_usuario y telefono verificadas/agregadas con éxito' as mensaje;
