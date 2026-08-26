-- ================================================================
-- Días estimados para el abono inicial de contratos indefinidos
--
-- En un contrato indefinido no se conoce la fecha exacta de devolución,
-- pero el cliente sí da una duración aproximada (ej. "10 días"). Sobre
-- esa duración se calcula y cobra un abono inicial. Al liquidar, se
-- compara contra los días reales usados para cobrar el excedente o
-- reembolsar la diferencia.
-- ================================================================

ALTER TABLE `contratos`
  ADD COLUMN `dias_estimados` int(11) DEFAULT NULL
  COMMENT 'Días estimados por el cliente para calcular el abono inicial (solo contratos indefinidos)'
  AFTER `tipo_duracion`;
