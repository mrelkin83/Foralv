<?php
/**
 * CajaController - Controlador de cierre de caja diario
 */
class CajaController extends BaseController
{
    /**
     * Vista principal de caja del día
     *
     * @return void
     */
    public function index(): void
    {
        $caja = CajaModel::findWithMovimientos(
            CajaModel::obtenerOCrearHoy()['id']
        );

        // Calcular totales
        $totalIngresos = 0;
        $totalEgresos = 0;
        foreach ($caja['movimientos'] as $mov) {
            if ($mov['tipo'] === 'ingreso') {
                $totalIngresos += $mov['valor'];
            } else {
                $totalEgresos += $mov['valor'];
            }
        }

        $this->render('caja/index', [
            'title' => 'Caja del Día',
            'caja' => $caja,
            'movimientos' => $caja['movimientos'],
            'totalIngresos' => $totalIngresos,
            'totalEgresos' => $totalEgresos,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Caja']
            ]
        ]);
    }

    /**
     * Registra un ingreso
     *
     * @return void
     */
    public function registrarIngreso(): void
    {
        try {
            CajaModel::registrarMovimiento([
                'tipo' => 'ingreso',
                'concepto' => $this->post('concepto'),
                'valor' => $this->post('valor'),
                'metodo_pago' => $this->post('metodo_pago'),
                'referencia' => $this->post('referencia'),
                'notas' => $this->post('notas')
            ]);

            $this->setFlash('success', 'Ingreso registrado exitosamente');
        } catch (Exception $e) {
            $this->setFlash('error', $e->getMessage());
        }

        $this->redirect('/caja');
    }

    /**
     * Registra un egreso
     *
     * @return void
     */
    public function registrarEgreso(): void
    {
        try {
            CajaModel::registrarMovimiento([
                'tipo' => 'egreso',
                'concepto' => $this->post('concepto'),
                'valor' => $this->post('valor'),
                'metodo_pago' => $this->post('metodo_pago'),
                'referencia' => $this->post('referencia'),
                'notas' => $this->post('notas')
            ]);

            $this->setFlash('success', 'Egreso registrado exitosamente');
        } catch (Exception $e) {
            $this->setFlash('error', $e->getMessage());
        }

        $this->redirect('/caja');
    }

    /**
     * Cierra la caja del día y genera PDF
     *
     * @return void
     */
    public function cerrar(): void
    {
        $cajaId = (int) $this->post('caja_id');
        $notas = $this->post('notas');

        try {
            CajaModel::cerrarCaja($cajaId, $notas);
            $this->setFlash('success', 'Caja cerrada exitosamente');

            // Redirigir a generar PDF automáticamente
            $this->redirect('/caja/' . $cajaId . '/pdf');

        } catch (Exception $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/caja');
        }
    }

    /**
     * Genera el PDF de cierre de caja
     *
     * @param int $id ID de la caja
     * @return void
     */
    public function pdf(int $id): void
    {
        if (!class_exists('TCPDF')) {
            require_once ROOT_PATH . '/vendor/autoload.php';
        }

        $caja = CajaModel::findWithMovimientos($id);

        if (!$caja) {
            die('Caja no encontrada');
        }

        // ═══════════════════════════════════════════════════════════
        // Generar PDF de cierre de caja con TCPDF
        // ═══════════════════════════════════════════════════════════

        $pdf = new TCPDF('P', 'mm', 'Letter', true, 'UTF-8', false);
        $pdf->SetCreator('FORALV');
        $pdf->SetAuthor(EMPRESA_NOMBRE);
        $pdf->SetTitle('Cierre de Caja - ' . $caja['fecha']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20, 20, 20);
        $pdf->AddPage();

        // Encabezado
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, strtoupper(EMPRESA_NOMBRE), 0, 1, 'C');
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'RESUMEN DE CAJA DIARIA', 0, 1, 'C');
        $pdf->Ln(3);

        // Fecha y detalles
        $pdf->SetFont('helvetica', 'B', 11);
        $formatter = new IntlDateFormatter('es_CO', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
        $fechaTexto = $formatter->format(strtotime($caja['fecha']));
        $pdf->Cell(0, 6, 'Fecha: ' . ucfirst($fechaTexto), 0, 1, 'L');

        if ($caja['cerrada_at']) {
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, 'Cerrada por: ' . Auth::name() . ' - ' . date('d/m/Y H:i', strtotime($caja['cerrada_at'])), 0, 1, 'L');
        }

        $pdf->Ln(3);

        // Línea separadora
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(5);

        // Resumen financiero
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(100, 6, 'SALDO INICIAL:', 0, 0, 'L');
        $pdf->Cell(0, 6, '$ ' . number_format($caja['saldo_inicial'], 0, ',', '.'), 0, 1, 'R');

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(100, 6, 'TOTAL INGRESOS:', 0, 0, 'L');
        $pdf->SetTextColor(0, 128, 0);
        $pdf->Cell(0, 6, '$ ' . number_format($caja['total_ingresos'], 0, ',', '.'), 0, 1, 'R');

        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(100, 6, 'TOTAL EGRESOS:', 0, 0, 'L');
        $pdf->SetTextColor(255, 0, 0);
        $pdf->Cell(0, 6, '$ ' . number_format($caja['total_egresos'], 0, ',', '.'), 0, 1, 'R');

        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(2);
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(2);

        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(100, 8, 'SALDO FINAL:', 0, 0, 'L');
        $pdf->SetFillColor(245, 124, 0);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(0, 8, '$ ' . number_format($caja['saldo_final'], 0, ',', '.'), 0, 1, 'R', true);

        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(5);

        // Doble línea separadora
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(1);
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(5);

        // Detalle de movimientos
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 6, 'DETALLE DE MOVIMIENTOS:', 0, 1, 'L');
        $pdf->Ln(3);

        // Ingresos
        $ingresos = array_filter($caja['movimientos'], fn($m) => $m['tipo'] === 'ingreso');
        if (!empty($ingresos)) {
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetFillColor(0, 128, 0);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(0, 7, 'INGRESOS:', 0, 1, 'L', true);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(1);

            $pdf->SetFont('helvetica', '', 9);
            foreach ($ingresos as $mov) {
                $hora = date('H:i', strtotime($mov['created_at']));
                $pdf->Cell(15, 5, $hora, 0, 0, 'L');
                $pdf->Cell(120, 5, $mov['concepto'], 0, 0, 'L');
                $pdf->Cell(30, 5, '$ ' . number_format($mov['valor'], 0, ',', '.'), 0, 0, 'R');
                $pdf->Cell(0, 5, '[' . ucfirst($mov['metodo_pago']) . ']', 0, 1, 'R');
            }
            $pdf->Ln(3);
        }

        // Egresos
        $egresos = array_filter($caja['movimientos'], fn($m) => $m['tipo'] === 'egreso');
        if (!empty($egresos)) {
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetFillColor(255, 0, 0);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(0, 7, 'EGRESOS:', 0, 1, 'L', true);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(1);

            $pdf->SetFont('helvetica', '', 9);
            foreach ($egresos as $mov) {
                $hora = date('H:i', strtotime($mov['created_at']));
                $pdf->Cell(15, 5, $hora, 0, 0, 'L');
                $pdf->Cell(120, 5, $mov['concepto'], 0, 0, 'L');
                $pdf->Cell(30, 5, '$ ' . number_format($mov['valor'], 0, ',', '.'), 0, 0, 'R');
                $pdf->Cell(0, 5, '[' . ucfirst($mov['metodo_pago']) . ']', 0, 1, 'R');
            }
        }

        // Notas
        if (!empty($caja['notas'])) {
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(0, 6, 'Observaciones:', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 9);
            $pdf->MultiCell(0, 5, $caja['notas'], 0, 'L');
        }

        // Firma
        $pdf->Ln(15);
        $pdf->Line(20, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(2);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, 'Firma responsable: ____________________________________', 0, 1, 'L');

        // Guardar y servir PDF
        $filename = 'CAJA-' . $caja['fecha'] . '.pdf';
        $pdfPath = STORAGE_DOCUMENTOS . '/' . $filename;
        $pdf->Output($pdfPath, 'F');

        // Servir PDF al navegador
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Content-Length: ' . filesize($pdfPath));
        readfile($pdfPath);
        exit;
    }

    /**
     * Historial de cajas cerradas
     *
     * @return void
     */
    public function historial(): void
    {
        $historial = CajaModel::getHistorial(60);

        $this->render('caja/historial', [
            'title' => 'Historial de Caja',
            'historial' => $historial,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Caja', 'url' => APP_URL . '/caja'],
                ['label' => 'Historial']
            ]
        ]);
    }
}
