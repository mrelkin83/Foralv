-- ================================================================
-- RESET DE SEGUNDA CLAVE DE SEGURIDAD (script de emergencia)
-- Genera SIEMPRE un hash nuevo antes de ejecutar esto — no reutilices
-- un hash publicado en ningún repositorio o documento.
--
-- 1. Genera un hash fresco en tu propia terminal:
--      php -r "echo password_hash('TU_NUEVA_SEGUNDA_CLAVE', PASSWORD_DEFAULT), PHP_EOL;"
-- 2. Sustituye el placeholder de abajo por ese hash.
-- 3. Ejecuta este script en phpMyAdmin o consola MySQL.
-- ================================================================

USE u862006659_foralv;

UPDATE usuarios
SET segunda_clave = '$2y$10$REEMPLAZA_CON_HASH_DE_TU_NUEVA_SEGUNDA_CLAVE'
WHERE rol = 'admin'
   OR id = 1
LIMIT 1;

-- Verificar
SELECT id, nombre, email, rol,
       CASE WHEN segunda_clave IS NOT NULL THEN 'Configurada' ELSE 'No configurada' END AS estado_segunda_clave
FROM usuarios
WHERE rol = 'admin' OR id = 1;
