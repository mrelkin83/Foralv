<?php
/**
 * ReporteController - Controlador de reportes y estadísticas
 *
 * Genera reportes de ventas, alquileres e ingresos por fecha
 */
class ReporteController extends BaseController
{
    /**
     * Vista principal de reportes
     *
     * @return void
     */
    public function index(): void
    {
        // Obtener parámetros de búsqueda
        $fechaDesde = $this->get('fecha_desde', date('Y-m-01')); // Primer día del mes
        $fechaHasta = $this->get('fecha_hasta', date('Y-m-d'));  // Hoy
        $tipoBusqueda = $this->get('tipo', 'rango'); // rango, dia, mes, año

        // Ajustar fechas según tipo de búsqueda
        switch ($tipoBusqueda) {
            case 'hoy':
                $fechaDesde = $fechaHasta = date('Y-m-d');
                break;
            case 'mes':
                $mes = $this->get('mes', date('Y-m'));
                $fechaDesde = $mes . '-01';
                $fechaHasta = date('Y-m-t', strtotime($fechaDesde));
                break;
            case 'año':
                $año = $this->get('año', date('Y'));
                $fechaDesde = $año . '-01-01';
                $fechaHasta = $año . '-12-31';
                break;
        }

        // Obtener datos
        $db = Database::getInstance();

        // ═══════════════════════════════════════════════════════════════
        // 1. VENTAS DEL DÍA (Ingresos de hoy)
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                COUNT(*) as total_transacciones,
                COALESCE(SUM(valor), 0) as total_ingresos
             FROM caja_movimientos
             WHERE tipo = 'ingreso'
             AND DATE(created_at) = CURDATE()"
        );
        $ventasHoy = $stmt->fetch();

