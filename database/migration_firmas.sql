-- ================================================================
-- MIGRACIÓN: Firma electrónica de contratos (Fase 1)
-- Tabla contrato_firmas: una fila por solicitud de firma.
-- El token plano nunca se guarda; solo su hash sha256.
-- ================================================================

CREATE TABLE IF NOT EXISTS contrato_firmas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contrato_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  canal ENUM('whatsapp','mostrador') NOT NULL DEFAULT 'whatsapp',
  documentos VARCHAR(100) NOT NULL DEFAULT 'contrato,acta',
  estado ENUM('pendiente','firmado','vencido','anulado') NOT NULL DEFAULT 'pendiente',
  expira_en DATETIME NOT NULL,
  firmado_en DATETIME NULL,
  firma_path VARCHAR(255) NULL,
  doc_verificado VARCHAR(30) NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  hash_documento CHAR(64) NULL,
  acepta_terminos TINYINT(1) NOT NULL DEFAULT 0,
  acepta_datos TINYINT(1) NOT NULL DEFAULT 0,
  huella_path VARCHAR(255) NULL,
  huella_origen ENUM('foto','lector') NULL,
  huella_registrada_por INT NULL,
  huella_registrada_en DATETIME NULL,
  copia_token_hash CHAR(64) NULL,
  copia_expira_en DATETIME NULL,
  copia_path VARCHAR(255) NULL,
  anulado_motivo VARCHAR(255) NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token_hash (token_hash),
  UNIQUE KEY uq_copia_token_hash (copia_token_hash),
  INDEX idx_contrato (contrato_id),
  INDEX idx_estado (estado),
  CONSTRAINT fk_firmas_contrato FOREIGN KEY (contrato_id) REFERENCES contratos(id) ON DELETE CASCADE,
  CONSTRAINT fk_firmas_huella_usuario FOREIGN KEY (huella_registrada_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'Tabla contrato_firmas creada.' as mensaje;
