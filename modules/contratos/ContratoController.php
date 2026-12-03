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
        // Contratos con cliente, pagado, saldo y estado de pago (un solo query)
        $contratos = ContratoModel::allConPago();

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

            // Forma de pago: completo / abono parcial / sin anticipo
            $modalidad = (string) $this->post('modalidad_pago', 'completo');
            if (!in_array($modalidad, ContratoModel::MODALIDADES, true)) {
                throw new Exception('La forma de pago seleccionada no es válida');
            }

            $valorTotal = (float) $this->post('valor_total');
            $metodoPago = (string) $this->post('metodo_pago', 'efectivo');
            $valorAbono = 0.0;

            if ($modalidad !== 'sin_anticipo' && !in_array($metodoPago, ContratoModel::METODOS_PAGO, true)) {
                throw new Exception('El método de pago seleccionado no es válido');
            }

            if ($modalidad === 'abono') {
                $valorAbono = round((float) $this->post('valor_abono', 0), 2);
                if ($valorAbono <= 0) {
                    throw new Exception('Debe indicar un valor de abono mayor a cero');
                }
                if ($valorAbono >= $valorTotal) {
                    throw new Exception('El abono debe ser menor al valor total del contrato; si paga todo, elija "Pago completo"');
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
                'valor_total' => $valorTotal,
                'modalidad_pago' => $modalidad,
                'autorizado_por' => $modalidad !== 'completo' ? Auth::id() : null,
                'fecha_autorizacion' => $modalidad !== 'completo' ? date('Y-m-d H:i:s') : null,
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

            // Registrar el pago inicial en caja según la modalidad:
            // completo -> valor_total (fijo: pago completo; indefinido: abono
            // sobre los días estimados, se ajusta al liquidar); abono -> solo
            // el monto abonado; sin_anticipo -> ningún movimiento.
            $avisoCaja = null;
            if ($modalidad !== 'sin_anticipo') {
                try {
                    require_once ROOT_PATH . '/modules/caja/CajaModel.php';
                    $contrato = ContratoModel::find($id);
                    $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();

                    if ($modalidad === 'abono') {
                        $conceptoBase = 'Abono inicial contrato ' . $contratoData['numero'];
                        $notas = 'Abono parcial al crear el contrato. Valor total: $' . number_format($valorTotal, 0, ',', '.');
                        $valorMov = $valorAbono;
                    } else {
                        $conceptoBase = $esIndefinido
                            ? 'Abono inicial contrato ' . $contratoData['numero'] . ' (' . $diasEstimados . ' días estimados)'
                            : 'Pago adelantado contrato ' . $contratoData['numero'];
                        $notas = $esIndefinido
                            ? 'Abono inicial de contrato indefinido. Se ajustará al liquidar.'
                            : 'Registro automático al crear contrato';
                        $valorMov = $valorTotal;
                    }

                    CajaModel::registrarMovimiento([
                        'tipo' => 'ingreso',
                        'concepto' => $conceptoBase . ' - ' . ($cliente['nombre'] ?? 'Cliente'),
                        'contrato_id' => $id,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => $valorMov,
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => $notas
                    ]);
                } catch (Exception $e) {
                    error_log('Error al registrar contrato en caja: ' . $e->getMessage());
                    $avisoCaja = ' ADVERTENCIA: el pago NO quedó registrado en caja (' . $e->getMessage() . '). Regístralo manualmente.';
                }
            }

            if ($modalidad !== 'completo') {
                AuditoriaModel::log('crear', 'contratos', $id, 'Contrato ' . $contratoData['numero'] . ' creado con forma de pago ' . $modalidad . ($modalidad === 'abono' ? ' (abono $' . number_format($valorAbono, 0) . ' de $' . number_format($valorTotal, 0) . ')' : ''), ['modalidad_pago' => $modalidad, 'valor_total' => $valorTotal, 'abono' => $valorAbono]);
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

        // ¿Los documentos de "Documentos a Imprimir" saldrán con firma y huella?
        $firmaVigente = FirmaModel::vigentePorContrato($id);
        $docsFirmados = false;
        if ($firmaVigente && $firmaVigente['estado'] === 'firmado') {
            try {
                require_once MODULES_PATH . '/firmas/FirmaDocumentoService.php';
                $docsFirmados = (new FirmaDocumentoService())->firmaValida($id) !== null;
            } catch (Throwable $e) {
                error_log('Firma show: ' . $e->getMessage());
            }
        }

        // Estado de pago
        $pagado = ContratoModel::getPagado($id);
        $saldo = ContratoModel::getSaldo($contrato, $pagado);
        $pagos = ContratoModel::getPagos($id);
        $autorizadoPor = null;
        if (!empty($contrato['autorizado_por'])) {
            $u = Database::getInstance()->query("SELECT nombre FROM usuarios WHERE id = ?", [$contrato['autorizado_por']])->fetch();
            $autorizadoPor = $u['nombre'] ?? null;
        }

        $this->render('contratos/show', [
            'title' => 'Contrato ' . $contrato['numero'],
            'contrato' => $contrato,
            'pagado' => $pagado,
            'saldo' => $saldo,
            'valorACobrar' => ContratoModel::getValorACobrar($contrato),
            'estadoPago' => ContratoModel::estadoPago($saldo, $pagado),
            'pagos' => $pagos,
            'autorizadoPor' => $autorizadoPor,
            'firma' => $firmaVigente,
            'docsFirmados' => $docsFirmados,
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

            // Hash de lo que ve el cliente (variables + plantillas) antes de guardar; solo si hay firma activa
            $hayFirmaActiva = FirmaModel::count("contrato_id = ? AND estado IN ('firmado', 'pendiente')", [$id]) > 0;
            $servicioFirma = null;
            $hashAntes = null;
            if ($hayFirmaActiva) {
                require_once MODULES_PATH . '/firmas/FirmaDocumentoService.php';
                $servicioFirma = new FirmaDocumentoService();
                $hashAntes = $servicioFirma->hashDocumento($id);
            }

            ContratoModel::update($id, $data);

            // La firma solo sigue siendo válida si lo que verá/vio el cliente no cambió:
            // se compara el hash (variables de contrato y acta + plantillas), que cubre
            // ítems, canon, cliente, fechas, observaciones, etc.
            $firmaAnulada = $hayFirmaActiva
                && !hash_equals($hashAntes, $servicioFirma->hashDocumento($id))
                && FirmaModel::anularPorEstados($id, ['firmado', 'pendiente'], 'Contrato modificado después de enviar/firmar') > 0;

            if ($firmaAnulada) {
                $this->setFlash('warning', 'Contrato actualizado exitosamente. La firma electrónica fue anulada porque el contrato cambió; envíelo a firmar de nuevo.');
            } else {
                $this->setFlash('success', 'Contrato actualizado exitosamente');
            }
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

            // Lo ya pagado según caja (ingresos - egresos del contrato) y el
            // saldo real contra el valor liquidado.
            $pagadoAntes = ContratoModel::getPagado($id);
            $diferencia = round($valorLiquidado - $pagadoAntes, 2);
            $saldoLiquidacion = max($diferencia, 0.0);

            // Cuánto paga ahora: por defecto el saldo; puede ser 0 o parcial.
            $metodoPago = (string) $this->post('metodo_pago', 'efectivo');
            $pagaAhora = 0.0;
            if ($saldoLiquidacion > 0) {
                $pagaAhora = round((float) $this->post('valor_pago', $saldoLiquidacion), 2);
                if ($pagaAhora < 0 || $pagaAhora > $saldoLiquidacion) {
                    throw new Exception('El valor que paga ahora debe estar entre $0 y el saldo de $' . number_format($saldoLiquidacion, 0, ',', '.'));
                }
            }
            if (($pagaAhora > 0 || $diferencia < 0) && !in_array($metodoPago, ContratoModel::METODOS_PAGO, true)) {
                throw new Exception('El método de pago seleccionado no es válido');
            }

            // Actualizar contrato: valor_total se conserva como el abono
            // original; valor_liquidado es el valor real definitivo.
            Database::getInstance()->query(
                "UPDATE contratos SET fecha_fin = ?, fecha_liquidacion = ?, valor_liquidado = ?, estado = 'finalizado', updated_at = NOW() WHERE id = ?",
                [$fechaLiquidacion, $fechaLiquidacion, $valorLiquidado, $id]
            );

            // Caja: si el cliente debe, solo se registra lo que paga ahora (el
            // resto queda como saldo pendiente, abonable luego). Si pagó de
            // más, se reembolsa la diferencia (egreso), como antes.
            $avisoCaja = null;
            try {
                require_once ROOT_PATH . '/modules/caja/CajaModel.php';
                $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();
                $nombreCliente = $cliente['nombre'] ?? 'Cliente';
                $resumen = 'Pagado antes: $' . number_format($pagadoAntes, 0, ',', '.') . '. Liquidado (' . $diasUsados . ' días): $' . number_format($valorLiquidado, 0, ',', '.') . '.';

                if ($pagaAhora > 0) {
                    CajaModel::registrarMovimiento([
                        'tipo' => 'ingreso',
                        'concepto' => 'Pago liquidación contrato ' . $contrato['numero'] . ' (' . $diasUsados . ' días) - ' . $nombreCliente,
                        'contrato_id' => $id,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => $pagaAhora,
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => $resumen . ' Cobrado ahora: $' . number_format($pagaAhora, 0, ',', '.') . '.'
                    ]);
                } elseif ($diferencia < 0) {
                    CajaModel::registrarMovimiento([
                        'tipo' => 'egreso',
                        'concepto' => 'Reembolso liquidación contrato ' . $contrato['numero'] . ' (' . $diasUsados . ' días) - ' . $nombreCliente,
                        'contrato_id' => $id,
                        'cliente_id' => $contrato['cliente_id'],
                        'valor' => abs($diferencia),
                        'metodo_pago' => $metodoPago,
                        'referencia' => null,
                        'notas' => $resumen . ' Reembolsado: $' . number_format(abs($diferencia), 0, ',', '.') . '.'
                    ]);
                }
            } catch (Exception $e) {
                error_log('Error al registrar liquidación en caja: ' . $e->getMessage());
                $avisoCaja = ' ADVERTENCIA: el pago NO quedó registrado en caja (' . $e->getMessage() . '). Regístralo manualmente.';
            }

            $saldoFinal = round($saldoLiquidacion - ($avisoCaja ? 0 : $pagaAhora), 2);
            $abonoInicial = $pagadoAntes;

            AuditoriaModel::log(
                'liquidar',
                'contratos',
                $id,
                'Liquidación contrato ' . $contrato['numero'] . ' - $' . number_format($valorLiquidado, 0) . ' por ' . $diasUsados . ' días (pagado antes: $' . number_format($abonoInicial, 0) . ', paga ahora: $' . number_format($pagaAhora, 0) . ', saldo: $' . number_format($saldoFinal, 0) . ')',
                ['numero' => $contrato['numero'], 'dias' => $diasUsados, 'valor_liquidado' => $valorLiquidado, 'pagado_antes' => $abonoInicial, 'paga_ahora' => $pagaAhora, 'saldo' => $saldoFinal]
            );

            $mensaje = 'Contrato liquidado: ' . $diasUsados . ' días, valor $' . number_format($valorLiquidado, 0, ',', '.') . ' (pagado antes: $' . number_format($pagadoAntes, 0, ',', '.') . ').';
            if ($pagaAhora > 0 && !$avisoCaja) {
                $mensaje .= ' Cobrado ahora: $' . number_format($pagaAhora, 0, ',', '.') . '.';
            }
            if ($saldoFinal > 0) {
                $mensaje .= ' Saldo pendiente: $' . number_format($saldoFinal, 0, ',', '.') . ' (se puede registrar como abono).';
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
     * Registra un abono posterior sobre el saldo de un contrato
     * (admin u operador). Si la caja no está disponible, NO registra nada.
     *
     * @param int $id
     * @return void
     */
    public function registrarAbono(int $id): void
    {
        try {
            $contrato = ContratoModel::find($id);

            if (!$contrato) {
                throw new Exception('Contrato no encontrado');
            }
            if ($contrato['estado'] === 'cancelado') {
                throw new Exception('No se pueden registrar abonos en un contrato cancelado');
            }

            $metodoPago = (string) $this->post('metodo_pago', 'efectivo');
            if (!in_array($metodoPago, ContratoModel::METODOS_PAGO, true)) {
                throw new Exception('El método de pago seleccionado no es válido');
            }

            $saldo = ContratoModel::getSaldo($contrato);
            $monto = round((float) $this->post('valor_abono', 0), 2);

            if ($saldo <= 0) {
                throw new Exception('El contrato no tiene saldo pendiente');
            }
            if ($monto <= 0) {
                throw new Exception('El valor del abono debe ser mayor a cero');
            }
            if ($monto > $saldo) {
                throw new Exception('El abono ($' . number_format($monto, 0, ',', '.') . ') supera el saldo pendiente ($' . number_format($saldo, 0, ',', '.') . ')');
            }

            require_once ROOT_PATH . '/modules/caja/CajaModel.php';
            $cliente = Database::getInstance()->query("SELECT nombre FROM clientes WHERE id = ?", [$contrato['cliente_id']])->fetch();

            try {
                CajaModel::registrarMovimiento([
                    'tipo' => 'ingreso',
                    'concepto' => 'Abono contrato ' . $contrato['numero'] . ' - ' . ($cliente['nombre'] ?? 'Cliente'),
                    'contrato_id' => $id,
                    'cliente_id' => $contrato['cliente_id'],
                    'valor' => $monto,
                    'metodo_pago' => $metodoPago,
                    'referencia' => null,
                    'notas' => 'Abono posterior sobre el saldo del contrato'
                ]);
            } catch (Exception $e) {
                throw new Exception('No se registró el abono: ' . $e->getMessage());
            }

            $saldoNuevo = round($saldo - $monto, 2);
            AuditoriaModel::log('editar', 'contratos', $id, 'Abono contrato ' . $contrato['numero'] . ' - $' . number_format($monto, 0) . ' (saldo: $' . number_format($saldoNuevo, 0) . ')', ['numero' => $contrato['numero'], 'valor' => $monto, 'metodo_pago' => $metodoPago, 'saldo' => $saldoNuevo]);

            $this->setFlash('success', 'Abono de $' . number_format($monto, 0, ',', '.') . ' registrado.' . ($saldoNuevo > 0 ? ' Saldo pendiente: $' . number_format($saldoNuevo, 0, ',', '.') . '.' : ' El contrato quedó pagado.'));
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al registrar abono: ' . $e->getMessage());
        }

        $this->redirect('/contratos/' . $id);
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
                'modalidad_pago' => 'completo',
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
