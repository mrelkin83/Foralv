<?php
/**
 * CajaModel - Modelo para el control de caja diario
 */
class CajaModel extends BaseModel
{
    protected static string $table = 'cajas';
    protected static string $primaryKey = 'id';

    /**
     * Obtiene o crea la caja del día actual
     * Si no existe para hoy, la crea automáticamente como 'abierta'
     *
     * @return array
     */
    public static function obtenerOCrearHoy(): array
    {
        self::init();
        $hoy = date('Y-m-d');

        $caja = self::where('fecha = ?', [$hoy]);

        if (empty($caja)) {
            // Obtener el saldo final del día anterior como saldo inicial
            $stmt = self::$db->query(
                "SELECT saldo_final FROM cajas
                 WHERE fecha < ? AND estado = 'cerrada'
                 ORDER BY fecha DESC
                 LIMIT 1",
                [$hoy]
            );

            $saldoAnterior = $stmt->fetch();
            $saldoInicial = $saldoAnterior ? $saldoAnterior['saldo_final'] : 0;

            $id = self::create([
                'fecha' => $hoy,
                'estado' => 'abierta',
                'saldo_inicial' => $saldoInicial,
                'created_by' => Auth::id()
            ]);

            return self::find($id);
        }

        return $caja[0];
    }

    /**
     * Obtiene la caja con sus movimientos
     *
     * @param int $id ID de la caja
     * @return array|null
     */
    public static function findWithMovimientos(int $id): ?array
    {
        self::init();

        $caja = self::find($id);
        if (!$caja) return null;

        // Obtener movimientos
        $stmt = self::$db->query(
            "SELECT cm.*, cl.nombre AS cliente_nombre
             FROM caja_movimientos cm
             LEFT JOIN clientes cl ON cm.cliente_id = cl.id
             WHERE cm.caja_id = ?
             ORDER BY cm.created_at ASC",
            [$id]
        );

        $caja['movimientos'] = $stmt->fetchAll();

        return $caja;
    }

    /**
     * Registra un movimiento y actualiza los totales de la caja
     *
     * @param array $data Datos del movimiento
     * @return int ID del movimiento creado
     * @throws RuntimeException Si la caja está cerrada
     */
    public static function registrarMovimiento(array $data): int
    {
        self::init();

        $caja = self::obtenerOCrearHoy();

        if ($caja['estado'] === 'cerrada') {
            throw new RuntimeException('La caja de hoy ya está cerrada. No se pueden registrar movimientos.');
        }

        // Insertar movimiento
        self::$db->query(
            "INSERT INTO caja_movimientos
             (caja_id, tipo, concepto, cuenta_cobro_id, contrato_id, cliente_id,
              valor, metodo_pago, referencia, notas, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [
                $caja['id'],
                $data['tipo'],
                $data['concepto'],
                $data['cuenta_cobro_id'] ?? null,
                $data['contrato_id']     ?? null,
                $data['cliente_id']      ?? null,
                $data['valor'],
                $data['metodo_pago']     ?? 'efectivo',
                $data['referencia']      ?? null,
                $data['notas']           ?? null,
                Auth::id()
            ]
        );

        $movimientoId = (int) self::$db->lastInsertId();

        // Recalcular totales de la caja
        self::$db->query(
            "UPDATE cajas SET
               total_ingresos = (SELECT COALESCE(SUM(valor),0) FROM caja_movimientos
                                  WHERE caja_id = ? AND tipo = 'ingreso'),
               total_egresos  = (SELECT COALESCE(SUM(valor),0) FROM caja_movimientos
                                  WHERE caja_id = ? AND tipo = 'egreso'),
               saldo_final    = saldo_inicial
                               + (SELECT COALESCE(SUM(valor),0) FROM caja_movimientos
                                   WHERE caja_id = ? AND tipo = 'ingreso')
                               - (SELECT COALESCE(SUM(valor),0) FROM caja_movimientos
                                   WHERE caja_id = ? AND tipo = 'egreso')
             WHERE id = ?",
            [$caja['id'], $caja['id'], $caja['id'], $caja['id'], $caja['id']]
        );

        return $movimientoId;
    }

    /**
     * Cierra la caja del día
     * Una vez cerrada no permite nuevos movimientos
     *
     * @param int $cajaId ID de la caja
     * @param string|null $notas Notas del cierre
     * @return bool
     * @throws RuntimeException Si la caja ya está cerrada
     */
    public static function cerrarCaja(int $cajaId, ?string $notas = null): bool
    {
        self::init();

        $caja = self::find($cajaId);

        if ($caja['estado'] === 'cerrada') {
            throw new RuntimeException('Esta caja ya está cerrada');
        }

        self::$db->query(
            "UPDATE cajas
             SET estado = 'cerrada',
                 notas = ?,
                 cerrada_por = ?,
                 cerrada_at = NOW()
             WHERE id = ? AND estado = 'abierta'",
            [$notas, Auth::id(), $cajaId]
        );

        return true;
    }

    /**
     * Obtiene el historial de cajas cerradas
     *
     * @param int $limit Cantidad de registros
     * @return array
     */
    public static function getHistorial(int $limit = 30): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM v_caja_resumen
             WHERE estado = 'cerrada'
             ORDER BY fecha DESC
             LIMIT ?",
            [$limit]
        );

        return $stmt->fetchAll();
    }

    /**
     * Obtiene resumen de caja por rango de fechas
     *
     * @param string $desde Fecha desde
     * @param string $hasta Fecha hasta
     * @return array
     */
    public static function getResumenPorFecha(string $desde, string $hasta): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM v_caja_resumen
             WHERE fecha BETWEEN ? AND ?
             ORDER BY fecha DESC",
            [$desde, $hasta]
        );

        return $stmt->fetchAll();
    }
}
