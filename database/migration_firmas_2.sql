-- ================================================================
-- MIGRACIÓN: Firma electrónica de contratos (Fase 2)
-- Agrega contrato_firmas.intentos_fallidos (límite de intentos de cédula).
-- Idempotente: no falla si la columna ya existe.
-- ================================================================

SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'contrato_firmas'
    AND COLUMN_NAME = 'intentos_fallidos'
);

SET @ddl := IF(@existe = 0,
  'ALTER TABLE contrato_firmas ADD COLUMN intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER doc_verificado',
  'SELECT 1');

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Columna intentos_fallidos lista.' as mensaje;
