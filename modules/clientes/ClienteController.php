<?php
/**
 * ClienteController - Controlador de clientes/arrendatarios
 */
class ClienteController extends BaseController
{
    /**
     * Lista todos los clientes
     *
     * @return void
     */
    public function index(): void
    {
        $buscar = $this->get('buscar', '');

        if ($buscar) {
            $clientes = ClienteModel::search($buscar);
        } else {
            $clientes = ClienteModel::where('activo = 1', [], 'nombre ASC');
        }

        // Cargar conteo de contratos por cliente
        foreach ($clientes as &$cliente) {
            $stmt = Database::getInstance()->query(
                "SELECT COUNT(*) as total FROM contratos WHERE cliente_id = ?",
                [$cliente['id']]
            );
            $cliente['total_contratos'] = (int) $stmt->fetch()['total'];
        }

        $this->render('clientes/index', [
            'title' => 'Clientes',
            'clientes' => $clientes,
            'buscar' => $buscar,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Clientes']
            ]
        ]);
    }

    /**
     * Muestra el detalle de un cliente
     *
     * @param int $id ID del cliente
     * @return void
     */
    public function show(int $id): void
    {
        $cliente = ClienteModel::findWithContratos($id);

        if (!$cliente) {
            $this->setFlash('error', 'Cliente no encontrado');
            $this->redirect('/clientes');
        }

        $this->render('clientes/show', [
            'title' => 'Detalle de Cliente',
            'cliente' => $cliente,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Clientes', 'url' => APP_URL . '/clientes'],
                ['label' => $cliente['nombre']]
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
        $this->render('clientes/form', [
            'title' => 'Nuevo Cliente',
            'cliente' => null,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Clientes', 'url' => APP_URL . '/clientes'],
                ['label' => 'Nuevo']
            ]
        ]);
    }

    /**
     * Guarda un nuevo cliente
     *
     * @return void
     */
    public function store(): void
    {
        $data = [
            'nombre' => $this->post('nombre'),
            'tipo_doc' => $this->post('tipo_doc', 'CC'),
            'numero_doc' => $this->post('numero_doc'),
            'telefono' => $this->post('telefono'),
            'email' => $this->post('email'),
            'direccion' => $this->post('direccion'),
            'ciudad' => $this->post('ciudad', 'Arauca'),
            'codeudor_nombre' => $this->post('codeudor_nombre'),
            'codeudor_doc' => $this->post('codeudor_doc'),
            'codeudor_telefono' => $this->post('codeudor_telefono'),
            'notas' => $this->post('notas')
        ];

        // Validar campos requeridos
        $errors = $this->validate($data, ['nombre', 'numero_doc']);

        if (!empty($errors)) {
            $this->setFlash('error', 'Por favor complete todos los campos requeridos');
            $this->redirect('/clientes/crear');
        }

        // Verificar si ya existe un cliente con ese documento
        $existente = Database::getInstance()->query(
            "SELECT id, activo FROM clientes WHERE numero_doc = ? LIMIT 1",
            [$data['numero_doc']]
        )->fetch();

        if ($existente) {
            if ($existente['activo'] == 1) {
                $this->setFlash('error', 'Ya existe un cliente activo con ese número de documento');
                $this->redirect('/clientes/crear');
            }

            // Si existe pero inactivo: liberar el documento del registro antiguo
            Database::getInstance()->query(
                "UPDATE clientes SET numero_doc = NULL WHERE id = ?",
                [$existente['id']]
            );
        }

        try {
            $id = ClienteModel::create($data);
            $this->setFlash('success', 'Cliente registrado exitosamente');
            $this->redirect('/clientes/' . $id);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al guardar el cliente');
            $this->redirect('/clientes/crear');
        }
    }

    /**
     * Muestra el formulario de edición
     *
     * @param int $id ID del cliente
     * @return void
     */
    public function edit(int $id): void
    {
        $cliente = ClienteModel::find($id);

        if (!$cliente) {
            $this->setFlash('error', 'Cliente no encontrado');
            $this->redirect('/clientes');
        }

        $this->render('clientes/form', [
            'title' => 'Editar Cliente',
            'cliente' => $cliente,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Clientes', 'url' => APP_URL . '/clientes'],
                ['label' => 'Editar']
            ]
        ]);
    }

    /**
     * Actualiza un cliente
     *
     * @param int $id ID del cliente
     * @return void
     */
    public function update(int $id): void
    {
        $data = [
            'nombre' => $this->post('nombre'),
            'tipo_doc' => $this->post('tipo_doc'),
            'numero_doc' => $this->post('numero_doc'),
            'telefono' => $this->post('telefono'),
            'email' => $this->post('email'),
            'direccion' => $this->post('direccion'),
            'ciudad' => $this->post('ciudad'),
            'codeudor_nombre' => $this->post('codeudor_nombre'),
            'codeudor_doc' => $this->post('codeudor_doc'),
            'codeudor_telefono' => $this->post('codeudor_telefono'),
            'notas' => $this->post('notas')
        ];

        // Verificar que el documento no exista (excepto el actual)
        if (ClienteModel::existeDocumento($data['numero_doc'], $id)) {
            $this->setFlash('error', 'Ya existe otro cliente con ese número de documento');
            $this->redirect('/clientes/' . $id . '/editar');
        }

        try {
            ClienteModel::update($id, $data);
            $this->setFlash('success', 'Cliente actualizado exitosamente');
            $this->redirect('/clientes/' . $id);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al actualizar el cliente');
            $this->redirect('/clientes/' . $id . '/editar');
        }
    }

    /**
     * Elimina (desactiva) un cliente
     *
     * @param int $id ID del cliente
     * @return void
     */
    public function delete(int $id): void
    {
        // Verificar que sea admin
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden eliminar registros.');
            $this->redirect('/clientes');
        }

        // Verificar que haya validado su segunda clave recientemente (sesión)
        $verificada = $_SESSION['segunda_clave_verificada'] ?? 0;
        if ((time() - $verificada) > 60) {
            $this->setFlash('error', 'Debe validar su segunda clave para realizar esta acción.');
            $this->redirect('/clientes');
        }

        // Verificar que no tenga contratos activos
        $contratosActivos = Database::getInstance()->query(
            "SELECT COUNT(*) as total FROM contratos WHERE cliente_id = ? AND estado = 'activo'",
            [$id]
        )->fetch();

        if ($contratosActivos['total'] > 0) {
            $this->setFlash('error', 'No se puede eliminar el cliente porque tiene contratos activos. Finalice o cancele sus contratos primero.');
            $this->redirect('/clientes');
        }

        $modo = $this->post('modo', 'solo_cliente');

        try {
            if ($modo === 'con_documentos') {
                // Eliminar contratos y sus items
                $contratos = Database::getInstance()->query(
                    "SELECT id FROM contratos WHERE cliente_id = ?",
                    [$id]
                )->fetchAll();

                foreach ($contratos as $c) {
                    Database::getInstance()->query("DELETE FROM contrato_items WHERE contrato_id = ?", [$c['id']]);
                    Database::getInstance()->query("DELETE FROM contratos WHERE id = ?", [$c['id']]);
                }

                // Eliminar cuentas de cobro
                $cuentas = Database::getInstance()->query(
                    "SELECT id FROM cuentas_cobro WHERE cliente_id = ?",
                    [$id]
                )->fetchAll();

                foreach ($cuentas as $cc) {
                    Database::getInstance()->query("DELETE FROM cuenta_cobro_items WHERE cuenta_cobro_id = ?", [$cc['id']]);
                    Database::getInstance()->query("DELETE FROM cuentas_cobro WHERE id = ?", [$cc['id']]);
                }

                // Eliminar cliente
                Database::getInstance()->query("DELETE FROM clientes WHERE id = ?", [$id]);

                AuditoriaModel::log('eliminar', 'clientes', $id, 'Eliminación permanente de cliente y todos sus documentos');
                $this->setFlash('success', 'Cliente y todos sus documentos eliminados permanentemente');
            } else {
                // Solo desactivar cliente, conservar documentos
                ClienteModel::update($id, ['activo' => 0]);

                AuditoriaModel::log('eliminar', 'clientes', $id, 'Desactivación de cliente (documentos conservados)');
                $this->setFlash('success', 'Cliente desactivado. Sus documentos se conservan.');
            }
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al eliminar el cliente');
        }

        $this->redirect('/clientes');
    }

    /**
     * Endpoint para búsqueda AJAX (autocomplete)
     *
     * @return void
     */
    public function buscar(): void
    {
        $query = $this->get('q', '');

        if (strlen($query) < 2) {
            $this->jsonResponse([]);
        }

        $clientes = ClienteModel::search($query);

        $resultado = array_map(function($cliente) {
            return [
                'id' => $cliente['id'],
                'nombre' => $cliente['nombre'],
                'tipo_doc' => $cliente['tipo_doc'],
                'numero_doc' => $cliente['numero_doc'],
                'telefono' => $cliente['telefono'],
                'email' => $cliente['email'],
                'ciudad' => $cliente['ciudad']
            ];
        }, $clientes);

        $this->jsonResponse($resultado);
    }
}
