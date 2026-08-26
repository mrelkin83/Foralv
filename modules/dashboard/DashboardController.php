<?php
/**
 * DashboardController - Panel principal del sistema
 *
 * Muestra métricas y estadísticas del negocio
 */
class DashboardController extends BaseController
{
    /**
     * Vista principal del dashboard
     *
     * @return void
     */
    public function index(): void
    {
        $db = Database::getInstance();

        // ── Métricas principales ──────────────────────────────────────

        // Total de contratos activos
        $stmt = $db->query("SELECT COUNT(*) as total FROM contratos WHERE estado = 'activo'");
        $contratosActivos = $stmt->fetch()['total'];

        // Equipos disponibles vs arrendados (basado en contratos activos reales)
        $totalEquipos = $db->query("SELECT COUNT(*) as total FROM equipos WHERE estado != 'dado_baja'")->fetch()['total'];

        $equiposArrendados = $db->query(
            "SELECT COUNT(DISTINCT ci.equipo_id) as total
             FROM contrato_items ci
             JOIN contratos c ON ci.contrato_id = c.id AND c.estado = 'activo'
             WHERE ci.equipo_id IS NOT NULL"
        )->fetch()['total'];

        $equiposDisponibles = $totalEquipos - $equiposArrendados;

        // Cuentas de cobro pendientes de pago
        $stmt = $db->query("SELECT COUNT(*) as total FROM cuentas_cobro WHERE estado = 'emitida'");
        $cuentasPendientes = $stmt->fetch()['total'];

        // Ingresos del mes actual (cuentas pagadas)
        $mesActual = date('Y-m');
        $stmt = $db->query(
            "SELECT COALESCE(SUM(total), 0) as ingresos
             FROM cuentas_cobro
             WHERE estado = 'pagada'
             AND DATE_FORMAT(fecha_emision, '%Y-%m') = ?",
            [$mesActual]
        );
        $ingresosMes = $stmt->fetch()['ingresos'];

        // ── Últimos contratos ─────────────────────────────────────────

        $ultimosContratos = $db->query(
            "SELECT c.*, cl.nombre as cliente_nombre
             FROM contratos c
             INNER JOIN clientes cl ON c.cliente_id = cl.id
             ORDER BY c.created_at DESC
             LIMIT 5"
        );

        // ── Cuentas de cobro recientes ────────────────────────────────

        $cuentasRecientes = $db->query(
            "SELECT cc.*, cl.nombre as cliente_nombre
             FROM cuentas_cobro cc
             INNER JOIN clientes cl ON cc.cliente_id = cl.id
             ORDER BY cc.created_at DESC
             LIMIT 5"
        );

        // ── Contratos vencidos o en mora ──────────────────────────────

        $contratosAlerta = $db->query(
            "SELECT c.*, cl.nombre as cliente_nombre
             FROM contratos c
             INNER JOIN clientes cl ON c.cliente_id = cl.id
             WHERE c.estado = 'mora'
             OR (c.estado = 'activo' AND c.fecha_fin < CURDATE())
             ORDER BY c.fecha_fin ASC
             LIMIT 5"
        );

        // ── Renderizar vista ──────────────────────────────────────────

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'contratosActivos' => $contratosActivos,
            'equiposDisponibles' => $equiposDisponibles,
            'equiposArrendados' => $equiposArrendados,
            'cuentasPendientes' => $cuentasPendientes,
            'ingresosMes' => $ingresosMes,
            'ultimosContratos' => $ultimosContratos,
            'cuentasRecientes' => $cuentasRecientes,
            'contratosAlerta' => $contratosAlerta
        ]);
    }

    /**
     * Sincroniza estado de equipos con contratos activos reales
     */
    public function sync(): void
    {
        if (Auth::role() !== 'admin') {
            $this->setFlash('error', 'Solo administradores.');
            $this->redirect('/dashboard');
        }

        $db = Database::getInstance();

        // No tocar equipos en mantenimiento o dados de baja: solo se recalculan
        // los estados 'disponible'/'arrendado' según los contratos activos reales.
        $db->query("UPDATE equipos SET estado = 'disponible' WHERE estado NOT IN ('mantenimiento', 'dado_baja')");

        $db->query(
            "UPDATE equipos e
             JOIN contrato_items ci ON ci.equipo_id = e.id
             JOIN contratos c ON c.id = ci.contrato_id AND c.estado = 'activo'
             SET e.estado = 'arrendado'"
        );

        // Reparar auto_increment de tablas principales
        $tablas = ['clientes', 'contratos', 'equipos'];
        foreach ($tablas as $tabla) {
            $maxId = $db->query("SELECT COALESCE(MAX(id), 0) as m FROM {$tabla}")->fetch()['m'];
            $db->query("ALTER TABLE {$tabla} AUTO_INCREMENT = " . ($maxId + 1));
        }

        AuditoriaModel::log('editar', 'sistema', null, 'Sincronización de estados de equipos y auto_increment');

        $this->setFlash('success', 'Datos sincronizados correctamente. Estados de equipos actualizados según contratos activos reales.');
        $this->redirect('/dashboard');
    }
}
