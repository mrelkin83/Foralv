<?php
/**
 * CuentaCobroController - Controlador de cuentas de cobro
 */
class CuentaCobroController extends BaseController
{
    public function index(): void
    {
        $cuentas = CuentaCobroModel::query(
            "SELECT cc.*, cl.nombre as cliente_nombre, co.numero as contrato_numero
             FROM cuentas_cobro cc
             INNER JOIN clientes cl ON cc.cliente_id = cl.id
             LEFT JOIN contratos co ON cc.contrato_id = co.id
             ORDER BY cc.created_at DESC"
        );

        $this->render('cuentas_cobro/index', [
            'title' => 'Cuentas de Cobro',
            'cuentas' => $cuentas,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Cuentas de Cobro']
            ]
        ]);
    }

    public function create(): void
    {
        $db = Database::getInstance();

        // Obtener contratos activos
        $contratos = $db->query(
            "SELECT c.id, c.numero, c.cliente_id, cl.nombre as cliente_nombre
             FROM contratos c
             INNER JOIN clientes cl ON c.cliente_id = cl.id
             WHERE c.estado = 'activo'
             ORDER BY c.created_at DESC"
        );

        // Obtener todos los clientes
        $clientes = $db->query("SELECT id, nombre FROM clientes WHERE activo = 1 ORDER BY nombre ASC");

        $this->render('cuentas_cobro/form', [
            'title' => 'Nueva Cuenta de Cobro',
            'cuenta' => null,
            'contratos' => $contratos,
            'clientes' => $clientes,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Cuentas de Cobro', 'url' => APP_URL . '/cuentas-cobro'],
                ['label' => 'Nueva']
            ]
        ]);
    }

    public function store(): void
    {
        $items = json_decode($this->post('items_json'), true);

        if (empty($items)) {
            $this->setFlash('error', 'Debe agregar al menos un item a la cuenta de cobro');
            $this->redirect('/cuentas-cobro/crear');
        }

        // Validar que el cliente exista y esté activo (igual que en Contratos)
        $clienteId = (int) $this->post('cliente_id');
        $cliente = Database::getInstance()->query(
            "SELECT id, activo FROM clientes WHERE id = ?",
            [$clienteId]
        )->fetch();

        if (!$cliente || $cliente['activo'] != 1) {
            $this->setFlash('error', 'El cliente seleccionado no existe o está inactivo');
            $this->redirect('/cuentas-cobro/crear');
        }

        $total = array_sum(array_column($items, 'valor_total'));
        $descuento = (float) $this->post('descuento', 0);

        if ($descuento < 0 || $descuento > $total) {
            $this->setFlash('error', 'El descuento no puede ser negativo ni mayor al subtotal');
            $this->redirect('/cuentas-cobro/crear');
        }

        $cuentaData = [
            'numero' => CuentaCobroModel::generarNumero(),
            'contrato_id' => $this->post('contrato_id') ?: null,
            'contrato_numero_manual' => $this->post('contrato_numero_manual'),
            'cliente_id' => $clienteId,
            'fecha_emision' => $this->post('fecha_emision'),
            'ciudad' => $this->post('ciudad', 'Arauca'),
            'subtotal' => $total,
            'descuento' => $descuento,
            'total' => $total - $descuento,
            'total_letras' => $this->post('total_letras'),
            'concepto_adicional' => $this->post('concepto_adicional'),
            'estado' => 'borrador',
            'created_by' => Auth::id()
        ];

        try {
            $id = CuentaCobroModel::guardarConItems($cuentaData, $items);
            $this->setFlash('success', 'Cuenta de cobro creada exitosamente');
            $this->redirect('/cuentas-cobro/' . $id);
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al guardar la cuenta de cobro: ' . $e->getMessage());
            $this->redirect('/cuentas-cobro/crear');
        }
    }

    public function show(int $id): void
    {
        $cuenta = CuentaCobroModel::findWithItems($id);

        if (!$cuenta) {
            $this->setFlash('error', 'Cuenta de cobro no encontrada');
            $this->redirect('/cuentas-cobro');
        }

        $this->render('cuentas_cobro/show', [
            'title' => 'Cuenta de Cobro ' . $cuenta['numero'],
            'cuenta' => $cuenta,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Cuentas de Cobro', 'url' => APP_URL . '/cuentas-cobro'],
                ['label' => $cuenta['numero']]
            ]
        ]);
    }

    /**
     * Eliminar cuenta de cobro
     */
    public function delete(int $id): void
    {
        // Verificar que sea admin
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores pueden eliminar registros.');
            $this->redirect('/cuentas-cobro');
        }

        // Verificar segunda clave reciente (sesión)
        $verificada = $_SESSION['segunda_clave_verificada'] ?? 0;
        if ((time() - $verificada) > 60) {
            $this->setFlash('error', 'Debe validar su segunda clave para realizar esta acción.');
            $this->redirect('/cuentas-cobro');
        }

        try {
            // Eliminar items primero
            Database::getInstance()->query("DELETE FROM cuenta_cobro_items WHERE cuenta_cobro_id = ?", [$id]);
            // Eliminar cuenta
            CuentaCobroModel::delete($id);
            
            $this->setFlash('success', 'Cuenta de cobro eliminada exitosamente');
        } catch (Exception $e) {
            $this->setFlash('error', 'Error al eliminar: ' . $e->getMessage());
        }

        $this->redirect('/cuentas-cobro');
    }

    /**
     * GENERA PDF FUSIONADO: CUENTA DE COBRO + ADJUNTOS.pdf
     */
    public function generar(int $id): void
    {
        $cuentaPdfPath = '';
        try {
            require_once ROOT_PATH . '/vendor/autoload.php';
            
            $cuenta = CuentaCobroModel::findWithItems($id);
            if (!$cuenta) throw new Exception('Cuenta de cobro no encontrada');

            // ═══════════════════════════════════════════════════════════
            // PASO 1: GENERAR PDF BASE (CUENTA DE COBRO)
            // ═══════════════════════════════════════════════════════════
            // Generamos en TEMP para no ensuciar la carpeta de documentos
            $cuentaPdfPath = $this->generarPDFBase($cuenta);

            // ═══════════════════════════════════════════════════════════
            // PASO 2: FUSIONAR CON ADJUNTOS.PDF
            // ═══════════════════════════════════════════════════════════
            $adjuntosPdf = ROOT_PATH . '/docus/ADJUNTOS.pdf';
            
            if (!file_exists($adjuntosPdf)) {
                throw new Exception('CRÍTICO: El archivo /docus/ADJUNTOS.pdf no existe.');
            }

            // Usar FPDI para fusionar
            $pdf = new \setasign\Fpdi\Tcpdf\Fpdi();
            $pdf->SetCompression(true); 
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);

            // 2.1. Agregar la Cuenta de Cobro (desde el PDF temporal)
            $pageCount1 = $pdf->setSourceFile($cuentaPdfPath);
            for ($i = 1; $i <= $pageCount1; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);
            }

            // 2.2. Agregar Adjuntos
            try {
                $pageCount2 = $pdf->setSourceFile($adjuntosPdf);
                for ($i = 1; $i <= $pageCount2; $i++) {
                    $tpl = $pdf->importPage($i);
                    $size = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tpl);
                }
            } catch (Exception $e) {
                throw new Exception("Error al leer/fusionar ADJUNTOS.pdf: " . $e->getMessage());
            }

            // Guardar el PDF final fusionado
            $finalFileName = 'COBRO-' . $cuenta['numero'] . '.pdf';
            $finalPdfPath = STORAGE_DOCUMENTOS . '/' . $finalFileName;
            $pdf->Output($finalPdfPath, 'F');

            // ═══════════════════════════════════════════════════════════
            // PASO 3: LIMPIEZA Y RESPUESTA
            // ═══════════════════════════════════════════════════════════
            
            // Borrar PDF temporal
            if (file_exists($cuentaPdfPath)) {
                unlink($cuentaPdfPath);
            }

            // Actualizar base de datos
            CuentaCobroModel::update($id, [
                'archivo_generado' => $finalFileName,
                'estado' => 'emitida'
            ]);

            // Servir al navegador
            if (ob_get_length()) ob_clean();
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $finalFileName . '"');
            header('Content-Length: ' . filesize($finalPdfPath));
            readfile($finalPdfPath);
            exit;

        } catch (Exception $e) {
            // Limpieza en caso de error
            if (!empty($cuentaPdfPath) && file_exists($cuentaPdfPath)) {
                unlink($cuentaPdfPath);
            }
            error_log('Error en generar cuenta de cobro: ' . $e->getMessage());
            die('<h1>Error al generar cuenta de cobro</h1><p>' . $e->getMessage() . '</p><p><a href="' . APP_URL . '/cuentas-cobro">Volver</a></p>');
        }
    }

    /**
     * Genera el PDF base (solo la cuenta de cobro) en una ruta temporal
     */
    private function generarPDFBase(array $cuenta): string
    {
        $pdf = new TCPDF('P', 'mm', 'Letter', true, 'UTF-8', false);
        $pdf->SetCompression(true);
        $pdf->SetMargins(20, 25, 20);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(TRUE, 25);
        $pdf->AddPage();

        $orange = [245, 124, 0];
        $textDark = [30, 30, 30];

        // 1. Encabezado Derecha: CIUDAD Y FECHA
        $pdf->SetFont('helvetica', '', 11);
        $meses = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];
        $fEmision = strtotime($cuenta['fecha_emision']);
        $fechaTexto = ($cuenta['ciudad'] ?: 'Arauca') . ', ' . date('d', $fEmision) . ' de ' . $meses[date('m', $fEmision)] . ' de ' . date('Y', $fEmision);
        $pdf->Cell(0, 8, $fechaTexto, 0, 1, 'R');
        $pdf->Ln(5);

        // 2. TÍTULO
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor($orange[0], $orange[1], $orange[2]);
        $pdf->Cell(0, 10, 'CUENTA DE COBRO No. ' . $cuenta['numero'], 0, 1, 'C');
        $pdf->Ln(5);

        // 3. Destinatario (CLIENTE)
        $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 7, strtoupper($cuenta['cliente']['nombre']), 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 6, ($cuenta['cliente']['tipo_doc'] ?: 'CC') . ': ' . $cuenta['cliente']['numero_doc'], 0, 1, 'L');
        $pdf->Cell(0, 6, $cuenta['cliente']['direccion'] ?: '', 0, 1, 'L');
        $pdf->Ln(8);

        // 4. Empresa (DEBE A)
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, 'DEBE A:', 0, 1, 'L');
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 7, strtoupper(COBRADOR_NOMBRE), 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 6, 'NIT. ' . COBRADOR_NIT, 0, 1, 'L');
        $pdf->Ln(8);

        // 5. Valor Letras y Concepto
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, 'LA SUMA DE:', 0, 1, 'L');
        $pdf->SetFont('helvetica', 'I', 11);
        $pdf->MultiCell(0, 7, strtoupper($cuenta['total_letras']), 0, 'L');
        $pdf->Ln(2);
        
        $nroContrato = $cuenta['contrato'] ? $cuenta['contrato']['numero'] : ($cuenta['contrato_numero_manual'] ?: 'S/N');
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, "POR CONCEPTO DE ALQUILER DE EQUIPOS SEGÚN CONTRATO No. " . $nroContrato . ":", 0, 1, 'L');
        $pdf->Ln(4);

        // 6. Tabla Items
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->SetFillColor($orange[0], $orange[1], $orange[2]);
        $pdf->SetTextColor(255, 255, 255);
        $w = [8, 70, 22, 12, 28, 12, 28];
        $pdf->Cell($w[0], 8, '#', 1, 0, 'C', true);
        $pdf->Cell($w[1], 8, 'DESCRIPCIÓN', 1, 0, 'C', true);
        $pdf->Cell($w[2], 8, 'VALOR/DÍA', 1, 0, 'C', true);
        $pdf->Cell($w[3], 8, 'CANT.', 1, 0, 'C', true);
        $pdf->Cell($w[4], 8, 'FECHAS', 1, 0, 'C', true);
        $pdf->Cell($w[5], 8, 'DÍAS', 1, 0, 'C', true);
        $pdf->Cell($w[6], 8, 'SUBTOTAL', 1, 1, 'C', true);

        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
        foreach ($cuenta['items'] as $i => $item) {
            $fechas = ($item['fecha_desde'] && $item['fecha_hasta']) ? date('d/m', strtotime($item['fecha_desde'])) . ' - ' . date('d/m', strtotime($item['fecha_hasta'])) : "";
            $pdf->Cell($w[0], 7, $i + 1, 1, 0, 'C');
            $pdf->Cell($w[1], 7, substr($item['descripcion'], 0, 45), 1, 0, 'L');
            $pdf->Cell($w[2], 7, '$' . number_format($item['valor_dia'], 0, ',', '.'), 1, 0, 'R');
            $pdf->Cell($w[3], 7, $item['cantidad'], 1, 0, 'C');
            $pdf->Cell($w[4], 7, $fechas, 1, 0, 'C');
            $pdf->Cell($w[5], 7, $item['total_dias'] ?: '1', 1, 0, 'C');
            $pdf->Cell($w[6], 7, '$' . number_format($item['valor_total'], 0, ',', '.'), 1, 1, 'R');
        }

        // Fila Total
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(array_sum(array_slice($w, 0, 6)), 9, 'VALOR TOTAL A PAGAR:', 1, 0, 'R', true);
        $pdf->SetTextColor($orange[0], $orange[1], $orange[2]);
        $pdf->Cell($w[6], 9, '$' . number_format($cuenta['total'], 0, ',', '.'), 1, 1, 'R', true);
        $pdf->Ln(5);

        if (!empty($cuenta['concepto_adicional'])) {
            $pdf->SetTextColor($textDark[0], $textDark[1], $textDark[2]);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(0, 6, 'OBSERVACIONES:', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->MultiCell(0, 6, $cuenta['concepto_adicional'], 0, 'L');
        }

        // 7. Firma
        $pdf->Ln(15);
        $pdf->SetTextColor(0, 0, 0); 
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 6, 'Cordialmente,', 0, 1, 'L');

        $firmaPath = ROOT_PATH . '/docus/firma_sinfondo.png';
        if (file_exists($firmaPath)) {
            $pdf->Image($firmaPath, 20, $pdf->GetY() + 2, 45, 0, 'PNG');
            $pdf->Ln(20);
        } else {
            $pdf->Ln(15);
        }

        $pdf->Cell(70, 0.5, '', 'T');
        $pdf->Ln(1);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 6, strtoupper(COBRADOR_NOMBRE), 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 5, 'NIT. ' . COBRADOR_NIT, 0, 1, 'L');

        // Guardar en TEMP
        $path = STORAGE_TEMP . '/CC-BASE-' . $cuenta['numero'] . '.pdf';
        $pdf->Output($path, 'F');
        return $path;
    }
}
