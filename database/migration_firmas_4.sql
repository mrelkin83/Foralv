-- ================================================================
-- MIGRACIÓN: Firma electrónica de contratos (Fase 4)
-- Agrega contrato_firmas.copia_modo (cómo se generó el PDF: cloudconvert | basico).
-- Idempotente: no falla si la columna ya existe.
-- ================================================================

SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'contrato_firmas'
    AND COLUMN_NAME = 'copia_modo'
);

SET @ddl := IF(@existe = 0,
  'ALTER TABLE contrato_firmas ADD COLUMN copia_modo ENUM(''cloudconvert'',''basico'') NULL AFTER copia_path',
  'SELECT 1');

PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SELECT 'Columna copia_modo lista.' as mensaje;
