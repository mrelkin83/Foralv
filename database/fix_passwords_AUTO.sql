-- SOLUCIÓN GENERADA AUTOMÁTICAMENTE
-- Fecha: 2026-03-25 22:35:56
-- Hash generado: $2y$10$EI.EPaq0vPQwPS8u7FqAbex5eIsed/Xe9z8cON/5XmPO0Oll2.1nS

USE foralv_db;

UPDATE usuarios SET password = '$2y$10$EI.EPaq0vPQwPS8u7FqAbex5eIsed/Xe9z8cON/5XmPO0Oll2.1nS' WHERE email = 'admin@foralv.co';
UPDATE usuarios SET password = '$2y$10$EI.EPaq0vPQwPS8u7FqAbex5eIsed/Xe9z8cON/5XmPO0Oll2.1nS' WHERE email = 'yosbelyssanguino209@gmail.com';

SELECT id, nombre, email, rol, activo FROM usuarios ORDER BY id;
