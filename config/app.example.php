<?php
/**
 * Configuración general de la aplicación — PLANTILLA
 *
 * Copia este archivo a app.php y completa tus propios datos de negocio.
 * app.php NUNCA debe subirse al repositorio (ver .gitignore) porque
 * contiene datos personales/bancarios reales del negocio.
 */

// Nombre de la aplicación
define('APP_NAME', 'FORALV');

// URL base de la aplicación para producción
define('APP_URL', 'https://tu-dominio.com');

// Modo debug (cambiar a false en producción)
define('APP_DEBUG', false);

// API key de CloudConvert (convierte los DOCX firmados a PDF idéntico al Word).
// Vacía = PDF en formato básico (respaldo local). Ver docus/CLOUDCONVERT.md
define('CLOUDCONVERT_API_KEY', '');

// Lector de huella dactilar: 'ninguno' (solo foto) | 'digitalpersona' (ver docus/LECTOR_HUELLA.md)
define('HUELLA_LECTOR', 'ninguno');

// Zona horaria
date_default_timezone_set('America/Bogota');

// Locale
setlocale(LC_TIME, 'es_CO.UTF-8', 'es_CO', 'Spanish_Colombia');

// ══════════════════════════════════════════════════════════════════
// DATOS DE IDENTIDAD DEL NEGOCIO
// ══════════════════════════════════════════════════════════════════

define('EMPRESA_NOMBRE', 'TU_EMPRESA');
define('EMPRESA_PROPIETARIO', 'NOMBRE DEL PROPIETARIO');
define('EMPRESA_PROPIETARIO_CC', '0.000.000');

// Firma y huella del arrendador (se insertan por defecto en contrato y acta). Ruta privada, no servida por web.
define('EMPRESA_FIRMA_PATH', __DIR__ . '/../storage/empresa/firma_arrendador.png');
define('EMPRESA_HUELLA_PATH', __DIR__ . '/../storage/empresa/huella_arrendador.png');

define('COBRADOR_NOMBRE', 'NOMBRE DEL COBRADOR');
define('COBRADOR_NIT', '000000000-0');
define('COBRADOR_EMAIL', 'correo@ejemplo.com');
define('COBRADOR_CIUDAD', 'Ciudad');

define('BANCO_NOMBRE', 'Nombre del banco');
define('BANCO_CUENTA', '00000000000');
define('BANCO_TIPO', 'Ahorros');

// Charset
define('APP_CHARSET', 'UTF-8');

// Configuración de archivos
define('MAX_UPLOAD_SIZE', 10485760); // 10 MB en bytes
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);

// Rutas de almacenamiento
define('STORAGE_DOCUMENTOS', STORAGE_PATH . '/documentos');
define('STORAGE_TEMP', STORAGE_PATH . '/temp');
define('STORAGE_LOGS', STORAGE_PATH . '/logs');

// Crear directorios si no existen
$dirs = [
    STORAGE_PATH,
    STORAGE_DOCUMENTOS,
    STORAGE_TEMP,
    STORAGE_LOGS
];

foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}
