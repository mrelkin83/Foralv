-- ================================================================
-- Modalidad de pago del contrato: completo / abono parcial / sin anticipo
--
-- El saldo de cada contrato se calcula desde caja_movimientos
-- (ingresos - egresos del contrato) contra valor_total, o contra
-- valor_liquidado si el contrato ya fue liquidado. Los contratos
-- existentes quedan como 'completo'.
-- autorizado_por / fecha_autorizacion se llenan cuando la modalidad
-- es distinta de 'completo' (quién autorizó el crédito o abono).
-- ================================================================

ALTER TABLE `contratos`
  ADD COLUMN `modalidad_pago` ENUM('completo','abono','sin_anticipo') NOT NULL DEFAULT 'completo'
    COMMENT 'Forma de pago pactada al crear el contrato' AFTER `valor_total`,
  ADD COLUMN `autorizado_por` INT NULL
    COMMENT 'Usuario que autorizó abono parcial o sin anticipo' AFTER `modalidad_pago`,
  ADD COLUMN `fecha_autorizacion` DATETIME NULL AFTER `autorizado_por`,
  ADD CONSTRAINT `fk_contratos_autorizado_por` FOREIGN KEY (`autorizado_por`)
    REFERENCES `usuarios`(`id`) ON DELETE SET NULL;
