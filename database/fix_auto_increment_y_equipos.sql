-- ================================================================
-- FIX: Reparar auto_increment y equipos (versión simple)
-- Ejecutar UNA consulta a la vez
-- ================================================================

USE u862006659_foralv;

-- Paso 1: Resetear equipos
UPDATE equipos SET estado = 'disponible';

-- Paso 2: Arrendados = solo contratos activos reales
UPDATE equipos e
JOIN contrato_items ci ON ci.equipo_id = e.id
JOIN contratos c ON c.id = ci.contrato_id AND c.estado = 'activo'
SET e.estado = 'arrendado';

-- Paso 3: Ajustar auto_increment clientes
SET @n = (SELECT COALESCE(MAX(id),0)+1 FROM clientes);
SET @s = CONCAT('ALTER TABLE clientes AUTO_INCREMENT = ', @n);
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Paso 4: Ajustar auto_increment contratos
SET @n = (SELECT COALESCE(MAX(id),0)+1 FROM contratos);
SET @s = CONCAT('ALTER TABLE contratos AUTO_INCREMENT = ', @n);
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;

-- Paso 5: Ajustar auto_increment equipos
SET @n = (SELECT COALESCE(MAX(id),0)+1 FROM equipos);
SET @s = CONCAT('ALTER TABLE equipos AUTO_INCREMENT = ', @n);
PREPARE p FROM @s; EXECUTE p; DEALLOCATE PREPARE p;
