-- ══════════════════════════════════════════════════════════════════
-- FORALV - Sistema de Gestión de Alquiler de Maquinaria
-- Schema de Base de Datos
-- ══════════════════════════════════════════════════════════════════

-- Crear base de datos
CREATE DATABASE IF NOT EXISTS foralv_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foralv_db;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: usuarios
-- Usuarios del sistema (admin, operadores)
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  rol ENUM('admin','operador') DEFAULT 'operador',
  activo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: clientes
-- Clientes / Arrendatarios
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(200) NOT NULL,
  tipo_doc ENUM('CC','NIT','PPT','CE') DEFAULT 'CC',
  numero_doc VARCHAR(30) UNIQUE NOT NULL,
  telefono VARCHAR(20),
  email VARCHAR(150),
  direccion TEXT,
  ciudad VARCHAR(100) DEFAULT 'Arauca',
  -- Codeudor solidario
  codeudor_nombre VARCHAR(200),
  codeudor_doc VARCHAR(30),
  codeudor_telefono VARCHAR(20),
  notas TEXT,
  activo TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_numero_doc (numero_doc),
  INDEX idx_nombre (nombre),
  INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: equipos
-- Equipos y herramientas disponibles para alquiler
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS equipos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(200) NOT NULL,
  descripcion TEXT,
  serial VARCHAR(100),
  valor_diario DECIMAL(12,2) DEFAULT 0,
  valor_semanal DECIMAL(12,2) DEFAULT 0,
  valor_mensual DECIMAL(12,2) DEFAULT 0,
  valor_reposicion DECIMAL(12,2) DEFAULT 0,
  estado ENUM('disponible','arrendado','mantenimiento','dado_baja') DEFAULT 'disponible',
  caracteristicas TEXT,
  foto VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_nombre (nombre),
  INDEX idx_estado (estado),
  INDEX idx_serial (serial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: contratos
-- Contratos de arrendamiento
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS contratos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) UNIQUE NOT NULL,       -- Ej: FORALV-2026-001
  cliente_id INT NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_entrega DATE,
  fecha_fin DATE,
  periodicidad ENUM('diario','semanal','mensual') DEFAULT 'mensual',
  canon DECIMAL(12,2) NOT NULL,
  valor_comercial_total DECIMAL(12,2) DEFAULT 0,
  estado ENUM('activo','finalizado','cancelado','mora') DEFAULT 'activo',
  observaciones TEXT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (created_by) REFERENCES usuarios(id),
  INDEX idx_numero (numero),
  INDEX idx_cliente (cliente_id),
  INDEX idx_estado (estado),
  INDEX idx_fecha_inicio (fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: contrato_items
-- Items (equipos) del contrato
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS contrato_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contrato_id INT NOT NULL,
  equipo_id INT,
  descripcion VARCHAR(300) NOT NULL,    -- permite descripción libre
  cantidad INT DEFAULT 1,
  serial_codigo VARCHAR(100),
  estado_entrega VARCHAR(100) DEFAULT 'Bueno',
  valor_unitario DECIMAL(12,2) DEFAULT 0,
  valor_total DECIMAL(12,2) DEFAULT 0,
  FOREIGN KEY (contrato_id) REFERENCES contratos(id) ON DELETE CASCADE,
  FOREIGN KEY (equipo_id) REFERENCES equipos(id) ON DELETE SET NULL,
  INDEX idx_contrato (contrato_id),
  INDEX idx_equipo (equipo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: cuentas_cobro
-- Cuentas de cobro emitidas
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS cuentas_cobro (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) UNIQUE NOT NULL,   -- Ej: CC-2026-001
  contrato_id INT NOT NULL,
  cliente_id INT NOT NULL,
  fecha_emision DATE NOT NULL,
  periodo_desde DATE NOT NULL,
  periodo_hasta DATE NOT NULL,
  subtotal DECIMAL(12,2) DEFAULT 0,
  descuento DECIMAL(12,2) DEFAULT 0,
  total DECIMAL(12,2) NOT NULL,
  total_letras VARCHAR(300),            -- "UN MILLÓN NOVECIENTOS..."
  concepto_adicional TEXT,
  estado ENUM('borrador','emitida','pagada','anulada') DEFAULT 'borrador',
  archivo_generado VARCHAR(255),        -- ruta del .pdf generado
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (contrato_id) REFERENCES contratos(id),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id),
  FOREIGN KEY (created_by) REFERENCES usuarios(id),
  INDEX idx_numero (numero),
  INDEX idx_contrato (contrato_id),
  INDEX idx_cliente (cliente_id),
  INDEX idx_estado (estado),
  INDEX idx_fecha_emision (fecha_emision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: cuenta_cobro_items
-- Items de la cuenta de cobro
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS cuenta_cobro_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuenta_cobro_id INT NOT NULL,
  descripcion TEXT NOT NULL,
  valor_dia DECIMAL(12,2) DEFAULT 0,
  cantidad INT DEFAULT 1,
  fecha_desde DATE,
  fecha_hasta DATE,
  total_dias INT DEFAULT 0,
  valor_total DECIMAL(12,2) DEFAULT 0,
  FOREIGN KEY (cuenta_cobro_id) REFERENCES cuentas_cobro(id) ON DELETE CASCADE,
  INDEX idx_cuenta_cobro (cuenta_cobro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: pagos
-- Pagos registrados
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cuenta_cobro_id INT NOT NULL,
  fecha_pago DATE NOT NULL,
  valor DECIMAL(12,2) NOT NULL,
  metodo ENUM('efectivo','transferencia','cheque','otro') DEFAULT 'efectivo',
  referencia VARCHAR(100),
  notas TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (cuenta_cobro_id) REFERENCES cuentas_cobro(id),
  INDEX idx_cuenta_cobro (cuenta_cobro_id),
  INDEX idx_fecha_pago (fecha_pago)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ══════════════════════════════════════════════════════════════════
-- TABLA: documentos_generados
-- Log de documentos generados
-- ══════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS documentos_generados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('contrato','acta','pagare','carta_instrucciones','cuenta_cobro') NOT NULL,
  referencia_id INT NOT NULL,           -- ID del contrato o cuenta_cobro
  archivo_path VARCHAR(500) NOT NULL,
  generado_por INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (generado_por) REFERENCES usuarios(id),
  INDEX idx_tipo (tipo),
  INDEX idx_referencia (referencia_id),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
