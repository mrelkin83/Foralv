<?php
/**
 * ContratoModel - Modelo para contratos de arrendamiento
 */
class ContratoModel extends BaseModel
{
    protected static string $table = 'contratos';
    protected static string $primaryKey = 'id';

    /**
     * Obtiene un contrato con sus items y datos del cliente
     */
    public static function findWithDetails(int $id): ?array
    {
        self::init();
        $contrato = self::find($id);
        if (!$contrato) return null;

        // Cliente
        $stmt = self::$db->query("SELECT * FROM clientes WHERE id = ?", [$contrato['cliente_id']]);
        $contrato['cliente'] = $stmt->fetch();

        // Items
        $stmt = self::$db->query("SELECT * FROM contrato_items WHERE contrato_id = ?", [$id]);
        $contrato['items'] = $stmt->fetchAll();

        return $contrato;
    }

    /**
     * Genera el siguiente número de contrato
     */
    public static function generarNumero(): string
    {
        self::init();
        $year = date('Y');
        $stmt = self::$db->query(
            "SELECT numero FROM contratos WHERE numero LIKE ? ORDER BY id DESC LIMIT 1",
            ["FORALV-{$year}-%"]
        );
        $last = $stmt->fetch();

        if ($last) {
            preg_match('/FORALV-\d{4}-(\d+)/', $last['numero'], $matches);
            $num = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        } else {
            $num = 1;
        }

        return sprintf("FORALV-%s-%03d", $year, $num);
    }

