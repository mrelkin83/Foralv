-- ================================================================
-- MIGRACIÓN: Firma electrónica de contratos (Fase 3 (seguridad))
-- Agrega contrato_firmas.copia_intentos (límite de intentos de cédula en el enlace de copia).
-- Idempotente: no falla si la columna ya existe.
-- ================================================================

SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'contrato_firmas'
    AND COLUMN_NAME = 'copia_intentos'
);

SET @ddl := IF(@existe = 0,
  'ALTER TABLE contrato_firmas ADD COLUMN copia_intentos TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER copia_path',
  'SELECT 1');

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Columna copia_intentos lista.' as mensaje;
