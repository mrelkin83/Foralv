<?php
/**
 * Clase BaseController - Controlador base
 *
 * Proporciona métodos comunes para todos los controladores
 */
class BaseController
{
    /**
     * Renderiza una vista
     *
     * @param string $view Ruta de la vista (ej: 'clientes/index')
     * @param array $data Datos a pasar a la vista
     * @param bool $useLayout Si debe usar el layout principal
     * @return void
     */
    protected function render(string $view, array $data = [], bool $useLayout = true): void
    {
        // Extraer variables para la vista
        extract($data);

        // Si usa layout, cargar header
        if ($useLayout) {
            require_once MODULES_PATH . '/../views/layout/header.php';
        }

        // Cargar la vista solicitada
        $viewPath = $this->findView($view);

        if (!$viewPath) {
            throw new Exception("Vista no encontrada: {$view}");
        }

        require_once $viewPath;

        // Si usa layout, cargar footer
        if ($useLayout) {
            require_once MODULES_PATH . '/../views/layout/footer.php';
        }
    }

    /**
     * Busca una vista en los módulos
     *
     * @param string $view Nombre de la vista (formato: modulo/archivo o solo archivo)
     * @return string|null Ruta de la vista o null si no existe
     */
    private function findView(string $view): ?string
    {
        // Si contiene /, es una ruta completa del módulo
        if (strpos($view, '/') !== false) {
            [$module, $file] = explode('/', $view, 2);
            $viewPath = MODULES_PATH . '/' . $module . '/views/' . $file . '.php';

            if (file_exists($viewPath)) {
                return $viewPath;
            }
        }

        // Buscar en todos los módulos
        $moduleDirs = glob(MODULES_PATH . '/*', GLOB_ONLYDIR);

        foreach ($moduleDirs as $moduleDir) {
            $viewPath = $moduleDir . '/views/' . $view . '.php';
            if (file_exists($viewPath)) {
                return $viewPath;
            }
        }

        return null;
    }

    /**
     * Redirige a una URL
     *
     * @param string $url URL de destino
     * @return void
     */
    protected function redirect(string $url): void
    {
        // Si la URL no empieza con http, agregar APP_URL
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = APP_URL . $url;
        }

        header('Location: ' . $url);
        exit;
    }

    /**
     * Devuelve una respuesta JSON
     *
     * @param mixed $data Datos a enviar
     * @param int $statusCode Código de estado HTTP
     * @return void
     */
    protected function jsonResponse($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Establece un mensaje flash en la sesión
     *
     * @param string $type Tipo de mensaje (success, error, warning, info)
     * @param string $message Mensaje
     * @return void
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message
        ];
    }

    /**
     * Obtiene y elimina el mensaje flash de la sesión
     *
     * @return array|null Array con 'type' y 'message' o null
     */
    protected function getFlash(): ?array
    {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }

        return null;
    }

    /**
     * Valida que los campos requeridos estén presentes
     *
     * @param array $data Datos a validar
     * @param array $required Campos requeridos
     * @return array Array de errores (vacío si no hay errores)
     */
    protected function validate(array $data, array $required): array
    {
        $errors = [];

        foreach ($required as $field) {
            if (!isset($data[$field]) || trim($data[$field]) === '') {
                $errors[$field] = "El campo {$field} es requerido";
            }
        }

        return $errors;
    }

    /**
     * Limpia y sanitiza una cadena
     *
     * @param string $string Cadena a limpiar
     * @return string Cadena limpia
     */
    protected function sanitize(string $string): string
    {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Obtiene datos del POST de forma segura
     *
     * @param string $key Clave del dato
     * @param mixed $default Valor por defecto
     * @return mixed
     */
    protected function post(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Obtiene datos del GET de forma segura
     *
     * @param string $key Clave del dato
     * @param mixed $default Valor por defecto
     * @return mixed
     */
    protected function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }
}
