<?php
/**
 * AuthController - Controlador de autenticación
 *
 * Maneja login, logout y verificación de credenciales
 */
class AuthController extends BaseController
{
    /**
     * Muestra el formulario de login
     *
     * @return void
     */
    public function showLogin(): void
    {
        // Si ya está autenticado, redirigir al dashboard
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }

        // Renderizar sin layout
        $this->render('auth/login', [], false);
    }

    /**
     * Procesa el login
     *
     * @return void
     */
    public function login(): void
    {
        $email = $this->post('email', '');
        $password = $this->post('password', '');

        // Validar campos
        if (empty($email) || empty($password)) {
            $this->setFlash('error', 'Por favor ingrese email y contraseña');
            $this->redirect('/login');
        }

        // Bloqueo temporal tras demasiados intentos fallidos (fuerza bruta)
        if (Auth::estaBloqueado($email)) {
            $this->setFlash('error', 'Demasiados intentos fallidos. Por seguridad, espera unos minutos antes de volver a intentar.');
            $this->redirect('/login');
        }

        // Intentar autenticar
        if (Auth::attempt($email, $password)) {
            // Login exitoso
            $this->setFlash('success', '¡Bienvenido, ' . Auth::name() . '!');

            // Redirigir a la URL solicitada o al dashboard
            $intendedUrl = $_SESSION['intended_url'] ?? '/dashboard';
            unset($_SESSION['intended_url']);

            $this->redirect($intendedUrl);
        } else {
            // Login fallido
            $this->setFlash('error', 'Credenciales incorrectas. Por favor intente nuevamente.');
            $this->redirect('/login');
        }
    }

    /**
     * Cierra la sesión del usuario
     *
     * @return void
     */
    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/login');
    }
}
