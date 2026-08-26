-- ══════════════════════════════════════════════════════════════════
-- MIGRACIÓN: Control de Stock y Disponibilidad
-- Ejecutar después de migrations.sql
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- ══════════════════════════════════════════════════════════════════
-- PASO 1: Agregar columnas de stock a equipos
-- ══════════════════════════════════════════════════════════════════

ALTER TABLE equipos
  ADD COLUMN stock_total INT NOT NULL DEFAULT 1 COMMENT 'Unidades físicas que posee FORALV',
  ADD COLUMN unidad_medida VARCHAR(20) DEFAULT 'c/u' COMMENT 'Unidad de medida';

-- ══════════════════════════════════════════════════════════════════
-- PASO 2: Actualizar stock inicial de equipos existentes
-- ══════════════════════════════════════════════════════════════════

-- Equipos masivos: stock alto
UPDATE equipos SET stock_total = 200, unidad_medida = 'c/u' WHERE nombre LIKE '%paral%';
UPDATE equipos SET stock_total = 100, unidad_medida = 'c/u' WHERE nombre LIKE '%cercha%';
UPDATE equipos SET stock_total = 80,  unidad_medida = 'c/u' WHERE nombre LIKE '%tablero%';
UPDATE equipos SET stock_total = 50,  unidad_medida = 'c/u' WHERE nombre LIKE '%andamio%';
UPDATE equipos SET stock_total = 60,  unidad_medida = 'c/u' WHERE nombre LIKE '%tablón%';
UPDATE equipos SET stock_total = 30,  unidad_medida = 'c/u' WHERE nombre LIKE '%formaleta 20%';
UPDATE equipos SET stock_total = 25,  unidad_medida = 'c/u' WHERE nombre LIKE '%formaleta 25%';
UPDATE equipos SET stock_total = 20,  unidad_medida = 'c/u' WHERE nombre LIKE '%formaleta 30%';

-- Equipos únicos o escasos: stock 1-3
UPDATE equipos SET stock_total = 1, unidad_medida = 'c/u' WHERE nombre LIKE '%mezcladora%';
UPDATE equipos SET stock_total = 1, unidad_medida = 'c/u' WHERE nombre LIKE '%pluma grúa%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%planta%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%compresor%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%taladro%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%rana%';
UPDATE equipos SET stock_total = 3, unidad_medida = 'c/u' WHERE nombre LIKE '%vibro%';
UPDATE equipos SET stock_total = 1, unidad_medida = 'c/u' WHERE nombre LIKE '%motobomba%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%roto martillo%';
UPDATE equipos SET stock_total = 1, unidad_medida = 'c/u' WHERE nombre LIKE '%diferencial%';
UPDATE equipos SET stock_total = 2, unidad_medida = 'c/u' WHERE nombre LIKE '%escalera%';
UPDATE equipos SET stock_total = 1, unidad_medida = 'c/u' WHERE nombre LIKE '%cortadora%';

-- ══════════════════════════════════════════════════════════════════
-- PASO 3: Crear vista de disponibilidad en tiempo real
-- ══════════════════════════════════════════════════════════════════

CREATE OR REPLACE VIEW v_disponibilidad_equipos AS
SELECT
    e.id,
    e.nombre,
    e.stock_total,
    e.valor_diario,
    e.estado AS estado_equipo,
    COALESCE(SUM(
        CASE WHEN c.estado = 'activo' THEN ci.cantidad ELSE 0 END
    ), 0) AS en_uso,
    e.stock_total - COALESCE(SUM(
        CASE WHEN c.estado = 'activo' THEN ci.cantidad ELSE 0 END
    ), 0) AS disponible,
    -- Porcentaje de disponibilidad
    ROUND(
        (e.stock_total - COALESCE(SUM(
            CASE WHEN c.estado = 'activo' THEN ci.cantidad ELSE 0 END
        ), 0)) * 100.0 / e.stock_total,
        2
    ) AS porcentaje_disponible
FROM equipos e
LEFT JOIN contrato_items ci ON ci.equipo_id = e.id
LEFT JOIN contratos c ON c.id = ci.contrato_id
WHERE e.activo = 1
GROUP BY e.id, e.nombre, e.stock_total, e.valor_diario, e.estado;

-- ══════════════════════════════════════════════════════════════════
-- VERIFICACIÓN
-- ══════════════════════════════════════════════════════════════════

-- Consultar disponibilidad actual
-- SELECT * FROM v_disponibilidad_equipos ORDER BY disponible ASC;
