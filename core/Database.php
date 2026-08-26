<?php
/**
 * Clase Database - Singleton para manejo de conexión PDO
 */
class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;

    private function __construct()
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            $this->connection = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);

        } catch (PDOException $e) {
            // DIAGNÓSTICO AGRESIVO: Si falla la conexión, mostramos TODO.
            $msg = "DETALLE DEL ERROR DE CONEXIÓN:\n";
            $msg .= "Mensaje: " . $e->getMessage() . "\n";
            $msg .= "Host: " . DB_HOST . "\n";
            $msg .= "Puerto: " . DB_PORT . "\n";
            $msg .= "Base de datos: " . DB_NAME . "\n";
            $msg .= "Usuario: " . DB_USER . "\n";
            
            throw new Exception($msg);
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception('Error SQL: ' . $e->getMessage());
        }
    }

    public function beginTransaction(): bool { return $this->connection->beginTransaction(); }
    public function commit(): bool { return $this->connection->commit(); }
    public function rollback(): bool { return $this->connection->rollBack(); }
    public function lastInsertId(): string { return $this->connection->lastInsertId(); }

    private function logError(string $message): void {}
    private function __clone() {}
    public function __wakeup() { throw new Exception("Cannot unserialize singleton"); }
}