    /**
     * Guarda contrato con sus items (transacción)
     *
     * @param array $contratoData Datos del contrato
     * @param array $items Items del contrato
     * @param bool $esIndefinido Si es contrato indefinido, no requiere fecha_fin
     * @return int ID del contrato creado
     */
    public static function guardarConItems(array $contratoData, array $items, bool $esIndefinido = false): int
    {
        self::init();
        self::$db->beginTransaction();

        try {
            $contratoId = self::create($contratoData);

            foreach ($items as $item) {
                $item['contrato_id'] = $contratoId;

                // Re-validar disponibilidad DENTRO de la transacción, con bloqueo
                // de fila (FOR UPDATE), para evitar que dos contratos concurrentes
                // reserven el mismo equipo por encima del stock disponible
                // (condición de carrera: sin este bloqueo, dos peticiones podían
                // leer el mismo "disponible" antes de que ninguna insertara nada).
                if (!empty($item['equipo_id'])) {
                    $equipo = self::$db->query(
                        "SELECT nombre, stock_total FROM equipos WHERE id = ? FOR UPDATE",
                        [$item['equipo_id']]
                    )->fetch();

                    if ($equipo) {
                        $enUso = self::$db->query(
                            "SELECT COALESCE(SUM(ci.cantidad), 0) as total
                             FROM contrato_items ci
                             JOIN contratos c ON ci.contrato_id = c.id AND c.estado = 'activo'
                             WHERE ci.equipo_id = ?",
                            [$item['equipo_id']]
                        )->fetch()['total'];

                        $disponible = $equipo['stock_total'] - $enUso;

                        if ($item['cantidad'] > $disponible) {
                            throw new Exception(
                                "Stock insuficiente: {$equipo['nombre']}\n" .
                                "Solicitado: {$item['cantidad']} | Disponible: {$disponible} | En uso: {$enUso}"
                            );
                        }
                    }
                }

                self::$db->query(
                    "INSERT INTO contrato_items (contrato_id, equipo_id, descripcion, cantidad, serial_codigo, estado_entrega, valor_unitario, valor_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $item['contrato_id'],
                        $item['equipo_id'] ?? null,
                        $item['descripcion'],
                        $item['cantidad'],
                        $item['serial_codigo'] ?? '',
                        $item['estado_entrega'] ?? 'Bueno',
                        $item['valor_unitario'],
                        $item['valor_total']
                    ]
                );

                // Cambiar estado del equipo si está vinculado
                if (!empty($item['equipo_id'])) {
                    self::$db->query("UPDATE equipos SET estado = 'arrendado' WHERE id = ?", [$item['equipo_id']]);
                }
            }

            self::$db->commit();
            return $contratoId;

        } catch (Exception $e) {
            self::$db->rollback();
            throw $e;
        }
    }

    // ── Estado de pago (fuente de verdad: caja_movimientos del contrato) ──

    /** Modalidades de pago permitidas al crear un contrato */
    public const MODALIDADES = ['completo', 'abono', 'sin_anticipo'];

    /** Métodos de pago válidos (ENUM de caja_movimientos.metodo_pago) */
    public const METODOS_PAGO = ['efectivo', 'transferencia', 'nequi', 'daviplata', 'bre-b', 'cheque', 'otro'];

    /**
     * Total pagado por el cliente: ingresos - egresos (reembolsos) del contrato
     */
    public static function getPagado(int $id): float
    {
        self::init();
        $row = self::$db->query(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN valor ELSE -valor END), 0) AS pagado
             FROM caja_movimientos WHERE contrato_id = ?",
            [$id]
        )->fetch();
        return round((float) ($row['pagado'] ?? 0), 2);
    }

    /**
     * Valor que se debe cobrar: el liquidado si el contrato ya se liquidó,
     * si no el valor_total
     */
    public static function getValorACobrar(array $contrato): float
    {
        if (!empty($contrato['fecha_liquidacion']) && $contrato['valor_liquidado'] !== null) {
            return round((float) $contrato['valor_liquidado'], 2);
        }
        return round((float) $contrato['valor_total'], 2);
    }

    /**
     * Saldo pendiente = max(valor a cobrar - pagado, 0)
     *
     * @param float|null $pagado Si ya se conoce (listados), evita otra consulta
     */
    public static function getSaldo(array $contrato, ?float $pagado = null): float
    {
        $pagado ??= self::getPagado((int) $contrato['id']);
        return max(round(self::getValorACobrar($contrato) - $pagado, 2), 0.0);
    }

    /**
     * Estado de pago derivado: 'pagado' | 'abono' | 'sin_anticipo'
     */
    public static function estadoPago(float $saldo, float $pagado): string
    {
        if (round($saldo, 2) <= 0) return 'pagado';
        return round($pagado, 2) > 0 ? 'abono' : 'sin_anticipo';
    }

    /**
     * Etiqueta y clases Tailwind del badge de estado de pago
     *
     * @return array{0:string,1:string}
     */
    public static function badgePago(string $estadoPago): array
    {
        return match ($estadoPago) {
            'pagado' => ['Pagado', 'bg-green-100 text-green-800'],
            'abono' => ['Abono parcial', 'bg-yellow-100 text-yellow-800'],
            default => ['Sin anticipo', 'bg-red-100 text-red-800'],
        };
    }

    /**
     * Movimientos de caja del contrato (para la lista de pagos)
     */
    public static function getPagos(int $id): array
    {
        self::init();
        return self::$db->query(
            "SELECT cm.id, cm.tipo, cm.concepto, cm.valor, cm.metodo_pago, cm.created_at, u.nombre AS usuario_nombre
             FROM caja_movimientos cm
             LEFT JOIN usuarios u ON u.id = cm.created_by
             WHERE cm.contrato_id = ?
             ORDER BY cm.created_at ASC, cm.id ASC",
            [$id]
        )->fetchAll();
    }

    /**
     * Todos los contratos con cliente, pagado, saldo y estado de pago
     * (un solo query con subconsulta agregada, sin N+1)
     */
    public static function allConPago(): array
    {
        self::init();
        $rows = self::$db->query(
            "SELECT c.*, COALESCE(cl.nombre, 'Sin cliente') AS cliente_nombre,
                    COALESCE(p.pagado, 0) AS pagado
             FROM contratos c
             LEFT JOIN clientes cl ON cl.id = c.cliente_id
             LEFT JOIN (
                 SELECT contrato_id,
                        SUM(CASE WHEN tipo = 'ingreso' THEN valor ELSE -valor END) AS pagado
                 FROM caja_movimientos
                 WHERE contrato_id IS NOT NULL
                 GROUP BY contrato_id
             ) p ON p.contrato_id = c.id
             ORDER BY c.id ASC"
        )->fetchAll();

        foreach ($rows as &$r) {
            $r['pagado'] = round((float) $r['pagado'], 2);
            $r['saldo'] = self::getSaldo($r, $r['pagado']);
            $r['estado_pago'] = self::estadoPago($r['saldo'], $r['pagado']);
        }
        unset($r);
        return $rows;
    }
}
