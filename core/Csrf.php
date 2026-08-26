<?php
/**
 * Csrf - Generación y verificación de tokens anti-CSRF
 *
 * El token vive en la sesión del usuario y debe viajar en cada
 * petición que modifique estado (POST/PUT/PATCH/DELETE).
 */
class Csrf
{
    private const SESSION_KEY = 'csrf_token';
    public const FIELD_NAME = '_csrf_token';
    public const HEADER_NAME = 'X-CSRF-Token';

    /**
     * Devuelve el token de la sesión actual, generándolo si no existe.
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Devuelve un <input type="hidden"> listo para insertar en un formulario.
     */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="'
             . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Verifica un token recibido (POST o cabecera) contra el de la sesión.
     */
    public static function verify(?string $token): bool
    {
        return is_string($token)
            && $token !== ''
            && !empty($_SESSION[self::SESSION_KEY])
            && hash_equals($_SESSION[self::SESSION_KEY], $token);
    }
}