        // ═══════════════════════════════════════════════════════════════
        // 2. INGRESOS POR RANGO DE FECHAS
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                DATE(created_at) as fecha,
                COUNT(*) as cantidad,
                SUM(valor) as total
             FROM caja_movimientos
             WHERE tipo = 'ingreso'
             AND DATE(created_at) BETWEEN ? AND ?
             GROUP BY DATE(created_at)
             ORDER BY fecha DESC",
            [$fechaDesde, $fechaHasta]
        );
        $ingresosPorDia = $stmt->fetchAll();

        // ═══════════════════════════════════════════════════════════════
        // 3. CUENTAS DE COBRO DEL PERIODO
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                cc.id,
                cc.numero,
                cc.fecha_emision,
                cc.total,
                cc.estado,
                c.nombre as cliente_nombre
             FROM cuentas_cobro cc
             INNER JOIN clientes c ON c.id = cc.cliente_id
             WHERE DATE(cc.fecha_emision) BETWEEN ? AND ?
             ORDER BY cc.fecha_emision DESC",
            [$fechaDesde, $fechaHasta]
        );
        $cuentasCobro = $stmt->fetchAll();

        // ═══════════════════════════════════════════════════════════════
        // 4. CONTRATOS ACTIVOS DEL PERIODO
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                co.id,
                co.numero,
                co.fecha_inicio,
                co.fecha_fin,
                co.canon as valor_total,
                co.estado,
                c.nombre as cliente_nombre
             FROM contratos co
             INNER JOIN clientes c ON c.id = co.cliente_id
             WHERE DATE(co.fecha_inicio) BETWEEN ? AND ?
             ORDER BY co.fecha_inicio DESC",
            [$fechaDesde, $fechaHasta]
        );
        $contratos = $stmt->fetchAll();

        // ═══════════════════════════════════════════════════════════════
        // 5. RESUMEN TOTAL DEL PERIODO
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN valor ELSE 0 END), 0) as total_ingresos,
                COALESCE(SUM(CASE WHEN tipo = 'egreso' THEN valor ELSE 0 END), 0) as total_egresos,
                COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN valor ELSE -valor END), 0) as saldo_neto
             FROM caja_movimientos
             WHERE DATE(created_at) BETWEEN ? AND ?",
            [$fechaDesde, $fechaHasta]
        );
        $resumenPeriodo = $stmt->fetch();

        // ═══════════════════════════════════════════════════════════════
        // 6. EQUIPOS MÁS ALQUILADOS DEL PERIODO
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                e.nombre,
                COUNT(ci.id) as veces_alquilado,
                SUM(ci.cantidad) as unidades_totales,
                SUM(ci.valor_total) as ingresos_generados
             FROM contrato_items ci
             INNER JOIN equipos e ON e.id = ci.equipo_id
             INNER JOIN contratos c ON c.id = ci.contrato_id
             WHERE DATE(c.fecha_inicio) BETWEEN ? AND ?
             GROUP BY e.id, e.nombre
             ORDER BY veces_alquilado DESC
             LIMIT 10",
            [$fechaDesde, $fechaHasta]
        );
        $equiposPopulares = $stmt->fetchAll();

        // ═══════════════════════════════════════════════════════════════
        // 7. CLIENTES MÁS ACTIVOS DEL PERIODO
        // ═══════════════════════════════════════════════════════════════
        $stmt = $db->query(
            "SELECT
                cl.nombre,
                COUNT(DISTINCT cc.id) as cuentas_cobro,
                COUNT(DISTINCT co.id) as contratos,
                COALESCE(SUM(cc.total), 0) as total_facturado
             FROM clientes cl
             LEFT JOIN cuentas_cobro cc ON cc.cliente_id = cl.id
                AND DATE(cc.fecha_emision) BETWEEN ? AND ?
             LEFT JOIN contratos co ON co.cliente_id = cl.id
                AND DATE(co.fecha_inicio) BETWEEN ? AND ?
             GROUP BY cl.id, cl.nombre
             HAVING cuentas_cobro > 0 OR contratos > 0
             ORDER BY total_facturado DESC
             LIMIT 10",
            [$fechaDesde, $fechaHasta, $fechaDesde, $fechaHasta]
        );
        $clientesActivos = $stmt->fetchAll();

        $this->render('reportes/index', [
            'title' => 'Reportes y Estadísticas',
            'ventasHoy' => $ventasHoy,
            'ingresosPorDia' => $ingresosPorDia,
            'cuentasCobro' => $cuentasCobro,
            'contratos' => $contratos,
            'resumenPeriodo' => $resumenPeriodo,
            'equiposPopulares' => $equiposPopulares,
            'clientesActivos' => $clientesActivos,
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'tipoBusqueda' => $tipoBusqueda,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => APP_URL . '/dashboard'],
                ['label' => 'Reportes']
            ]
        ]);
    }

    /**
     * Exportar reporte a PDF
     *
     * @return void
     */
    public function exportarPDF(): void
    {
        // Obtener parámetros
        $fechaDesde = $this->get('fecha_desde', date('Y-m-01'));
        $fechaHasta = $this->get('fecha_hasta', date('Y-m-d'));

        if (!class_exists('TCPDF')) {
            require_once ROOT_PATH . '/vendor/autoload.php';
        }

        $db = Database::getInstance();

        // Obtener datos del periodo
        $stmt = $db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN valor ELSE 0 END), 0) as total_ingresos,
                COALESCE(SUM(CASE WHEN tipo = 'egreso' THEN valor ELSE 0 END), 0) as total_egresos
             FROM caja_movimientos
             WHERE DATE(created_at) BETWEEN ? AND ?",
            [$fechaDesde, $fechaHasta]
        );
        $resumen = $stmt->fetch();

        // Crear PDF
        $pdf = new TCPDF('P', 'mm', 'Letter', true, 'UTF-8', false);
        $pdf->SetCreator(EMPRESA_NOMBRE);
        $pdf->SetTitle('Reporte de Ventas - ' . $fechaDesde . ' a ' . $fechaHasta);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20, 20, 20);
        $pdf->AddPage();

        // Encabezado
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, strtoupper(EMPRESA_NOMBRE), 0, 1, 'C');
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'REPORTE DE VENTAS Y ALQUILERES', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, 'Periodo: ' . date('d/m/Y', strtotime($fechaDesde)) . ' - ' . date('d/m/Y', strtotime($fechaHasta)), 0, 1, 'C');
        $pdf->Ln(5);

        // Resumen
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'RESUMEN DEL PERIODO', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(100, 6, 'Total Ingresos:', 0, 0, 'L');
        $pdf->SetTextColor(0, 128, 0);
        $pdf->Cell(0, 6, '$' . number_format($resumen['total_ingresos'], 0, ',', '.'), 0, 1, 'R');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(100, 6, 'Total Egresos:', 0, 0, 'L');
        $pdf->SetTextColor(255, 0, 0);
        $pdf->Cell(0, 6, '$' . number_format($resumen['total_egresos'], 0, ',', '.'), 0, 1, 'R');
        $pdf->SetTextColor(0, 0, 0);

        // Guardar y servir
        $filename = 'REPORTE-' . $fechaDesde . '-' . $fechaHasta . '.pdf';
        $filepath = STORAGE_PATH . '/documentos/' . $filename;
        $pdf->Output($filepath, 'F');

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }
}
