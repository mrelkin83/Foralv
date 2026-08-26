<?php
/**
 * UsuarioController - Gestión de usuarios (SOLO ADMIN)
 */
class UsuarioController extends BaseController
{
    /**
     * Verifica que el usuario actual sea admin
     */
    private function checkAdmin(): void
    {
        if (!Auth::check() || Auth::user()['rol'] !== 'admin') {
            $this->setFlash('error', 'Acceso denegado. Solo administradores pueden acceder a esta sección.');
            $this->redirect('/dashboard');
        }
    }

    /**
     * Lista de usuarios
     */
    public function index(): void
    {
        $this->checkAdmin();

        $usuarios = Database::getInstance()->query(
            "SELECT id, nombre, email, rol, activo, created_at, ultimo_cambio_password,
                    puede_eliminar, puede_gestionar_usuarios, segunda_clave
             FROM usuarios
             ORDER BY id ASC"
        )->fetchAll();

        $this->render('usuarios/index', [
            'title' => 'Gestión de Usuarios',
            'usuarios' => $usuarios,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Usuarios']
            ]
        ]);
    }

    /**
     * Formulario para crear usuario
     */
    public function create(): void
    {
        $this->checkAdmin();

        $this->render('usuarios/form', [
            'title' => 'Nuevo Usuario',
            'usuario' => null,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Usuarios', 'url' => APP_URL . '/usuarios'],
                ['label' => 'Nuevo']
            ]
        ]);
    }

    /**
     * Guardar nuevo usuario
     */
    public function store(): void
    {
        $this->checkAdmin();

        try {
            $email = $this->post('email');
            $nombre_usuario = $this->post('nombre_usuario');
            $telefono = $this->post('telefono');

            // Verificar que el email, usuario o teléfono no estén en uso
            $existe = Database::getInstance()->query(
                "SELECT id FROM usuarios WHERE email = ? OR nombre_usuario = ? OR telefono = ?",
                [$email, $nombre_usuario, $telefono]
            )->fetch();

            if ($existe) {
                throw new Exception('El email, nombre de usuario o teléfono ya está en uso');
            }

            $password = $this->post('password');
            $passwordConfirm = $this->post('password_confirm');

            if ($password !== $passwordConfirm) {
                throw new Exception('Las contraseñas no coinciden');
            }

            if (strlen($password) < 6) {
                throw new Exception('La contraseña debe tener al menos 6 caracteres');
            }

            $usuarioData = [
                'nombre' => $this->post('nombre'),
                'email' => $email,
                'nombre_usuario' => $nombre_usuario,
                'telefono' => $telefono,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'rol' => $this->post('rol', 'operador'),
                'activo' => (int) $this->post('activo', 1),
                'puede_eliminar' => (int) $this->post('puede_eliminar', 0),
                'puede_gestionar_usuarios' => (int) $this->post('puede_gestionar_usuarios', 0),
                'ultimo_cambio_password' => date('Y-m-d H:i:s')
            ];

            Database::getInstance()->query(
                "INSERT INTO usuarios (nombre, email, nombre_usuario, telefono, password, rol, activo, puede_eliminar, puede_gestionar_usuarios, ultimo_cambio_password)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $usuarioData['nombre'],
                    $usuarioData['email'],
                    $usuarioData['nombre_usuario'],
                    $usuarioData['telefono'],
                    $usuarioData['password'],
                    $usuarioData['rol'],
                    $usuarioData['activo'],
                    $usuarioData['puede_eliminar'],
                    $usuarioData['puede_gestionar_usuarios'],
                    $usuarioData['ultimo_cambio_password']
                ]
            );

            $this->setFlash('success', 'Usuario creado exitosamente');
            $this->redirect('/usuarios');

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al crear usuario: ' . $e->getMessage());
            $this->redirect('/usuarios/crear');
        }
    }

    /**
     * Formulario para editar usuario
     */
    public function edit(int $id): void
    {
        $this->checkAdmin();

        $usuario = Database::getInstance()->query(
            "SELECT * FROM usuarios WHERE id = ?",
            [$id]
        )->fetch();

        if (!$usuario) {
            $this->setFlash('error', 'Usuario no encontrado');
            $this->redirect('/usuarios');
        }

        $this->render('usuarios/form', [
            'title' => 'Editar Usuario',
            'usuario' => $usuario,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Usuarios', 'url' => APP_URL . '/usuarios'],
                ['label' => 'Editar']
            ]
        ]);
    }

    /**
     * Actualizar usuario
     */
    public function update(int $id): void
    {
        $this->checkAdmin();

        try {
            $usuario = Database::getInstance()->query(
                "SELECT * FROM usuarios WHERE id = ?",
                [$id]
            )->fetch();

            if (!$usuario) {
                throw new Exception('Usuario no encontrado');
            }

            $email = $this->post('email');
            $nombre_usuario = $this->post('nombre_usuario');
            $telefono = $this->post('telefono');

            // Verificar unicidad
            $existe = Database::getInstance()->query(
                "SELECT id FROM usuarios WHERE (email = ? OR usuarios.nombre_usuario = ? OR telefono = ?) AND id != ?",
                [$email, $nombre_usuario, $telefono, $id]
            )->fetch();

            if ($existe) {
                throw new Exception('El email, nombre de usuario o teléfono ya está en uso por otro usuario');
            }

            $updates = [
                'nombre' => $this->post('nombre'),
                'email' => $email,
                'nombre_usuario' => $nombre_usuario,
                'telefono' => $telefono,
                'rol' => $this->post('rol'),
                'activo' => (int) $this->post('activo'),
                'puede_eliminar' => (int) $this->post('puede_eliminar', 0),
                'puede_gestionar_usuarios' => (int) $this->post('puede_gestionar_usuarios', 0)
            ];

            Database::getInstance()->query(
                "UPDATE usuarios
                 SET nombre = ?, email = ?, usuarios.nombre_usuario = ?, telefono = ?, rol = ?, activo = ?,
                     puede_eliminar = ?, puede_gestionar_usuarios = ?
                 WHERE id = ?",
                [
                    $updates['nombre'],
                    $updates['email'],
                    $updates['nombre_usuario'],
                    $updates['telefono'],
                    $updates['rol'],
                    $updates['activo'],
                    $updates['puede_eliminar'],
                    $updates['puede_gestionar_usuarios'],
                    $id
                ]
            );

            $this->setFlash('success', 'Usuario actualizado exitosamente');
            $this->redirect('/usuarios');

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al actualizar usuario: ' . $e->getMessage());
            $this->redirect('/usuarios/' . $id . '/editar');
        }
    }

    /**
     * Cambiar contraseña de un usuario
     */
    public function cambiarPassword(int $id): void
    {
        $this->checkAdmin();

        $usuario = Database::getInstance()->query(
            "SELECT * FROM usuarios WHERE id = ?",
            [$id]
        )->fetch();

        if (!$usuario) {
            $this->setFlash('error', 'Usuario no encontrado');
            $this->redirect('/usuarios');
        }

        $this->render('usuarios/cambiar_password', [
            'title' => 'Cambiar Contraseña',
            'usuario' => $usuario,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Usuarios', 'url' => APP_URL . '/usuarios'],
                ['label' => 'Cambiar Contraseña']
            ]
        ]);
    }

    /**
     * Guardar nueva contraseña
     */
    public function updatePassword(int $id): void
    {
        $this->checkAdmin();

        try {
            $usuario = Database::getInstance()->query(
                "SELECT * FROM usuarios WHERE id = ?",
                [$id]
            )->fetch();

            if (!$usuario) {
                throw new Exception('Usuario no encontrado');
            }

            $password = $this->post('password');
            $passwordConfirm = $this->post('password_confirm');

            if ($password !== $passwordConfirm) {
                throw new Exception('Las contraseñas no coinciden');
            }

            if (strlen($password) < 6) {
                throw new Exception('La contraseña debe tener al menos 6 caracteres');
            }

            Database::getInstance()->query(
                "UPDATE usuarios
                 SET password = ?, ultimo_cambio_password = ?
                 WHERE id = ?",
                [
                    password_hash($password, PASSWORD_DEFAULT),
                    date('Y-m-d H:i:s'),
                    $id
                ]
            );

            $this->setFlash('success', 'Contraseña actualizada exitosamente');
            $this->redirect('/usuarios');

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al cambiar contraseña: ' . $e->getMessage());
            $this->redirect('/usuarios/' . $id . '/cambiar-password');
        }
    }

    /**
     * Perfil del usuario actual
     */
    public function perfil(): void
    {
        // Obtener usuario completo
        $usuario = Database::getInstance()->query(
            "SELECT id, nombre, email, rol, activo, created_at, puede_eliminar, segunda_clave
             FROM usuarios WHERE id = ?",
            [Auth::id()]
        )->fetch();

        $this->render('usuarios/perfil', [
            'title' => 'Mi Perfil',
            'usuario' => $usuario,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Mi Perfil']
            ]
        ]);
    }

    /**
     * Configurar segunda clave para el administrador
     */
    public function configurarSegundaClave(): void
    {
        // Obtener usuario completo con segunda_clave
        $usuario = Database::getInstance()->query(
            "SELECT * FROM usuarios WHERE id = ?",
            [Auth::id()]
        )->fetch();

        $this->render('usuarios/segunda_clave', [
            'title' => 'Configurar Segunda Clave',
            'usuario' => $usuario,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Mi Perfil', 'url' => APP_URL . '/perfil'],
                ['label' => 'Segunda Clave']
            ]
        ]);
    }

    /**
     * Guardar segunda clave
     */
    public function guardarSegundaClave(): void
    {
        try {
            // Obtener usuario completo con password y segunda_clave
            $usuario = Database::getInstance()->query(
                "SELECT * FROM usuarios WHERE id = ?",
                [Auth::id()]
            )->fetch();

            $passwordActual = $this->post('password_actual');

            $passwordValido = password_verify($passwordActual, $usuario['password']);

            // Fallback: si el usuario ya tiene segunda clave, permitir usar esa como verificación
            if (!$passwordValido && !empty($usuario['segunda_clave'])) {
                $passwordValido = password_verify($passwordActual, $usuario['segunda_clave']);
            }

            if (!$passwordValido) {
                throw new Exception('La contraseña actual es incorrecta');
            }

            $segundaClave = $this->post('segunda_clave');
            $segundaClaveConfirm = $this->post('segunda_clave_confirm');

            if ($segundaClave !== $segundaClaveConfirm) {
                throw new Exception('Las segundas claves no coinciden');
            }

            if (strlen($segundaClave) < 6) {
                throw new Exception('La segunda clave debe tener al menos 6 caracteres');
            }

            if ($segundaClave === $passwordActual) {
                throw new Exception('La segunda clave debe ser diferente a la contraseña principal');
            }

            Database::getInstance()->query(
                "UPDATE usuarios SET segunda_clave = ? WHERE id = ?",
                [password_hash($segundaClave, PASSWORD_DEFAULT), $usuario['id']]
            );

            $this->setFlash('success', 'Segunda clave configurada exitosamente');
            $this->redirect('/perfil');

        } catch (Exception $e) {
            $this->setFlash('error', 'Error: ' . $e->getMessage());
            $this->redirect('/usuarios/segunda-clave');
        }
    }

    /**
     * Verificar segunda clave (AJAX)
     */
    public function verificarSegundaClave(): void
    {
        header('Content-Type: application/json');

        $segundaClave = $this->post('segunda_clave');

        // Obtener usuario completo con segunda_clave
        $usuario = Database::getInstance()->query(
            "SELECT * FROM usuarios WHERE id = ?",
            [Auth::id()]
        )->fetch();

        // Registrar intento
        Database::getInstance()->query(
            "INSERT INTO intentos_segunda_clave (usuario_id, operacion, exitoso, ip_address)
             VALUES (?, ?, ?, ?)",
            [$usuario['id'], 'verificacion', 0, $_SERVER['REMOTE_ADDR'] ?? '']
        );

        if (empty($usuario['segunda_clave'])) {
            echo json_encode(['success' => false, 'message' => 'No has configurado tu segunda clave']);
            exit;
        }

        if (password_verify($segundaClave, $usuario['segunda_clave'])) {
            $intentoId = Database::getInstance()->lastInsertId();
            Database::getInstance()->query(
                "UPDATE intentos_segunda_clave SET exitoso = 1 WHERE id = ?",
                [$intentoId]
            );

            $_SESSION['segunda_clave_verificada'] = time();

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Segunda clave incorrecta']);
        }
        exit;
    }
}
