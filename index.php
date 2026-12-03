<?php
/**
 * FORALV - Sistema de Gestión de Alquiler de Maquinaria
 * Punto de entrada único de la aplicación
 *
 * @author Claude Code
 * @version 1.0
 */

// Iniciar sesión con cookie endurecida (no depender del php.ini del hosting)
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'domain'   => '',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Definir constantes de rutas
define('ROOT_PATH', __DIR__);
define('CORE_PATH', ROOT_PATH . '/core');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('MODULES_PATH', ROOT_PATH . '/modules');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Cargar Autoloader de Composer
if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}

// ── AUTOLOADER MEJORADO PARA MÓDULOS ──
spl_autoload_register(function ($class) {
    // Buscamos clases que terminen en Controller o Model
    if (str_ends_with($class, 'Controller') || str_ends_with($class, 'Model')) {
        // Escaneamos las carpetas de primer nivel dentro de modules/
        $modules = glob(MODULES_PATH . '/*', GLOB_ONLYDIR);
        foreach ($modules as $moduleDir) {
            $file = $moduleDir . '/' . $class . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// Cargar Clases del Núcleo (Core)
require_once CORE_PATH . '/Database.php';
require_once CORE_PATH . '/BaseModel.php';
require_once CORE_PATH . '/BaseController.php';
require_once CORE_PATH . '/Auth.php';
require_once CORE_PATH . '/Csrf.php';
require_once CORE_PATH . '/Router.php';
require_once CORE_PATH . '/DocumentTemplate.php';

// Cargar configuración
require_once CONFIG_PATH . '/app.php';
require_once CONFIG_PATH . '/database.php';

// Configuración de errores basada en APP_DEBUG
if (defined('APP_DEBUG') && APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Instanciar y ejecutar el router
try {
    $router = new Router();

    // ═══════════════════════════════════════════════════════════════
    // REGISTRO DE RUTAS
    // ═══════════════════════════════════════════════════════════════

    // ── Autenticación (rutas públicas) ──
    $router->add('GET', '/login', 'AuthController@showLogin');
    $router->add('POST', '/login', 'AuthController@login');
    $router->add('GET', '/logout', 'AuthController@logout');
    $router->add('POST', '/logout', 'AuthController@logout');

    // ── Dashboard ──
    $router->add('GET', '/', 'DashboardController@index');
    $router->add('GET', '/dashboard', 'DashboardController@index');
    $router->add('POST', '/dashboard/sync', 'DashboardController@sync');

    // ── Equipos ──
    $router->add('GET', '/equipos', 'EquipoController@index');
    $router->add('GET', '/equipos/crear', 'EquipoController@create');
    $router->add('POST', '/equipos/store', 'EquipoController@store');
    $router->add('GET', '/equipos/{id}/editar', 'EquipoController@edit');
    $router->add('POST', '/equipos/{id}/update', 'EquipoController@update');
    $router->add('POST', '/equipos/{id}/delete', 'EquipoController@delete');
    $router->add('GET', '/equipos/buscar', 'EquipoController@buscar');
    $router->add('GET', '/equipos/stock', 'EquipoController@stock');
    $router->add('GET', '/equipos/disponibilidad', 'EquipoController@disponibilidad');

    // ── Clientes ──
    $router->add('GET', '/clientes', 'ClienteController@index');
    $router->add('GET', '/clientes/crear', 'ClienteController@create');
    $router->add('POST', '/clientes/store', 'ClienteController@store');
    // Rutas específicas ANTES de rutas con parámetros {id} (si no, "/clientes/buscar"
    // coincide con el patrón "/clientes/{id}" y termina llamando a show('buscar'))
    $router->add('GET', '/clientes/buscar', 'ClienteController@buscar');
    $router->add('GET', '/clientes/{id}', 'ClienteController@show');
    $router->add('GET', '/clientes/{id}/editar', 'ClienteController@edit');
    $router->add('POST', '/clientes/{id}/update', 'ClienteController@update');
    $router->add('POST', '/clientes/{id}/delete', 'ClienteController@delete');

    // ── Contratos ──
    $router->add('GET', '/contratos', 'ContratoController@index');
    $router->add('GET', '/contratos/crear', 'ContratoController@create');
    $router->add('POST', '/contratos/store', 'ContratoController@store');
    $router->add('GET', '/contratos/{id}', 'ContratoController@show');
    $router->add('GET', '/contratos/{id}/editar', 'ContratoController@edit');
    $router->add('POST', '/contratos/{id}/update', 'ContratoController@update');
    $router->add('POST', '/contratos/{id}/delete', 'ContratoController@delete');
    $router->add('POST', '/contratos/{id}/liquidar', 'ContratoController@liquidar');
    $router->add('POST', '/contratos/{id}/renovar', 'ContratoController@renovar');
    $router->add('POST', '/contratos/{id}/abono', 'ContratoController@registrarAbono');

    // ── Firma electrónica de contratos ──
    $router->add('POST', '/contratos/{id}/firma/crear', 'FirmaController@crear');
    $router->add('POST', '/contratos/{id}/firma/anular', 'FirmaController@anular');
    $router->add('GET', '/contratos/{id}/huella', 'FirmaController@huella');
    $router->add('POST', '/contratos/{id}/huella', 'FirmaController@guardarHuella');
    $router->add('POST', '/contratos/{id}/firma/copia', 'FirmaController@copiaCrear');
    $router->add('POST', '/contratos/{id}/firma/regenerar', 'FirmaController@regenerar');
    $router->add('GET', '/firmas/{id}/imagen/firma', 'FirmaController@imagenFirma');
    $router->add('GET', '/firmas/{id}/imagen/huella', 'FirmaController@imagenHuella');
    $router->add('GET', '/firmas/{id}/pdf', 'FirmaController@pdf');
    // Rutas PÚBLICAS (el cliente no inicia sesión; ver Router::$publicRoutes)
    $router->add('GET', '/firmar/{token}', 'FirmaPublicController@mostrar');
    $router->add('GET', '/firmar/{token}/documento', 'FirmaPublicController@documento');
    $router->add('POST', '/firmar/{token}', 'FirmaPublicController@firmar');
    $router->add('POST', '/firmar/{token}/verificar', 'FirmaPublicController@verificar');
    $router->add('GET', '/copia/{token}', 'FirmaPublicController@copia');
    $router->add('POST', '/copia/{token}/verificar', 'FirmaPublicController@verificarCopia');

    // ── Cuentas de Cobro ──
    $router->add('GET', '/cuentas-cobro', 'CuentaCobroController@index');
    $router->add('GET', '/cuentas-cobro/crear', 'CuentaCobroController@create');
    $router->add('POST', '/cuentas-cobro/store', 'CuentaCobroController@store');
    $router->add('GET', '/cuentas-cobro/{id}', 'CuentaCobroController@show');
    $router->add('GET', '/cuentas-cobro/{id}/editar', 'CuentaCobroController@edit');
    $router->add('POST', '/cuentas-cobro/{id}/update', 'CuentaCobroController@update');
    $router->add('POST', '/cuentas-cobro/{id}/delete', 'CuentaCobroController@delete');
    $router->add('GET', '/cuentas-cobro/{id}/generar', 'CuentaCobroController@generar');

    // ── Documentos ──
    $router->add('GET', '/documentos', 'DocumentoController@index');
    $router->add('POST', '/documentos/generar-contrato', 'DocumentoController@generarContrato');
    $router->add('POST', '/documentos/generar-acta', 'DocumentoController@generarActa');
    $router->add('POST', '/documentos/generar-pagare', 'DocumentoController@generarPagare');
    $router->add('POST', '/documentos/generar-carta', 'DocumentoController@generarCarta');
    $router->add('GET', '/documentos/reporte', 'DocumentoController@reporte');

    // ── Caja (Cierre de Caja Diario) ──
    $router->add('GET', '/caja', 'CajaController@index');
    $router->add('POST', '/caja/ingreso', 'CajaController@registrarIngreso');
    $router->add('POST', '/caja/egreso', 'CajaController@registrarEgreso');
    $router->add('POST', '/caja/cerrar', 'CajaController@cerrar');
    $router->add('GET', '/caja/{id}/pdf', 'CajaController@pdf');
    $router->add('GET', '/caja/historial', 'CajaController@historial');

    // ── Reportes y Estadísticas ──
    $router->add('GET', '/reportes', 'ReporteController@index');
    $router->add('GET', '/reportes/exportar-pdf', 'ReporteController@exportarPDF');

    // ── Usuarios (Solo Admin) ──
    // IMPORTANTE: Rutas específicas ANTES de rutas con parámetros {id}
    $router->add('GET', '/usuarios', 'UsuarioController@index');
    $router->add('GET', '/usuarios/crear', 'UsuarioController@create');
    $router->add('POST', '/usuarios/store', 'UsuarioController@store');
    $router->add('GET', '/perfil', 'UsuarioController@perfil');
    $router->add('GET', '/usuarios/segunda-clave', 'UsuarioController@configurarSegundaClave');
    $router->add('POST', '/usuarios/guardar-segunda-clave', 'UsuarioController@guardarSegundaClave');
    $router->add('POST', '/usuarios/verificar-segunda-clave', 'UsuarioController@verificarSegundaClave');
    // Rutas con parámetros al final
    $router->add('GET', '/usuarios/{id}/editar', 'UsuarioController@edit');
    $router->add('POST', '/usuarios/{id}/update', 'UsuarioController@update');
    $router->add('GET', '/usuarios/{id}/cambiar-password', 'UsuarioController@cambiarPassword');
    $router->add('POST', '/usuarios/{id}/update-password', 'UsuarioController@updatePassword');

    // ── Auditoría (Solo Admin) ──
    $router->add('GET', '/auditoria', 'AuditoriaController@index');

    // Despachar la ruta
    $router->dispatch();

} catch (Exception $e) {
    // Log del error
    error_log($e->getMessage());

    // Mostrar página de error
    http_response_code(500);
    echo '<h1>Error interno del servidor</h1>';
    echo '<p>Por favor contacte al administrador del sistema.</p>';
    if (defined('APP_DEBUG') && APP_DEBUG) {
        echo '<pre>' . $e->getMessage() . '</pre>';
        echo '<pre>' . $e->getTraceAsString() . '</pre>';
    }
}
