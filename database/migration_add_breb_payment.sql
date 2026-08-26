-- ══════════════════════════════════════════════════════════════════
-- MIGRACIÓN: Agregar método de pago "bre-b" a caja_movimientos
-- Fecha: 2026-03-28
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- Modificar el ENUM de metodo_pago para incluir 'bre-b'
ALTER TABLE caja_movimientos
MODIFY COLUMN metodo_pago ENUM('efectivo','transferencia','nequi','daviplata','bre-b','cheque','otro') DEFAULT 'efectivo';
