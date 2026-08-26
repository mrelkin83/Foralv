-- ================================================================
-- MIGRACIÓN: Contratos Indefinidos / Abiertos
-- Permite contratos sin fecha de fin (abiertos) que se liquidan
-- cuando se devuelve la herramienta/equipo.
-- ================================================================

USE u862006659_foralv;

-- 1. Permitir que fecha_fin sea NULL (para contratos indefinidos)
ALTER TABLE contratos
MODIFY COLUMN fecha_fin DATE NULL;

-- 2. Agregar tipo_duracion: fijo o indefinido
ALTER TABLE contratos
ADD COLUMN tipo_duracion ENUM('fijo','indefinido') DEFAULT 'fijo' AFTER fecha_fin;

-- 3. Agregar fecha de liquidación (cuándo se cerró el contrato indefinido)
ALTER TABLE contratos
ADD COLUMN fecha_liquidacion DATE NULL AFTER tipo_duracion;

-- 4. Agregar valor liquidado (monto calculado al cerrar)
ALTER TABLE contratos
ADD COLUMN valor_liquidado DECIMAL(12,2) NULL AFTER fecha_liquidacion;

-- 5. Actualizar contratos existentes a tipo 'fijo'
UPDATE contratos SET tipo_duracion = 'fijo' WHERE tipo_duracion IS NULL;

SELECT 'Migración de contratos indefinidos completada.' as mensaje;
