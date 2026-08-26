<?php
/**
 * ClienteModel - Modelo para la tabla clientes
 */
class ClienteModel extends BaseModel
{
    protected static string $table = 'clientes';
    protected static string $primaryKey = 'id';

    /**
     * Busca clientes por nombre o documento
     *
     * @param string $query Texto a buscar
     * @return array
     */
    public static function search(string $query): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM clientes
             WHERE activo = 1
             AND (nombre LIKE ?
              OR numero_doc LIKE ?
              OR email LIKE ?)
             ORDER BY nombre ASC",
            ["%{$query}%", "%{$query}%", "%{$query}%"]
        );

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un cliente con su historial de contratos
     *
     * @param int $id ID del cliente
     * @return array|null
     */
    public static function findWithContratos(int $id): ?array
    {
        self::init();

        $cliente = self::find($id);

        if (!$cliente) {
            return null;
        }

        // Obtener contratos del cliente
        $stmt = self::$db->query(
            "SELECT * FROM contratos
             WHERE cliente_id = ?
             ORDER BY created_at DESC",
            [$id]
        );

        $cliente['contratos'] = $stmt->fetchAll();

        // Obtener cuentas de cobro del cliente
        $stmt = self::$db->query(
            "SELECT * FROM cuentas_cobro
             WHERE cliente_id = ?
             ORDER BY fecha_emision DESC",
            [$id]
        );

        $cliente['cuentas_cobro'] = $stmt->fetchAll();

        return $cliente;
    }

    /**
     * Verifica si un número de documento ya existe
     *
     * @param string $numeroDoc Número de documento
     * @param int|null $exceptoId ID a excluir de la búsqueda (para edición)
     * @return bool
     */
    public static function existeDocumento(string $numeroDoc, ?int $exceptoId = null): bool
    {
        self::init();

        $sql = "SELECT COUNT(*) as total FROM clientes WHERE numero_doc = ? AND activo = 1";
        $params = [$numeroDoc];

        if ($exceptoId) {
            $sql .= " AND id != ?";
            $params[] = $exceptoId;
        }

        $stmt = self::$db->query($sql, $params);
        $result = $stmt->fetch();

        return $result['total'] > 0;
    }
}
