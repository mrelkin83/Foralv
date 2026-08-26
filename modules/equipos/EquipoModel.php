<?php
/**
 * EquipoModel - Modelo para la tabla equipos
 * Con control de stock y disponibilidad
 */
class EquipoModel extends BaseModel
{
    protected static string $table = 'equipos';
    protected static string $primaryKey = 'id';

    /**
     * Busca equipos por nombre o descripción
     *
     * @param string $query Texto a buscar
     * @return array
     */
    public static function search(string $query): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM equipos
             WHERE nombre LIKE ? OR descripcion LIKE ?
             ORDER BY nombre ASC",
            ["%{$query}%", "%{$query}%"]
        );

        return $stmt->fetchAll();
    }

    /**
     * Obtiene equipos filtrados por estado
     *
     * @param string $estado Estado del equipo
     * @return array
     */
    public static function getByEstado(string $estado): array
    {
        return self::where('estado = ?', [$estado], 'nombre ASC');
    }

    /**
     * Cambia el estado de un equipo
     *
     * @param int $id ID del equipo
     * @param string $estado Nuevo estado
     * @return bool
     */
    public static function cambiarEstado(int $id, string $estado): bool
    {
        return self::update($id, ['estado' => $estado]);
    }

    /**
     * Obtiene la disponibilidad en tiempo real desde la vista
     *
     * @return array Lista de equipos con disponibilidad
     */
    public static function getDisponibilidad(): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM v_disponibilidad_equipos ORDER BY nombre ASC"
        );

        return $stmt->fetchAll();
    }

    /**
     * Obtiene equipos en alerta (disponibilidad <= 20%)
     *
     * @return array
     */
    public static function getEnAlerta(): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT * FROM v_disponibilidad_equipos
             WHERE porcentaje_disponible <= 20
             ORDER BY porcentaje_disponible ASC"
        );

        return $stmt->fetchAll();
    }

    /**
     * Verifica si hay unidades disponibles antes de crear el contrato.
     *
     * @param int $equipoId ID del equipo
     * @param int $cantidadSolicitada Cantidad que se quiere arrendar
     * @return array [disponible, stock_total, en_uso, disponibles, fecha_retorno]
     */
    public static function verificarDisponibilidad(int $equipoId, int $cantidadSolicitada): array
    {
        self::init();

        // Obtener datos del equipo
        $equipo = self::find($equipoId);

        if (!$equipo) {
            return [
                'disponible'          => false,
                'stock_total'         => 0,
                'en_uso'              => 0,
                'disponibles'         => 0,
                'cantidad_solicitada' => $cantidadSolicitada,
                'fecha_retorno'       => null,
                'error'               => 'Equipo no encontrado'
            ];
        }

        // Unidades actualmente en contratos activos
        $stmt = self::$db->query(
            "SELECT COALESCE(SUM(ci.cantidad), 0) AS en_uso
             FROM contrato_items ci
             INNER JOIN contratos c ON c.id = ci.contrato_id
             WHERE ci.equipo_id = ? AND c.estado = 'activo'",
            [$equipoId]
        );

        $enUso = (int) $stmt->fetch()['en_uso'];
        $stockTotal  = (int) $equipo['stock_total'];
        $disponibles = $stockTotal - $enUso;

        // Fecha estimada de retorno más próxima
        $stmt = self::$db->query(
            "SELECT MIN(c.fecha_fin) AS fecha_retorno
             FROM contratos c
             INNER JOIN contrato_items ci ON ci.contrato_id = c.id
             WHERE ci.equipo_id = ?
             AND c.estado = 'activo'
             AND c.fecha_fin IS NOT NULL",
            [$equipoId]
        );

        $fechaRetorno = $stmt->fetch()['fecha_retorno'];

        return [
            'disponible'          => $disponibles >= $cantidadSolicitada,
            'stock_total'         => $stockTotal,
            'en_uso'              => $enUso,
            'disponibles'         => $disponibles,
            'cantidad_solicitada' => $cantidadSolicitada,
            'fecha_retorno'       => $fechaRetorno,
            'porcentaje'          => $stockTotal > 0 ? round(($disponibles / $stockTotal) * 100, 2) : 0
        ];
    }

    /**
     * Obtiene el historial de uso de un equipo
     *
     * @param int $equipoId ID del equipo
     * @return array
     */
    public static function getHistorialUso(int $equipoId): array
    {
        self::init();

        $stmt = self::$db->query(
            "SELECT c.numero, c.fecha_inicio, c.fecha_fin, c.estado,
                    ci.cantidad, cl.nombre AS cliente_nombre
             FROM contrato_items ci
             INNER JOIN contratos c ON c.id = ci.contrato_id
             INNER JOIN clientes cl ON c.cliente_id = cl.id
             WHERE ci.equipo_id = ?
             ORDER BY c.created_at DESC
             LIMIT 20",
            [$equipoId]
        );

        return $stmt->fetchAll();
    }
}
