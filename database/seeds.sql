-- ══════════════════════════════════════════════════════════════════
-- FORALV - Datos iniciales (seeds)
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- ══════════════════════════════════════════════════════════════════
-- USUARIOS
-- ══════════════════════════════════════════════════════════════════
-- Genera tu propio hash antes de insertar (no reutilices un hash publicado):
--   php -r "echo password_hash('TU_CONTRASEÑA', PASSWORD_DEFAULT), PHP_EOL;"
INSERT INTO usuarios (nombre, email, password, rol, activo) VALUES
('Administrador FORALV', 'admin@foralv.co', '$2y$10$REEMPLAZA_CON_TU_PROPIO_HASH', 'admin', 1),
('Yosbelys González', 'yosbelyssanguino209@gmail.com', '$2y$10$REEMPLAZA_CON_TU_PROPIO_HASH', 'operador', 1);

-- ══════════════════════════════════════════════════════════════════
-- EQUIPOS - Catálogo completo de FORALV
-- ══════════════════════════════════════════════════════════════════
INSERT INTO equipos (nombre, descripcion, valor_diario, valor_semanal, valor_mensual, valor_reposicion, estado) VALUES
('Paral metálico para soporte',
 'Alquiler de parales metálicos para soporte',
 800.00, 4800.00, 19200.00, 0, 'disponible'),

('Cercha metálica de 3 mts',
 'Alquiler de cercha metálica de 3 mts',
 800.00, 4800.00, 19200.00, 0, 'disponible'),

('Tablero de madera para fundición 0.70x1.40 mts',
 'Alquiler de tablero de madera para fundición de 0.70 x 1.40 mts',
 1400.00, 8400.00, 33600.00, 0, 'disponible'),

('Andamio tubular convencional 1.50x1.50 mts',
 'Alquiler de andamio tubular convencional de 1.50 x 1.50 mts',
 3000.00, 18000.00, 72000.00, 0, 'disponible'),

('Tablón de madera 0.30x3 metros',
 'Alquiler de tablón de madera de 0.30 x 3 metros',
 3000.00, 18000.00, 72000.00, 0, 'disponible'),

('Planta eléctrica YAMAHA 5200 (110v y 220v)',
 'Alquiler de planta eléctrica YAMAHA 5.200 para 110v y 220v',
 80000.00, 480000.00, 1920000.00, 0, 'disponible'),

('Compresor RANGER 100 psi (con pistola y manguera)',
 'Alquiler de compresor RANGER de 100 psi a 110v (con pistola y manguera)',
 40000.00, 240000.00, 960000.00, 0, 'disponible'),

('Vibro eléctrico con manguera de 4.5 mts',
 'Alquiler de vibro eléctrico con manguera de 4.5 mts',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Motobomba 2x2 con manguera de succión 2x3 mts',
 'Alquiler de motobomba de 2x2 con manguera de succión de 2x3 mts',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Taladro para demoler concreto eléctrico 110v',
 'Alquiler de taladro para demoler concreto eléctrico a 110v',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Roto martillo para demoler y perforar 110v',
 'Alquiler de roto martillo para demoler y perforar a 110v',
 40000.00, 240000.00, 960000.00, 0, 'disponible'),

('Rana compactadora motor 6.5 hp a gasolina',
 'Alquiler de rana compactadora con motor de 6.5 hp a gasolina',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Mezcladora para concreto 1½ motor 9 hp',
 'Alquiler de mezcladora para concreto de 1½ con motor de 9 hp',
 80000.00, 480000.00, 1920000.00, 0, 'disponible'),

('Pluma grúa 400 kg motor 9 hp a gasolina',
 'Alquiler de pluma grúa con capacidad de levante de 400 kilos con motor de 9 hp a gasolina',
 120000.00, 720000.00, 2880000.00, 0, 'disponible'),

('Escalera expandible dieléctrica 5 mts',
 'Alquiler de escalera expandible dieléctrica capacidad de salida 5 mts',
 20000.00, 120000.00, 480000.00, 0, 'disponible'),

('Formaleta para columnas 20x20x3 mts con bisel',
 'Alquiler formaletas para columnas de 20x20x3 mts con bisel',
 20000.00, 120000.00, 480000.00, 0, 'disponible'),

('Rana diesel grande',
 'Rana diesel grande',
 80000.00, 480000.00, 1920000.00, 0, 'disponible'),

('Vibro eléctrico',
 'Vibro eléctrico',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Vibro gasolina 6.5 HP',
 'Vibro gasolina 6.5 HP',
 60000.00, 360000.00, 1440000.00, 0, 'disponible'),

('Formaleta para columnas 25x25x3 mts con bisel',
 'Alquiler de formaleta para columnas de 25x25x3 mts con bisel',
 25000.00, 150000.00, 600000.00, 0, 'disponible'),

('Formaleta para columnas 30x30x3 mts con bisel',
 'Formaleta para columnas de 30x30x3 mts con bisel',
 30000.00, 180000.00, 720000.00, 0, 'disponible'),

('Diferencial con cadena y rachet 3.200 kg',
 'Alquiler de diferencial con cadena y rachet de capacidad de levante de 3.200 kilos',
 40000.00, 240000.00, 960000.00, 0, 'disponible'),

('Cortadora para baldosas 40 y 60 cm',
 'Alquiler de cortadora para baldosas de 40 y 60 cm',
 20000.00, 120000.00, 480000.00, 0, 'disponible');

-- ══════════════════════════════════════════════════════════════════
-- CLIENTES DE EJEMPLO
-- ══════════════════════════════════════════════════════════════════
INSERT INTO clientes (nombre, tipo_doc, numero_doc, telefono, email, direccion, ciudad, activo) VALUES
('CONSTRUCTORA ARAUCA S.A.S.', 'NIT', '900123456-7', '3101234567', 'info@constructoraarauca.com', 'Calle 15 # 20-30', 'Arauca', 1),
('Juan Carlos Pérez García', 'CC', '17123456', '3209876543', 'jcperez@gmail.com', 'Carrera 10 # 5-15', 'Arauca', 1),
('María Fernanda Rojas', 'CC', '52987654', '3158765432', 'mfrojas@hotmail.com', 'Calle 8 # 12-20', 'Arauca', 1);
