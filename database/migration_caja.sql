-- ══════════════════════════════════════════════════════════════════
-- MIGRACIÓN: Cierre de Caja Diario
-- Ejecutar después de migration_stock.sql
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: cajas
-- Registro de cajas por día
-- ══════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS cajas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATE UNIQUE NOT NULL,
  estado ENUM('abierta','cerrada') DEFAULT 'abierta',
  saldo_inicial DECIMAL(12,2) DEFAULT 0 COMMENT 'Saldo de arrastre del día anterior',
  total_ingresos DECIMAL(12,2) DEFAULT 0 COMMENT 'Suma de todos los ingresos',
  total_egresos DECIMAL(12,2) DEFAULT 0 COMMENT 'Suma de todos los egresos',
  saldo_final DECIMAL(12,2) DEFAULT 0 COMMENT 'Saldo inicial + ingresos - egresos',
  notas TEXT COMMENT 'Observaciones del cierre',
  cerrada_por INT COMMENT 'Usuario que cerró la caja',
  cerrada_at TIMESTAMP NULL COMMENT 'Fecha y hora del cierre',
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cerrada_por) REFERENCES usuarios(id),
  FOREIGN KEY (created_by) REFERENCES usuarios(id),
  INDEX idx_fecha (fecha),
  INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: caja_movimientos
-- Movimientos individuales de la caja (ingresos y egresos)
-- ══════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS caja_movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  caja_id INT NOT NULL,
  tipo ENUM('ingreso','egreso') NOT NULL,
  concepto VARCHAR(300) NOT NULL,
  -- Relaciones opcionales para trazabilidad
  cuenta_cobro_id INT NULL COMMENT 'Si el movimiento proviene de una cuenta de cobro',
  contrato_id INT NULL COMMENT 'Si el movimiento está relacionado con un contrato',
  cliente_id INT NULL COMMENT 'Cliente relacionado con el movimiento',
  valor DECIMAL(12,2) NOT NULL,
  metodo_pago ENUM('efectivo','transferencia','nequi','daviplata','cheque','otro') DEFAULT 'efectivo',
  referencia VARCHAR(100) COMMENT 'Número de transferencia, cheque, etc.',
  notas TEXT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
  FOREIGN KEY (cuenta_cobro_id) REFERENCES cuentas_cobro(id) ON DELETE SET NULL,
  FOREIGN KEY (contrato_id) REFERENCES contratos(id) ON DELETE SET NULL,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES usuarios(id),
  INDEX idx_caja (caja_id),
  INDEX idx_tipo (tipo),
  INDEX idx_fecha (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- VISTA: Resumen de movimientos del día
-- ══════════════════════════════════════════════════════════════════

CREATE OR REPLACE VIEW v_caja_resumen AS
SELECT
    c.id AS caja_id,
    c.fecha,
    c.estado,
    c.saldo_inicial,
    COUNT(cm.id) AS total_movimientos,
    COALESCE(SUM(CASE WHEN cm.tipo = 'ingreso' THEN cm.valor ELSE 0 END), 0) AS ingresos,
    COALESCE(SUM(CASE WHEN cm.tipo = 'egreso' THEN cm.valor ELSE 0 END), 0) AS egresos,
    c.saldo_final,
    c.cerrada_por,
    c.cerrada_at,
    u.nombre AS cerrada_por_nombre
FROM cajas c
LEFT JOIN caja_movimientos cm ON cm.caja_id = c.id
LEFT JOIN usuarios u ON u.id = c.cerrada_por
GROUP BY c.id, c.fecha, c.estado, c.saldo_inicial, c.saldo_final,
         c.cerrada_por, c.cerrada_at, u.nombre
ORDER BY c.fecha DESC;
