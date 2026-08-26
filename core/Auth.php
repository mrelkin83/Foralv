<?php
/**
 * Clase Auth - Manejo de autenticación y autorización
 *
 * Gestiona sesiones de usuario, login, logout y verificación de permisos
 */
class Auth
{
    /**
     * Verifica si hay un usuario autenticado
     *
     * @return bool
     */
    public static function check(): bool
    {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * Obtiene el ID del usuario autenticado
     *
     * @return int|null
     */
    public static function id(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Obtiene los datos del usuario autenticado
     *
     * @return array|null
     */
    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        return [
            'id'     => $_SESSION['user_id'] ?? null,
            'nombre' => $_SESSION['user_nombre'] ?? null,
            'email'  => $_SESSION['user_email'] ?? null,
            'rol'    => $_SESSION['user_rol'] ?? null
        ];
    }

    /** Máximo de intentos fallidos permitidos dentro de la ventana de tiempo */
    private const MAX_INTENTOS = 5;

    /** Ventana de tiempo (minutos) en la que se cuentan los intentos fallidos */
    private const VENTANA_MINUTOS = 15;

    /**
     * Indica si el identificador o la IP actual tienen demasiados intentos
     * fallidos recientes y deben bloquearse temporalmente.
     *
     * @param string $login Identificador (Email, Usuario o Teléfono)
     * @return bool
     */
    public static function estaBloqueado(string $login): bool
    {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        $stmt = $db->query(
            "SELECT COUNT(*) as total FROM intentos_login
             WHERE (identificador = ? OR ip_address = ?)
               AND exitoso = 0
               AND created_at > (NOW() - INTERVAL " . self::VENTANA_MINUTOS . " MINUTE)",
            [$login, $ip]
        );

        return (int) $stmt->fetch()['total'] >= self::MAX_INTENTOS;
    }

    /**
     * Intenta autenticar un usuario
     *
     * @param string $login Identificador (Email, Usuario o Teléfono)
     * @param string $password Contraseña
     * @return bool True si la autenticación fue exitosa
     */
    public static function attempt(string $login, string $password): bool
    {
        $db = Database::getInstance();

        // Buscar por email, nombre_usuario o telefono
        $stmt = $db->query(
            "SELECT * FROM usuarios
             WHERE (email = ? OR nombre_usuario = ? OR telefono = ?)
             AND activo = 1 LIMIT 1",
            [$login, $login, $login]
        );

        $user = $stmt->fetch();
        $exitoso = $user && password_verify($password, $user['password']);

        $db->query(
            "INSERT INTO intentos_login (identificador, ip_address, exitoso) VALUES (?, ?, ?)",
            [$login, $_SERVER['REMOTE_ADDR'] ?? '', $exitoso ? 1 : 0]
        );

        if (!$exitoso) {
            return false;
        }

        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);

        // Guardar datos en sesión
        $_SESSION['user_id']     = $user['id'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_email']  = $user['email'];
        $_SESSION['user_rol']    = $user['rol'];

        return true;
    }

    /**
     * Cierra la sesión del usuario
     *
     * @return void
     */
    public static function logout(): void
    {
        // Limpiar todas las variables de sesión
        $_SESSION = [];

        // Destruir la cookie de sesión
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }

        // Destruir la sesión
        session_destroy();
    }

    /**
     * Verifica si el usuario tiene un rol específico
     *
     * @param string $rol Rol a verificar (admin, operador)
     * @return bool
     */
    public static function hasRole(string $rol): bool
    {
        if (!self::check()) {
            return false;
        }

        return ($_SESSION['user_rol'] ?? '') === $rol;
    }

    /**
     * Verifica si el usuario es administrador
     *
     * @return bool
     */
    public static function isAdmin(): bool
    {
        return self::hasRole('admin');
    }

    /**
     * Obtiene el nombre del usuario autenticado
     *
     * @return string|null
     */
    public static function name(): ?string
    {
        return $_SESSION['user_nombre'] ?? null;
    }

    /**
     * Obtiene el email del usuario autenticado
     *
     * @return string|null
     */
    public static function email(): ?string
    {
        return $_SESSION['user_email'] ?? null;
    }

    /**
     * Obtiene el rol del usuario autenticado
     *
     * @return string|null
     */
    public static function role(): ?string
    {
        return $_SESSION['user_rol'] ?? null;
    }
}
