-- ================================================================
-- CORRECCIÓN DE CODIFICACIÓN: nombres de equipos y un usuario
-- guardados con doble codificación (UTF-8 leído como CP437/OEM y
-- vuelto a guardar), ej. "el├®ctrico" en vez de "eléctrico".
-- Verificado registro por registro contra el catálogo real de FORALV.
-- ================================================================

UPDATE equipos SET nombre = 'Cercha metálica de 3 mts' WHERE id = 2;
UPDATE equipos SET nombre = 'Tablero de madera para fundición 0.70x1.40 mts' WHERE id = 3;
UPDATE equipos SET nombre = 'Tablón de madera 0.30x3 metros' WHERE id = 5;
UPDATE equipos SET nombre = 'Planta eléctrica YAMAHA 5200 (110v y 220v)' WHERE id = 6;
UPDATE equipos SET nombre = 'Vibro eléctrico con manguera de 4.5 mts' WHERE id = 8;
UPDATE equipos SET nombre = 'Taladro para demoler concreto eléctrico 110v' WHERE id = 10;
UPDATE equipos SET nombre = 'Mezcladora para concreto 1½ motor 9 hp' WHERE id = 13;
UPDATE equipos SET nombre = 'Pluma grúa 400 kg motor 9 hp a gasolina' WHERE id = 14;
UPDATE equipos SET nombre = 'Vibro eléctrico' WHERE id = 18;

UPDATE equipos SET descripcion = 'Alquiler de parales metálicos para soporte' WHERE id = 1;
UPDATE equipos SET descripcion = 'Alquiler de cercha metálica de 3 mts' WHERE id = 2;
UPDATE equipos SET descripcion = 'Alquiler de tablero de madera para fundición de 0.70 x 1.40 mts' WHERE id = 3;
UPDATE equipos SET descripcion = 'Alquiler de tablón de madera de 0.30 x 3 metros' WHERE id = 5;
UPDATE equipos SET descripcion = 'Alquiler de planta eléctrica YAMAHA 5.200 para 110v y 220v' WHERE id = 6;
UPDATE equipos SET descripcion = 'Alquiler de vibro eléctrico con manguera de 4.5 mts' WHERE id = 8;
UPDATE equipos SET descripcion = 'Alquiler de taladro para demoler concreto eléctrico a 110v' WHERE id = 10;
UPDATE equipos SET descripcion = 'Alquiler de mezcladora para concreto de 1½ con motor de 9 hp' WHERE id = 13;
UPDATE equipos SET descripcion = 'Alquiler de pluma grúa con capacidad de levante de 400 kilos con motor de 9 hp a gasolina' WHERE id = 14;
UPDATE equipos SET descripcion = 'Vibro eléctrico' WHERE id = 18;

UPDATE usuarios SET nombre = 'Yosbelys González' WHERE id = 2;

-- contrato_items guarda una copia de la descripción del equipo al momento de
-- crear el contrato (no una referencia en vivo a equipos.nombre), así que la
-- corrección de arriba no la alcanza. Si tu instalación tiene otras filas con
-- el mismo problema, corrígelas con el mismo patrón (busca '%├%' o '%┬%').
UPDATE contrato_items SET descripcion = 'Tablero de madera para fundición 0.70x1.40 mts' WHERE id = 4;

-- Verificar
SELECT id, nombre, descripcion FROM equipos WHERE id IN (1,2,3,5,6,8,10,13,14,18);
SELECT id, nombre FROM usuarios WHERE id = 2;
SELECT id, contrato_id, descripcion FROM contrato_items WHERE descripcion LIKE '%├%' OR descripcion LIKE '%┬%';
