<?php
/**
 * ContratoController - Controlador de contratos de arrendamiento
 */
class ContratoController extends BaseController
{
    /**
     * Lista todos los contratos
     *
     * @return void
     */
    public function index(): void
    {
        $contratos = ContratoModel::all();

        // Cargar datos de clientes
        foreach ($contratos as &$contrato) {
            $stmt = Database::getInstance()->query(
                "SELECT nombre FROM clientes WHERE id = ?",
                [$contrato['cliente_id']]
            );
            $cliente = $stmt->fetch();
            $contrato['cliente_nombre'] = $cliente['nombre'] ?? 'Sin cliente';
        }

        $this->render('contratos/index', [
            'title' => 'Contratos',
            'contratos' => $contratos,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Contratos']
            ]
        ]);
    }

    /**
     * Muestra el formulario para crear un nuevo contrato
     *
     * @return void
     */
    public function create(): void
    {
        $numero = ContratoModel::generarNumero();
        $clientes = ClienteModel::where('activo = ?', [1]);

        $equipos = Database::getInstance()->query(
            "SELECT e.*,
                    COALESCE(SUM(CASE WHEN c.estado = 'activo' THEN ci.cantidad ELSE 0 END), 0) as en_uso
             FROM equipos e
             LEFT JOIN contrato_items ci ON ci.equipo_id = e.id
             LEFT JOIN contratos c ON c.id = ci.contrato_id
             WHERE e.estado != 'dado_baja'
             GROUP BY e.id
             ORDER BY e.nombre"
        )->fetchAll();

        $this->render('contratos/form', [
            'title' => 'Nuevo Contrato',
            'contrato' => [
                'numero' => $numero,
                'fecha_inicio' => date('Y-m-d'),
                'fecha_fin' => date('Y-m-d', strtotime('+8 days')),
                'estado' => 'activo',
                'tipo_duracion' => 'fijo'
            ],
            'clientes' => $clientes,
            'equipos' => $equipos,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Contratos', 'url' => APP_URL . '/contratos'],
                ['label' => 'Nuevo']
            ]
        ]);
    }

    /**
     * Guarda un nuevo contrato
     *
     * @return void
     */
    public function store(): void
    {
        try {
            $tipoDuracion = $this->post('tipo_duracion', 'fijo');
            $esIndefinido = ($tipoDuracion === 'indefinido');

            // Validar que el cliente existe y está activo
            $clienteId = (int) $this->post('cliente_id');
            $cliente = Database::getInstance()->query(
                "SELECT id, activo FROM clientes WHERE id = ?",
                [$clienteId]
            )->fetch();

            if (!$cliente || $cliente['activo'] != 1) {
                throw new Exception('El cliente seleccionado no existe o está inactivo');
            }

            // En un contrato indefinido no se conoce la fecha de devolución, pero
            // sí una duración aproximada dada por el cliente. Sobre esos días
            // estimados se calcula y cobra el abono inicial (ver liquidar()).
            $diasEstimados = null;
            if ($esIndefinido) {
                $diasEstimados = (int) $this->post('dias_estimados', 0);
                if ($diasEstimados < 1) {
                    throw new Exception('Debe indicar los días estimados para calcular el abono inicial');
                }
            }

            // Datos del contrato
            $contratoData = [
                'numero' => $this->post('numero'),
                'cliente_id' => $clienteId,
                'fecha_inicio' => $this->post('fecha_inicio'),
                'fecha_fin' => $esIndefinido ? null : $this->post('fecha_fin'),
                'tipo_duracion' => $tipoDuracion,
                'dias_estimados' => $diasEstimados,
                'valor_total' => (float) $this->post('valor_total'),
                'estado' => $this->post('estado', 'activo'),
                'observaciones' => $this->post('observaciones', ''),
                'created_by' => Auth::id()
            ];

            // Items del contrato
            $items = [];
            $itemsData = $this->post('items', []);

            if (is_string($itemsData)) {
                $itemsData = json_decode($itemsData, true);
            }

            if (empty($itemsData)) {
                throw new Exception('Debe agregar al menos un equipo al contrato');
            }

            // Validar disponibilidad de stock
            foreach ($itemsData as $item) {
                $equipoId = !empty($item['equipo_id']) ? (int) $item['equipo_id'] : null;
                $cantidad = (int) $item['cantidad'];

                if ($equipoId) {
                    $equipo = Database::getInstance()->query(
                        "SELECT nombre, stock_total FROM equipos WHERE id = ?",
                        [$equipoId]
                    )->fetch();

                    if ($equipo) {
                        $enUso = Database::getInstance()->query(
                            "SELECT COALESCE(SUM(ci.cantidad), 0) as total
                             FROM contrato_items ci
                             JOIN contratos c ON ci.contrato_id = c.id AND c.estado = 'activo'
                             WHERE ci.equipo_id = ?",
                            [$equipoId]
                        )->fetch()['total'];

                        $disponible = $equipo['stock_total'] - $enUso;

                        if ($cantidad > $disponible) {
                            throw new Exception(
                                "Stock insuficiente: {$equipo['nombre']}\n" .
                                "Solicitado: {$cantidad} | Disponible: {$disponible} | En uso: {$enUso}"
                            );
                        }
                    }
                }

                $items[] = [
                    'equipo_id' => $equipoId,
                    'descripcion' => $item['descripcion'] ?? '',
                    'cantidad' => $cantidad,
                    'serial_codigo' => $item['serial_codigo'] ?? '',
                    'estado_entrega' => $item['estado_entrega'] ?? 'Bueno',
                    'valor_unitario' => (float) $item['valor_unitario'],
                    'valor_total' => (float) $item['valor_total']
                ];
            }

            // Guardar contrato con items
            $id = ContratoModel::guardarConItems($contratoData, $items, $esIndefinido);

            // Registrar el abono en caja: para contratos fijos es el pago
            // completo; para indefinidos es el abono calculado sobre los días
            // estimados (se ajusta contra lo real cuando se liquide).
            $avisoCaja = null;
            try {
                require_once ROOT_PATH . '/modules/caja/CajaModel.php';
                $contrato = ContratoModel::find($id);
                $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();
                $metodoPago = $_POST['metodo_pago'] ?? 'efectivo';
                $conceptoBase = $esIndefinido
                    ? 'Abono inicial contrato ' . $contratoData['numero'] . ' (' . $diasEstimados . ' días estimados)'
                    : 'Pago adelantado contrato ' . $contratoData['numero'];

                $movimientoData = [
                    'tipo' => 'ingreso',
                    'concepto' => $conceptoBase . ' - ' . ($cliente['nombre'] ?? 'Cliente'),
                    'contrato_id' => $id,
                    'cliente_id' => $contrato['cliente_id'],
                    'valor' => $contratoData['valor_total'],
                    'metodo_pago' => $metodoPago,
                    'referencia' => null,
                    'notas' => $esIndefinido
                        ? 'Abono inicial de contrato indefinido. Se ajustará al liquidar.'
                        : 'Registro automático al crear contrato'
                ];

                CajaModel::registrarMovimiento($movimientoData);
            } catch (Exception $e) {
                error_log('Error al registrar contrato en caja: ' . $e->getMessage());
                $avisoCaja = ' ADVERTENCIA: el pago NO quedó registrado en caja (' . $e->getMessage() . '). Regístralo manualmente.';
            }

            $this->setFlash($avisoCaja ? 'warning' : 'success', 'Contrato creado exitosamente.' . ($avisoCaja ?? ''));
            $this->redirect('/contratos/' . $id);

        } catch (Exception $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/contratos/crear');
        }
    }

    /**
     * Muestra los detalles de un contrato
     *
     * @param int $id
     * @return void
     */
    public function show(int $id): void
    {
        $contrato = ContratoModel::findWithDetails($id);

        if (!$contrato) {
            $this->setFlash('error', 'Contrato no encontrado');
            $this->redirect('/contratos');
        }

        // Cargar equipos de cada item
        foreach ($contrato['items'] as &$item) {
            if ($item['equipo_id']) {
                $item['equipo'] = EquipoModel::find($item['equipo_id']);
            }
        }

        $this->render('contratos/show', [
            'title' => 'Contrato ' . $contrato['numero'],
            'contrato' => $contrato,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Contratos', 'url' => APP_URL . '/contratos'],
                ['label' => $contrato['numero']]
            ]
        ]);
    }

    /**
     * Muestra el formulario para editar un contrato
     *
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $contrato = ContratoModel::findWithDetails($id);

        if (!$contrato) {
            $this->setFlash('error', 'Contrato no encontrado');
            $this->redirect('/contratos');
        }

        // No permitir editar contratos finalizados o cancelados
        if (in_array($contrato['estado'], ['finalizado', 'cancelado'])) {
            $this->setFlash('error', 'No se puede editar un contrato finalizado o cancelado');
            $this->redirect('/contratos/' . $id);
        }

        $clientes = ClienteModel::where('activo = ?', [1]);
        $equipos = Database::getInstance()->query(
            "SELECT e.*,
                    COALESCE(SUM(CASE WHEN c.estado = 'activo' THEN ci.cantidad ELSE 0 END), 0) as en_uso
             FROM equipos e
             LEFT JOIN contrato_items ci ON ci.equipo_id = e.id
             LEFT JOIN contratos c ON c.id = ci.contrato_id
             WHERE e.estado != 'dado_baja'
             GROUP BY e.id
             ORDER BY e.nombre"
        )->fetchAll();

        $this->render('contratos/form', [
            'title' => 'Editar Contrato',
            'contrato' => $contrato,
            'clientes' => $clientes,
            'equipos' => $equipos,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Contratos', 'url' => APP_URL . '/contratos'],
                ['label' => $contrato['numero'], 'url' => APP_URL . '/contratos/' . $id],
                ['label' => 'Editar']
            ]
        ]);
    }

    /**
     * Actualiza un contrato existente
     *
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        try {
            $contrato = ContratoModel::find($id);

            if (!$contrato) {
                throw new Exception('Contrato no encontrado');
            }

            $clienteId = (int) $this->post('cliente_id');

            // Validar que el cliente existe (si se está cambiando)
            if ($clienteId && $clienteId != $contrato['cliente_id']) {
                $cliente = Database::getInstance()->query(
                    "SELECT id, activo FROM clientes WHERE id = ?",
                    [$clienteId]
                )->fetch();
                if (!$cliente || $cliente['activo'] != 1) {
                    throw new Exception('El cliente seleccionado no existe o está inactivo');
                }
            }

            $data = [
                'cliente_id' => $clienteId ?: $contrato['cliente_id'],
                'fecha_inicio' => $this->post('fecha_inicio'),
                'fecha_fin' => $this->post('fecha_fin'),
                'tipo_duracion' => $this->post('tipo_duracion', $contrato['tipo_duracion'] ?? 'fijo'),
                'valor_total' => (float) $this->post('valor_total'),
                'estado' => $this->post('estado', $contrato['estado']),
                'observaciones' => $this->post('observaciones', '')
            ];

            // Si es indefinido, fecha_fin va null
            if ($data['tipo_duracion'] === 'indefinido') {
                $data['fecha_fin'] = null;
            }

            ContratoModel::update($id, $data);

            $this->setFlash('success', 'Contrato actualizado exitosamente');
            $this->redirect('/contratos/' . $id);

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al actualizar contrato: ' . $e->getMessage());
            $this->redirect('/contratos/' . $id . '/editar');
        }
    }

    /**
     * Liquida un contrato indefinido (abierto)
     * Calcula el valor real basado en los días transcurridos
     *
     * @param int $id
     * @return void
     */
    public function liquidar(int $id): void
    {
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden liquidar contratos.');
            $this->redirect('/contratos/' . $id);
        }

        try {
            $contrato = ContratoModel::findWithDetails($id);

            if (!$contrato) {
                throw new Exception('Contrato no encontrado');
            }

            if ($contrato['estado'] !== 'activo') {
                throw new Exception('Solo se pueden liquidar contratos activos');
            }

            $fechaLiquidacion = $this->post('fecha_liquidacion', date('Y-m-d'));
            $fechaInicio = $contrato['fecha_inicio'];
            $diasUsados = max(1, (int) ceil((strtotime($fechaLiquidacion) - strtotime($fechaInicio)) / 86400) + 1);

            // Calcular valor total basado en los días REALES de uso
            $valorLiquidado = 0;
            foreach ($contrato['items'] as $item) {
                $valorLiquidado += $item['cantidad'] * $item['valor_unitario'] * $diasUsados;
            }

            // El abono ya cobrado al crear el contrato (0 si es un contrato
            // viejo de antes de este cambio, que nunca cobró abono).
            $abonoInicial = (float) $contrato['valor_total'];
            $diferencia = round($valorLiquidado - $abonoInicial, 2);

            // Actualizar contrato: valor_total se conserva como el abono
            // original; valor_liquidado es el valor real definitivo.
            Database::getInstance()->query(
                "UPDATE contratos SET fecha_fin = ?, fecha_liquidacion = ?, valor_liquidado = ?, estado = 'finalizado', updated_at = NOW() WHERE id = ?",
                [$fechaLiquidacion, $fechaLiquidacion, $valorLiquidado, $id]
            );

            // Registrar en caja solo la DIFERENCIA contra el abono ya cobrado:
            // excedente (ingreso) si usó más días de los estimados, reembolso
            // (egreso) si usó menos. Si coincide exacto, no hay nada que mover.
            $avisoCaja = null;
            try {
                require_once ROOT_PATH . '/modules/caja/CajaModel.php';
                $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();
                $metodoPago = $this->post('metodo_pago', 'efectivo');
                $nombreCliente = $cliente['nombre'] ?? 'Cliente';

                if ($diferencia > 0) {
                    $movimientoData = [
                        'tipo' => 'ingreso',
                        'concepto' => 'Excedente liquidación contrato ' . $contrato['numero'] . ' (' . $diasUsados . ' días) - ' . $nombreCliente,
                        'contrato_id' => $id,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => $diferencia,
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => "Abono inicial: \${$abonoInicial}. Liquidado ({$diasUsados} días): \${$valorLiquidado}. Excedente cobrado: \${$diferencia}."
                    ];
                    CajaModel::registrarMovimiento($movimientoData);
                } elseif ($diferencia < 0) {
                    $movimientoData = [
                        'tipo' => 'egreso',
                        'concepto' => 'Reembolso liquidación contrato ' . $contrato['numero'] . ' (' . $diasUsados . ' días) - ' . $nombreCliente,
                        'contrato_id' => $id,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => abs($diferencia),
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => "Abono inicial: \${$abonoInicial}. Liquidado ({$diasUsados} días): \${$valorLiquidado}. Reembolsado: \$" . abs($diferencia) . "."
                    ];
                    CajaModel::registrarMovimiento($movimientoData);
                }
                // $diferencia == 0: el abono cubrió exactamente lo usado, nada que mover en caja
            } catch (Exception $e) {
                error_log('Error al registrar liquidación en caja: ' . $e->getMessage());
                $avisoCaja = ' ADVERTENCIA: el pago NO quedó registrado en caja (' . $e->getMessage() . '). Regístralo manualmente.';
            }

            AuditoriaModel::log(
                'liquidar',
                'contratos',
                $id,
                'Liquidación contrato ' . $contrato['numero'] . ' - $' . number_format($valorLiquidado, 0) . ' por ' . $diasUsados . ' días (abono: $' . number_format($abonoInicial, 0) . ', diferencia: $' . number_format($diferencia, 0) . ')',
                ['numero' => $contrato['numero'], 'dias' => $diasUsados, 'valor_liquidado' => $valorLiquidado, 'abono_inicial' => $abonoInicial, 'diferencia' => $diferencia]
            );

            $mensaje = 'Contrato liquidado: ' . $diasUsados . ' días, valor $' . number_format($valorLiquidado, 0, ',', '.') . ' (abono ya cobrado: $' . number_format($abonoInicial, 0, ',', '.') . ').';
            if ($diferencia > 0) {
                $mensaje .= ' Excedente cobrado: $' . number_format($diferencia, 0, ',', '.') . '.';
            } elseif ($diferencia < 0) {
                $mensaje .= ' Reembolsado al cliente: $' . number_format(abs($diferencia), 0, ',', '.') . '.';
            }

            $this->setFlash($avisoCaja ? 'warning' : 'success', $mensaje . ($avisoCaja ?? ''));
            $this->redirect('/contratos/' . $id);

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al liquidar contrato: ' . $e->getMessage());
            $this->redirect('/contratos/' . $id);
        }
    }

    /**
     * Renueva un contrato (copia datos y asigna nuevas fechas)
     *
     * @param int $id
     * @return void
     */
    public function renovar(int $id): void
    {
        try {
            $contrato = ContratoModel::findWithDetails($id);

            if (!$contrato) {
                throw new Exception('Contrato no encontrado');
            }

            $nuevaFechaInicio = $this->post('fecha_inicio', date('Y-m-d'));
            $nuevaFechaFin = $this->post('fecha_fin');
            $esIndefinido = $this->post('tipo_duracion', $contrato['tipo_duracion'] ?? 'fijo') === 'indefinido';

            if (!$esIndefinido && empty($nuevaFechaFin)) {
                $nuevaFechaFin = date('Y-m-d', strtotime($nuevaFechaInicio . ' +8 days'));
            }

            // Para fijo: días reales según fechas. Para indefinido: días
            // ESTIMADOS dados por el cliente, usados para calcular el abono.
            $dias = 0;
            $diasEstimados = null;
            if ($esIndefinido) {
                $diasEstimados = (int) $this->post('dias_estimados', 0);
                if ($diasEstimados < 1) {
                    throw new Exception('Debe indicar los días estimados para calcular el abono inicial');
                }
                $dias = $diasEstimados;
            } else {
                $dias = max(1, (int) ceil((strtotime($nuevaFechaFin) - strtotime($nuevaFechaInicio)) / 86400) + 1);
            }

            $valorTotal = 0;
            $items = [];
            foreach ($contrato['items'] as $item) {
                $itemTotal = $item['cantidad'] * $item['valor_unitario'] * $dias;
                $valorTotal += $itemTotal;
                $items[] = [
                    'equipo_id' => $item['equipo_id'],
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'serial_codigo' => $item['serial_codigo'] ?? '',
                    'estado_entrega' => $item['estado_entrega'] ?? 'Bueno',
                    'valor_unitario' => $item['valor_unitario'],
                    'valor_total' => $itemTotal
                ];
            }

            $numero = ContratoModel::generarNumero();
            $contratoData = [
                'numero' => $numero,
                'cliente_id' => $contrato['cliente_id'],
                'fecha_inicio' => $nuevaFechaInicio,
                'fecha_fin' => $esIndefinido ? null : $nuevaFechaFin,
                'tipo_duracion' => $esIndefinido ? 'indefinido' : 'fijo',
                'dias_estimados' => $diasEstimados,
                'valor_total' => $valorTotal,
                'estado' => 'activo',
                'observaciones' => 'Renovación del contrato ' . $contrato['numero'],
                'created_by' => Auth::id()
            ];

            $nuevoId = ContratoModel::guardarConItems($contratoData, $items, $esIndefinido);

            // Registrar el abono en caja (fijo: pago completo; indefinido:
            // abono sobre los días estimados, se ajusta al liquidar)
            $avisoCaja = null;
            if ($valorTotal > 0) {
                try {
                    require_once ROOT_PATH . '/modules/caja/CajaModel.php';
                    $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();
                    $metodoPago = $this->post('metodo_pago', 'efectivo');
                    $conceptoBase = $esIndefinido
                        ? 'Abono inicial renovación contrato ' . $numero . ' (' . $dias . ' días estimados)'
                        : 'Renovación contrato ' . $numero . ' (' . $dias . ' días)';
                    CajaModel::registrarMovimiento([
                        'tipo' => 'ingreso',
                        'concepto' => $conceptoBase . ' - ' . ($cliente['nombre'] ?? 'Cliente'),
                        'contrato_id' => $nuevoId,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => $valorTotal,
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => 'Renovación del contrato ' . $contrato['numero']
                    ]);
                } catch (Exception $e) {
                    error_log('Error al registrar renovación en caja: ' . $e->getMessage());
                    $avisoCaja = ' ADVERTENCIA: el pago NO quedó registrado en caja (' . $e->getMessage() . '). Regístralo manualmente.';
                }
            }

            AuditoriaModel::log('renovar', 'contratos', $nuevoId, 'Renovación contrato ' . $contrato['numero'] . ' → ' . $numero . ' (' . ($esIndefinido ? 'indefinido' : $dias . ' días') . ')', ['origen' => $contrato['numero'], 'nuevo' => $numero, 'dias' => $dias, 'valor' => $valorTotal]);

            $this->setFlash($avisoCaja ? 'warning' : 'success', 'Contrato renovado exitosamente. Nuevo número: ' . $numero . ($avisoCaja ?? ''));
            $this->redirect('/contratos/' . $nuevoId);

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al renovar contrato: ' . $e->getMessage());
            $this->redirect('/contratos/' . $id);
        }
    }

    /**
     * Elimina un contrato
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        // Verificar que sea admin
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden eliminar registros.');
            $this->redirect('/contratos');
        }

        // Verificar segunda clave reciente (sesión)
        $verificada = $_SESSION['segunda_clave_verificada'] ?? 0;
        if ((time() - $verificada) > 60) {
            $this->setFlash('error', 'Debe validar su segunda clave para realizar esta acción.');
            $this->redirect('/contratos');
        }

        try {
            $contrato = ContratoModel::find($id);

            if (!$contrato) {
                throw new Exception('Contrato no encontrado');
            }

            // Eliminar items del contrato
            Database::getInstance()->query(
                "DELETE FROM contrato_items WHERE contrato_id = ?",
                [$id]
            );

            // Eliminar contrato
            ContratoModel::delete($id);

            AuditoriaModel::log('eliminar', 'contratos', $id, 'Eliminación contrato ' . $contrato['numero'], ['numero' => $contrato['numero'], 'cliente_id' => $contrato['cliente_id']]);

            $this->setFlash('success', 'Contrato eliminado exitosamente');

        } catch (Exception $e) {
            $this->setFlash('error', 'Error al eliminar contrato: ' . $e->getMessage());
        }

        $this->redirect('/contratos');
    }
}
