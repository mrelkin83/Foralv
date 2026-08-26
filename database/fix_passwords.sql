-- ══════════════════════════════════════════════════════════════════
-- FIX: Actualizar contraseñas de usuarios
--
-- PROBLEMA: El hash de contraseña en seeds.sql no es compatible con
-- password_verify() de PHP, causando "Credenciales incorrectas"
--
-- SOLUCIÓN: Generar un hash correcto usando password_hash() de PHP
-- ══════════════════════════════════════════════════════════════════

-- ══════════════════════════════════════════════════════════════════
-- PASO 1: GENERAR EL HASH CORRECTO
-- ══════════════════════════════════════════════════════════════════

-- Abre en tu navegador:
-- http://localhost/foralv/generate_hash.php
--
-- Este script PHP generará el hash correcto para la contraseña que elijas
-- y te mostrará el SQL actualizado que debes copiar y pegar aquí.

-- ══════════════════════════════════════════════════════════════════
-- PASO 2: EJECUTAR EL SQL GENERADO
-- ══════════════════════════════════════════════════════════════════

USE foralv_db;

-- INSTRUCCIONES:
-- 1. Ejecuta generate_hash.php en el navegador
-- 2. Copia el SQL que genera (UPDATE usuarios SET password = '...')
-- 3. Pégalo aquí y ejecútalo en phpMyAdmin
--
-- EJEMPLO (NO USAR - este hash es de ejemplo):
-- UPDATE usuarios
-- SET password = '$2y$10$EJEMPLO_NO_ES_UN_HASH_REAL_GENERA_EL_TUYO'
-- WHERE email = 'admin@foralv.co';

-- PEGA AQUÍ EL SQL GENERADO POR generate_hash.php:
-- ↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓↓




-- ↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑↑

-- ══════════════════════════════════════════════════════════════════
-- PASO 3: VERIFICACIÓN
-- ══════════════════════════════════════════════════════════════════

SELECT id, nombre, email, rol, activo
FROM usuarios
ORDER BY id;

-- Deberías ver:
-- +----+------------------------+----------------------------------+----------+--------+
-- | id | nombre                 | email                            | rol      | activo |
-- +----+------------------------+----------------------------------+----------+--------+
-- |  1 | Administrador FORALV   | admin@foralv.co                  | admin    |      1 |
-- |  2 | Yosbelys González      | yosbelyssanguino209@gmail.com    | operador |      1 |
-- +----+------------------------+----------------------------------+----------+--------+

-- ══════════════════════════════════════════════════════════════════
-- PASO 4: PROBAR LOGIN
-- ══════════════════════════════════════════════════════════════════

-- Ve a: http://localhost/foralv/login
-- Usa el email y la contraseña que hayas definido en el PASO 1

-- ══════════════════════════════════════════════════════════════════
-- NOTA: ELIMINAR generate_hash.php DESPUÉS DE USAR
-- ══════════════════════════════════════════════════════════════════
-- Por seguridad, elimina el archivo generate_hash.php una vez que
-- hayas obtenido el hash y actualizado las contraseñas.
