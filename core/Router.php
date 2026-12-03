<?php
/**
 * Clase Router - Enrutador front-controller
 *
 * Maneja el registro de rutas y el despacho de peticiones HTTP
 * a los controladores correspondientes
 */
class Router
{
    /**
     * Colección de rutas registradas
     * @var array
     */
    private array $routes = [];

    /**
     * Rutas públicas que no requieren autenticación
     * @var array
     */
    private array $publicRoutes = [
        '/login',
        // Firma electrónica: el cliente firma desde un enlace con token, sin sesión
        '/firmar/{token}',
        '/firmar/{token}/documento',
        '/firmar/{token}/verificar',
        // Descarga de la copia firmada con enlace temporal
        '/copia/{token}',
        '/copia/{token}/verificar',
    ];

    /**
     * Registra una nueva ruta
     *
     * @param string $method Método HTTP (GET, POST, PUT, DELETE)
     * @param string $path Patrón de la ruta (ej: /clientes/{id})
     * @param string $handler Controlador@método
     * @return void
     */
    public function add(string $method, string $path, string $handler): void
    {
        // Convertir parámetros de ruta en regex
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method'  => strtoupper($method),
            'path'    => $path,
            'pattern' => $pattern,
            'handler' => $handler
        ];
    }

    /**
     * Despacha la petición actual a su controlador
     *
     * @return void
     * @throws Exception
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Remover RewriteBase si existe
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptName !== '/') {
            $uri = str_replace($scriptName, '', $uri);
        }

        // Asegurar que empiece con /
        $uri = '/' . ltrim($uri, '/');

        // Buscar ruta coincidente
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $uri, $matches)) {

                // Verificar autenticación antes de despachar (excepto rutas públicas)
                if (!$this->isPublicRoute($route['path'])) {
                    $this->checkAuth();
                }

                // Verificar token anti-CSRF en toda petición que modifique estado
                if ($method !== 'GET' && $method !== 'HEAD' && $method !== 'OPTIONS') {
                    $this->checkCsrf($route['path']);
                }

                // Extraer parámetros de la URL
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Ejecutar el handler
                $this->executeHandler($route['handler'], $params);
                return;
            }
        }

        // No se encontró la ruta - Error 404
        $this->notFound();
    }

    /**
     * Ejecuta el handler (controlador@método)
     *
     * @param string $handler Formato: ControllerName@methodName
     * @param array $params Parámetros extraídos de la URL
     * @return void
     * @throws Exception
     */
    private function executeHandler(string $handler, array $params = []): void
    {
        [$controllerName, $method] = explode('@', $handler);

        // Intentar cargar el controlador
        $controllerFile = $this->findController($controllerName);

        if (!$controllerFile) {
            throw new Exception("Controlador no encontrado: {$controllerName}");
        }

        require_once $controllerFile;

        if (!class_exists($controllerName)) {
            throw new Exception("Clase de controlador no existe: {$controllerName}");
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $method)) {
            throw new Exception("Método no existe: {$controllerName}@{$method}");
        }

        // Llamar al método del controlador con parámetros
        call_user_func_array([$controller, $method], $params);
    }

    /**
     * Busca el archivo del controlador en los módulos y carga su modelo asociado si existe
     *
     * @param string $controllerName Nombre del controlador
     * @return string|null Ruta del archivo o null si no existe
     */
    private function findController(string $controllerName): ?string
    {
        // Buscar en cada módulo
        $moduleDirs = glob(MODULES_PATH . '/*', GLOB_ONLYDIR);

        foreach ($moduleDirs as $moduleDir) {
            $file = $moduleDir . '/' . $controllerName . '.php';
            if (file_exists($file)) {
                // Intentar cargar el modelo asociado automáticamente
                // Ej: Si el controlador es ClienteController, buscar ClienteModel
                $modelName = str_replace('Controller', 'Model', $controllerName);
                $modelFile = $moduleDir . '/' . $modelName . '.php';
                
                if (file_exists($modelFile)) {
                    require_once $modelFile;
                }

                return $file;
            }
        }

        return null;
    }

    /**
     * Verifica si una ruta es pública (no requiere autenticación)
     *
     * @param string $path Ruta a verificar
     * @return bool
     */
    private function isPublicRoute(string $path): bool
    {
        return in_array($path, $this->publicRoutes);
    }

    /**
     * Middleware de autenticación
     *
     * @return void
     */
    private function checkAuth(): void
    {
        if (!Auth::check()) {
            // Guardar la URL solicitada para redirigir después del login
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];

            // Redirigir al login
            header('Location: ' . APP_URL . '/login');
            exit;
        }
    }

    /**
     * Verifica el token anti-CSRF de la petición actual.
     * Detiene la ejecución con un error si el token falta o no coincide.
     *
     * @return void
     */
    private function checkCsrf(string $rutaPath = ''): void
    {
        $token = $_POST[Csrf::FIELD_NAME]
            ?? ($_SERVER['HTTP_' . str_replace('-', '_', strtoupper(Csrf::HEADER_NAME))] ?? null);

        if (Csrf::verify($token)) {
            return;
        }

        // Rutas públicas de firma: el cliente no tiene sesión de usuario ni /dashboard
        if (str_starts_with($rutaPath, '/firmar/') || str_starts_with($rutaPath, '/copia/')) {
            http_response_code(419);
            header('Cache-Control: private, no-store, max-age=0');
            header('X-Robots-Tag: noindex, nofollow');
            $titulo = 'Sesión expirada';
            $texto = 'La sesión expiró. Vuelva a abrir el enlace.';
            $tipo = 'warning';
            require MODULES_PATH . '/firmas/views/mensaje.php';
            exit;
        }

        $esAjax = (
            ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        );

        if ($esAjax) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Tu sesión expiró. Recarga la página e intenta de nuevo.']);
            exit;
        }

        $_SESSION['flash'] = [
            'type'    => 'error',
            'message' => 'Tu sesión expiró o la solicitud no es válida. Por favor intenta de nuevo.'
        ];

        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $destino = (str_starts_with($referer, APP_URL)) ? $referer : (APP_URL . '/dashboard');

        header('Location: ' . $destino);
        exit;
    }

    /**
     * Muestra página de error 404
     *
     * @return void
     */
    private function notFound(): void
    {
        http_response_code(404);

        // Vista simple de error 404
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>404 - Página no encontrada | <?= APP_NAME ?></title>
            <script src="https://cdn.tailwindcss.com"></script>
        </head>
        <body class="bg-gray-100">
            <div class="min-h-screen flex items-center justify-center">
                <div class="text-center">
                    <h1 class="text-9xl font-bold text-orange-500">404</h1>
                    <h2 class="text-3xl font-semibold text-gray-800 mt-4">Página no encontrada</h2>
                    <p class="text-gray-600 mt-2">La página que buscas no existe o ha sido movida.</p>
                    <a href="<?= APP_URL ?>/dashboard"
                       class="inline-block mt-6 px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-semibold rounded-lg transition">
                        Volver al inicio
                    </a>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
