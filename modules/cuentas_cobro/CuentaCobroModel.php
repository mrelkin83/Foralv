<?php
/**
 * CuentaCobroModel - Modelo para cuentas de cobro
 */
class CuentaCobroModel extends BaseModel
{
    protected static string $table = 'cuentas_cobro';
    protected static string $primaryKey = 'id';

    /**
     * Obtiene cuenta de cobro con items y datos relacionados
     */
    public static function findWithItems(int $id): ?array
    {
        self::init();
        $cuenta = self::find($id);
        if (!$cuenta) return null;

        // Cliente
        $stmt = self::$db->query("SELECT * FROM clientes WHERE id = ?", [$cuenta['cliente_id']]);
        $cuenta['cliente'] = $stmt->fetch();

        // Contrato (si existe ID)
        if ($cuenta['contrato_id']) {
            $stmt = self::$db->query("SELECT * FROM contratos WHERE id = ?", [$cuenta['contrato_id']]);
            $cuenta['contrato'] = $stmt->fetch();
        } else {
            $cuenta['contrato'] = null;
        }

        // Items
        $stmt = self::$db->query("SELECT * FROM cuenta_cobro_items WHERE cuenta_cobro_id = ?", [$id]);
        $cuenta['items'] = $stmt->fetchAll();

        return $cuenta;
    }

    /**
     * Genera el siguiente número de cuenta de cobro
     */
    public static function generarNumero(): string
    {
        self::init();
        $year = date('Y');
        $stmt = self::$db->query(
            "SELECT numero FROM cuentas_cobro WHERE numero LIKE ? ORDER BY id DESC LIMIT 1",
            ["CC-{$year}-%"]
        );
        $last = $stmt->fetch();

        if ($last) {
            preg_match('/CC-\d{4}-(\d+)/', $last['numero'], $matches);
            $num = isset($matches[1]) ? intval($matches[1]) + 1 : 1;
        } else {
            $num = 1;
        }

        return sprintf("CC-%s-%03d", $year, $num);
    }

    /**
     * Guarda cuenta de cobro con sus items (transacción)
     */
    public static function guardarConItems(array $cuentaData, array $items): int
    {
        self::init();
        self::$db->beginTransaction();

        try {
            $fields = array_keys($cuentaData);
            $placeholders = array_fill(0, count($fields), '?');

            $sql = sprintf(
                "INSERT INTO %s (%s) VALUES (%s)",
                static::$table,
                implode(', ', $fields),
                implode(', ', $placeholders)
            );

            self::$db->query($sql, array_values($cuentaData));
            $cuentaId = (int) self::$db->lastInsertId();

            foreach ($items as $item) {
                self::$db->query(
                    "INSERT INTO cuenta_cobro_items (cuenta_cobro_id, descripcion, valor_dia, cantidad, fecha_desde, fecha_hasta, total_dias, valor_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $cuentaId,
                        $item['descripcion'],
                        $item['valor_dia'],
                        $item['cantidad'],
                        $item['fecha_desde'] ?: null,
                        $item['fecha_hasta'] ?: null,
                        $item['total_dias'],
                        $item['valor_total']
                    ]
                );
            }

            self::$db->commit();
            return $cuentaId;

        } catch (Exception $e) {
            self::$db->rollback();
            throw $e;
        }
    }
}
