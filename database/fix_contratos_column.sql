-- ══════════════════════════════════════════════════════════════════
-- Fix: Agregar columna valor_total a tabla contratos
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- Agregar columna valor_total si no existe
ALTER TABLE contratos
ADD COLUMN IF NOT EXISTS valor_total DECIMAL(12,2) DEFAULT 0 AFTER valor_comercial_total;

-- Opcionalmente, copiar datos de canon a valor_total si existen contratos
UPDATE contratos SET valor_total = canon WHERE valor_total = 0 AND canon > 0;
