<?php
/**
 * Clase BaseModel - Modelo base
 *
 * Proporciona métodos CRUD genéricos para interactuar con la base de datos
 */
class BaseModel
{
    /**
     * Instancia de la base de datos
     * @var Database
     */
    protected static Database $db;

    /**
     * Nombre de la tabla (debe ser definido en cada modelo hijo)
     * @var string
     */
    protected static string $table = '';

    /**
     * Clave primaria de la tabla
     * @var string
     */
    protected static string $primaryKey = 'id';

    /**
     * Inicializa la conexión a la base de datos
     *
     * @return void
     */
    protected static function init(): void
    {
        if (!isset(self::$db)) {
            self::$db = Database::getInstance();
        }
    }

    /**
     * Busca un registro por su ID
     *
     * @param int $id ID del registro
     * @return array|null Registro encontrado o null
     */
    public static function find(int $id): ?array
    {
        self::init();

        $table = static::$table;
        $pk = static::$primaryKey;

        $stmt = self::$db->query(
            "SELECT * FROM {$table} WHERE {$pk} = ? LIMIT 1",
            [$id]
        );

        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Obtiene todos los registros
     *
     * @param string $orderBy Campo para ordenar
     * @param string $order Dirección del orden (ASC o DESC)
     * @return array Array de registros
     */
    public static function findAll(string $orderBy = '', string $order = 'ASC'): array
    {
        self::init();

        $table = static::$table;
        $sql = "SELECT * FROM {$table}";

        if ($orderBy !== '') {
            $sql .= " ORDER BY {$orderBy} {$order}";
        }

        $stmt = self::$db->query($sql);

        return $stmt->fetchAll();
    }

    /**
     * Alias de findAll() para compatibilidad
     *
     * @param string $orderBy Campo para ordenar
     * @param string $order Dirección del orden (ASC o DESC)
     * @return array Array de registros
     */
    public static function all(string $orderBy = '', string $order = 'ASC'): array
    {
        return self::findAll($orderBy, $order);
    }

    /**
     * Busca registros con condiciones personalizadas
     *
     * @param string $where Cláusula WHERE
     * @param array $params Parámetros para la consulta
     * @param string $orderBy Campo para ordenar
     * @return array Array de registros
     */
    public static function where(string $where, array $params = [], string $orderBy = ''): array
    {
        self::init();

        $table = static::$table;
        $sql = "SELECT * FROM {$table} WHERE {$where}";

        if ($orderBy !== '') {
            $sql .= " ORDER BY {$orderBy}";
        }

        $stmt = self::$db->query($sql, $params);

        return $stmt->fetchAll();
    }

    /**
     * Inserta un nuevo registro
     *
     * @param array $data Datos a insertar (clave => valor)
     * @return int ID del registro insertado
     */
    public static function create(array $data): int
    {
        self::init();

        $table = static::$table;
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            $table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );

        self::$db->query($sql, array_values($data));

        return (int) self::$db->lastInsertId();
    }

    /**
     * Actualiza un registro existente
     *
     * @param int $id ID del registro a actualizar
     * @param array $data Datos a actualizar (clave => valor)
     * @return bool True si se actualizó correctamente
     */
    public static function update(int $id, array $data): bool
    {
        self::init();

        $table = static::$table;
        $pk = static::$primaryKey;

        $fields = [];
        foreach (array_keys($data) as $field) {
            $fields[] = "{$field} = ?";
        }

        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = ?",
            $table,
            implode(', ', $fields),
            $pk
        );

        $params = array_values($data);
        $params[] = $id;

        self::$db->query($sql, $params);

        return true;
    }

    /**
     * Elimina un registro
     *
     * @param int $id ID del registro a eliminar
     * @return bool True si se eliminó correctamente
     */
    public static function delete(int $id): bool
    {
        self::init();

        $table = static::$table;
        $pk = static::$primaryKey;

        self::$db->query(
            "DELETE FROM {$table} WHERE {$pk} = ?",
            [$id]
        );

        return true;
    }

    /**
     * Cuenta registros con condiciones opcionales
     *
     * @param string $where Cláusula WHERE (opcional)
     * @param array $params Parámetros para la consulta
     * @return int Cantidad de registros
     */
    public static function count(string $where = '', array $params = []): int
    {
        self::init();

        $table = static::$table;
        $sql = "SELECT COUNT(*) as total FROM {$table}";

        if ($where !== '') {
            $sql .= " WHERE {$where}";
        }

        $stmt = self::$db->query($sql, $params);
        $result = $stmt->fetch();

        return (int) $result['total'];
    }

    /**
     * Ejecuta una consulta SQL personalizada
     *
     * @param string $sql Consulta SQL
     * @param array $params Parámetros
     * @return array Resultados
     */
    public static function query(string $sql, array $params = []): array
    {
        self::init();

        $stmt = self::$db->query($sql, $params);

        return $stmt->fetchAll();
    }
}
