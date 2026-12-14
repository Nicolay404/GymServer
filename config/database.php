<?php

/**
 * Configuración de Base de Datos
 *
 * Maneja la conexión al SERVIDOR de base de datos PostgreSQL.
 * Las credenciales se leen de variables de entorno (DB_HOST, DB_PORT,
 * DB_NAME, DB_USER, DB_PASS) para no dejarlas escritas en el código.
 * Ver .env.example.
 */

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    /**
     * Constructor privado (Singleton): una sola conexión por petición.
     */
    private function __construct()
    {
        $host = self::env('DB_HOST', 'localhost');
        $port = self::env('DB_PORT', '5432');
        $name = self::env('DB_NAME', 'gimnasio_db');
        $user = self::env('DB_USER', 'postgres');
        $dbSecret = self::env('DB_PASS', '');

        try {
            $dsn = "pgsql:host={$host};port={$port};dbname={$name}";
            $this->connection = new PDO($dsn, $user, $dbSecret, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            // SERVIDOR: el detalle va al log, nunca al CLIENTE
            error_log('DB connection error: ' . $e->getMessage());
            http_response_code(503);
            die('Servicio de base de datos no disponible.');
        }
    }

    /**
     * Lee una variable de entorno con valor por defecto.
     */
    private static function env(string $key, string $default): string
    {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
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

    private function __clone()
    {
    }

    public function __wakeup()
    {
        throw new Exception('Cannot unserialize singleton');
    }
}
