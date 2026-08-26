<?php
/**
 * EquipoController - Controlador de equipos/herramientas
 */
class EquipoController extends BaseController
{
    /**
     * Lista todos los equipos
     *
     * @return void
     */
    public function index(): void
    {
        $buscar = $this->get('buscar', '');
        $estado = $this->get('estado', '');

        $where = "1=1";
        $params = [];

        if ($buscar) {
            $where .= " AND (nombre LIKE ? OR descripcion LIKE ? OR serial LIKE ?)";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
            $params[] = "%$buscar%";
        }

        if ($estado) {
            $where .= " AND estado = ?";
            $params[] = $estado;
        }

        $equipos = EquipoModel::where($where, $params, 'nombre ASC');

        $this->render('equipos/index', [
            'title' => 'Equipos',
            'equipos' => $equipos,
            'buscar' => $buscar,
            'estado' => $estado,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Equipos']
            ]
        ]);
    }

    /**
     * Muestra el formulario de creación
     *
     * @return void
     */
    public function create(): void
    {
        $this->render('equipos/form', [
            'title' => 'Nuevo Equipo',
            'equipo' => null,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Equipos', 'url' => APP_URL . '/equipos'],
                ['label' => 'Nuevo']
            ]
        ]);
    }

    /**
     * Guarda un nuevo equipo
     *
     * @return void
     */
    public function store(): void
    {
        $data = [
            'nombre' => $this->post('nombre'),
            'descripcion' => $this->post('descripcion'),
            'serial' => $this->post('serial'),
            'valor_diario' => (float) $this->post('valor_diario'),
            'valor_semanal' => (float) $this->post('valor_semanal'),
            'valor_mensual' => (float) $this->post('valor_mensual'),
            'valor_reposicion' => (float) $this->post('valor_reposicion'),
            'stock_total' => (int) $this->post('stock_total', 1),
            'unidad_medida' => $this->post('unidad_medida', 'c/u'),
            'estado' => $this->post('estado', 'disponible'),
            'caracteristicas' => $this->post('caracteristicas')
        ];

        // Validar campos requeridos
        $errors = $this->validate($data, ['nombre', 'valor_diario']);

        if (!empty($errors)) {
            $this->setFlash('error', 'Por favor complete todos los campos requeridos');
            $this->redirect('/equipos/crear');
        }

        if (!$this->valoresValidos($data)) {
            $this->setFlash('error', 'Los valores y el stock no pueden ser negativos');
            $this->redirect('/equipos/crear');
        }

        try {
            EquipoModel::create($data);
            $this->setFlash('success', 'Equipo registrado exitosamente');
            $this->redirect('/equipos');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al guardar el equipo: ' . $e->getMessage());
            $this->redirect('/equipos/crear');
        }
    }

    /**
     * Muestra el formulario de edición
     *
     * @param int $id ID del equipo
     * @return void
     */
    public function edit(int $id): void
    {
        $equipo = EquipoModel::find($id);

        if (!$equipo) {
            $this->setFlash('error', 'Equipo no encontrado');
            $this->redirect('/equipos');
        }

        $this->render('equipos/form', [
            'title' => 'Editar Equipo',
            'equipo' => $equipo,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Equipos', 'url' => APP_URL . '/equipos'],
                ['label' => 'Editar']
            ]
        ]);
    }

    /**
     * Actualiza un equipo
     *
     * @param int $id ID del equipo
     * @return void
     */
    public function update(int $id): void
    {
        $data = [
            'nombre' => $this->post('nombre'),
            'descripcion' => $this->post('descripcion'),
            'serial' => $this->post('serial'),
            'valor_diario' => (float) $this->post('valor_diario'),
            'valor_semanal' => (float) $this->post('valor_semanal'),
            'valor_mensual' => (float) $this->post('valor_mensual'),
            'valor_reposicion' => (float) $this->post('valor_reposicion'),
            'stock_total' => (int) $this->post('stock_total'),
            'unidad_medida' => $this->post('unidad_medida'),
            'estado' => $this->post('estado'),
            'caracteristicas' => $this->post('caracteristicas')
        ];

        if (!$this->valoresValidos($data)) {
            $this->setFlash('error', 'Los valores y el stock no pueden ser negativos');
            $this->redirect('/equipos/' . $id . '/editar');
        }

        try {
            EquipoModel::update($id, $data);
            $this->setFlash('success', 'Equipo actualizado exitosamente');
            $this->redirect('/equipos');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al actualizar el equipo: ' . $e->getMessage());
            $this->redirect('/equipos/' . $id . '/editar');
        }
    }

    /**
     * Elimina un equipo
     *
     * @param int $id ID del equipo
     * @return void
     */
    public function delete(int $id): void
    {
        // Verificar que sea admin
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden eliminar registros.');
            $this->redirect('/equipos');
        }

        // Verificar segunda clave reciente (sesión)
        $verificada = $_SESSION['segunda_clave_verificada'] ?? 0;
        if ((time() - $verificada) > 60) {
            $this->setFlash('error', 'Debe validar su segunda clave para realizar esta acción.');
            $this->redirect('/equipos');
        }

        try {
            $equipo = EquipoModel::find($id);
            EquipoModel::delete($id);

            if ($equipo) {
                AuditoriaModel::log('eliminar', 'equipos', $id, 'Eliminación equipo: ' . $equipo['nombre'], ['nombre' => $equipo['nombre'], 'serial' => $equipo['serial'] ?? '']);
            }

            $this->setFlash('success', 'Equipo eliminado exitosamente');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al eliminar el equipo: ' . $e->getMessage());
        }

        $this->redirect('/equipos');
    }

    /**
     * Rechaza valores monetarios o stock negativos (el HTML min="0" es
     * fácilmente evitable con DevTools/curl, así que se revalida en servidor)
     *
     * @param array $data
     * @return bool
     */
    private function valoresValidos(array $data): bool
    {
        foreach (['valor_diario', 'valor_semanal', 'valor_mensual', 'valor_reposicion', 'stock_total'] as $campo) {
            if (($data[$campo] ?? 0) < 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Control de stock y disponibilidad en tiempo real
     *
     * @return void
     */
    public function stock(): void
    {
        $disponibilidad = Database::getInstance()->query(
            "SELECT * FROM v_disponibilidad_equipos ORDER BY nombre ASC"
        )->fetchAll();

        $enAlerta = array_values(array_filter(
            $disponibilidad,
            fn($e) => $e['porcentaje_disponible'] !== null && $e['porcentaje_disponible'] <= 20
        ));

        $this->render('equipos/stock', [
            'title' => 'Control de Stock',
            'disponibilidad' => $disponibilidad,
            'enAlerta' => $enAlerta,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Equipos', 'url' => APP_URL . '/equipos'],
                ['label' => 'Stock']
            ]
        ]);
    }

    /**
     * Endpoint AJAX: disponibilidad de un equipo puntual (o de todos)
     *
     * @return void
     */
    public function disponibilidad(): void
    {
        $equipoId = (int) $this->get('equipo_id', 0);

        if ($equipoId > 0) {
            $data = Database::getInstance()->query(
                "SELECT * FROM v_disponibilidad_equipos WHERE id = ?",
                [$equipoId]
            )->fetch();

            $this->jsonResponse($data ?: ['error' => 'Equipo no encontrado']);
        }

        $data = Database::getInstance()->query(
            "SELECT * FROM v_disponibilidad_equipos ORDER BY nombre ASC"
        )->fetchAll();

        $this->jsonResponse($data);
    }

    /**
     * Endpoint para búsqueda AJAX
     *
     * @return void
     */
    public function buscar(): void
    {
        $query = $this->get('q', '');

        if (strlen($query) < 2) {
            $this->jsonResponse([]);
        }

        $equipos = EquipoModel::where(
            "(nombre LIKE ? OR descripcion LIKE ?) AND estado = 'disponible'",
            ["%$query%", "%$query%"],
            'nombre ASC'
        );

        $this->jsonResponse($equipos);
    }
}
