-- Permitir numero_doc NULL en clientes (para liberar docs de inactivos)
ALTER TABLE clientes MODIFY COLUMN numero_doc VARCHAR(30) NULL;
