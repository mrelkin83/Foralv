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
}
