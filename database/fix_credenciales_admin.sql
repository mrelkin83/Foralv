-- ================================================================
-- RESET DE CONTRASEÑA Y SEGUNDA CLAVE DEL ADMIN (script de emergencia)
-- Genera SIEMPRE un hash nuevo antes de ejecutar esto — no reutilices
-- un hash publicado en ningún repositorio o documento.
--
-- 1. Genera un hash fresco en tu propia terminal:
--      php -r "echo password_hash('TU_NUEVA_CONTRASEÑA', PASSWORD_DEFAULT), PHP_EOL;"
--      php -r "echo password_hash('TU_NUEVA_SEGUNDA_CLAVE', PASSWORD_DEFAULT), PHP_EOL;"
-- 2. Sustituye los dos placeholders de abajo por esos hashes.
-- 3. Ejecuta este script en phpMyAdmin o consola MySQL.
-- ================================================================

USE u862006659_foralv;

UPDATE usuarios
SET password = '$2y$10$REEMPLAZA_CON_HASH_DE_TU_NUEVA_CONTRASENA',
    segunda_clave = '$2y$10$REEMPLAZA_CON_HASH_DE_TU_NUEVA_SEGUNDA_CLAVE'
WHERE rol = 'admin'
   OR id = 1
LIMIT 1;

-- Verificar
SELECT id, nombre, email, rol,
       CASE WHEN password IS NOT NULL THEN 'OK' ELSE 'SIN HASH' END as password_ok,
       CASE WHEN segunda_clave IS NOT NULL THEN 'OK' ELSE 'SIN HASH' END as segunda_clave_ok
FROM usuarios
WHERE rol = 'admin' OR id = 1;
