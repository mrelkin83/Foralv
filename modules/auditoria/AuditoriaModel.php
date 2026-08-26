<?php
/**
 * AuditoriaModel - Registro de actividad del sistema
 */
class AuditoriaModel extends BaseModel
{
    protected static string $table = 'actividad_log';
    protected static string $primaryKey = 'id';

    /**
     * Registra una acción en el log de auditoría
     */
    public static function log(string $accion, string $modulo, ?int $registroId, string $descripcion, $datos = null): void
    {
        self::init();

        $usuarioId = Auth::id() ?? 0;

        self::$db->query(
            "INSERT INTO actividad_log (usuario_id, accion, modulo, registro_id, descripcion, datos_json, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [
                $usuarioId,
                $accion,
                $modulo,
                $registroId,
                mb_substr($descripcion, 0, 500),
                $datos ? json_encode($datos, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]
        );
    }

    /**
     * Obtiene registros de auditoría con filtros
     */
    public static function filtrar(array $filtros = [], int $pagina = 1, int $porPagina = 50): array
    {
        self::init();

        $sql = "SELECT al.*, u.nombre as usuario_nombre
                FROM actividad_log al
                LEFT JOIN usuarios u ON al.usuario_id = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($filtros['modulo'])) {
            $sql .= " AND al.modulo = ?";
            $params[] = $filtros['modulo'];
        }

        if (!empty($filtros['accion'])) {
            $sql .= " AND al.accion = ?";
            $params[] = $filtros['accion'];
        }

        if (!empty($filtros['usuario_id'])) {
            $sql .= " AND al.usuario_id = ?";
            $params[] = (int) $filtros['usuario_id'];
        }

        if (!empty($filtros['fecha_desde'])) {
            $sql .= " AND DATE(al.created_at) >= ?";
            $params[] = $filtros['fecha_desde'];
        }

        if (!empty($filtros['fecha_hasta'])) {
            $sql .= " AND DATE(al.created_at) <= ?";
            $params[] = $filtros['fecha_hasta'];
        }

        if (!empty($filtros['buscar'])) {
            $sql .= " AND al.descripcion LIKE ?";
            $params[] = '%' . $filtros['buscar'] . '%';
        }

        // Contar total
        $countSql = str_replace("SELECT al.*, u.nombre as usuario_nombre", "SELECT COUNT(*) as total", $sql);
        $totalStmt = self::$db->query($countSql, $params);
        $total = (int) $totalStmt->fetch()['total'];

        // Paginación
        $offset = ($pagina - 1) * $porPagina;
        $sql .= " ORDER BY al.id DESC LIMIT {$porPagina} OFFSET {$offset}";

        $stmt = self::$db->query($sql, $params);
        $registros = $stmt->fetchAll();

        return [
            'registros' => $registros,
            'total' => $total,
            'pagina' => $pagina,
            'por_pagina' => $porPagina,
            'total_paginas' => ceil($total / $porPagina)
        ];
    }

    /**
     * Obtiene usuarios que han generado actividad
     */
    public static function usuariosActivos(): array
    {
        self::init();

        return self::$db->query(
            "SELECT DISTINCT u.id, u.nombre
             FROM actividad_log al
             JOIN usuarios u ON al.usuario_id = u.id
             ORDER BY u.nombre"
        )->fetchAll();
    }
}
