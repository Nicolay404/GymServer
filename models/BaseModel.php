<?php

/**
 * Modelo base (SERVIDOR - capa de datos)
 *
 * Centraliza el acceso a PostgreSQL para todos los módulos y evita
 * duplicar getAll/getById/create/update/delete en cada modelo.
 *
 * Seguridad: los identificadores SQL (tabla, columnas) solo provienen de
 * propiedades definidas en código ($table, $fillable), nunca del usuario.
 * Los valores siempre viajan como parámetros de prepared statements.
 */

require_once __DIR__ . '/../config/database.php';

abstract class BaseModel
{
    protected PDO $db;

    /** Nombre de la tabla (definido por cada modelo hijo). */
    protected string $table = '';

    /** Columnas que se pueden escribir desde formularios. @var string[] */
    protected array $fillable = [];

    /** ORDER BY por defecto del listado. */
    protected string $orderBy = 'id DESC';

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Lista todos los registros (los hijos pueden sobrescribir para hacer JOINs).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll("SELECT * FROM {$this->table} ORDER BY {$this->orderBy}");
    }

    /**
     * @return array<string, mixed>|false
     */
    public function getById(int $id)
    {
        return $this->fetchOne("SELECT * FROM {$this->table} WHERE id = :id", ['id' => $id]);
    }

    /**
     * Inserta solo las columnas permitidas ($fillable).
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $row = $this->onlyFillable($data);
        $cols = array_keys($row);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING id',
            $this->table,
            implode(', ', $cols),
            implode(', ', array_map(fn ($c) => ':' . $c, $cols))
        );
        $stmt = $this->db->prepare($sql);
        $stmt->execute($this->bindable($row));
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $row = $this->onlyFillable($data);
        if (empty($row)) {
            return false;
        }
        $sets = implode(', ', array_map(fn ($c) => "{$c} = :{$c}", array_keys($row)));
        $stmt = $this->db->prepare("UPDATE {$this->table} SET {$sets} WHERE id = :id");
        return $stmt->execute($this->bindable($row) + ['id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Comprueba unicidad de un valor (p.ej. email, sku, código).
     */
    public function existsValue(string $column, $value, ?int $excludeId = null): bool
    {
        if (!in_array($column, $this->fillable, true)) {
            return false;
        }
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE {$column} = :v";
        $params = ['v' => $value];
        if ($excludeId !== null) {
            $sql .= ' AND id <> :x';
            $params['x'] = $excludeId;
        }
        return (int) $this->fetchValue($sql, $params) > 0;
    }

    // ----------------------------------------------------------------
    // Utilidades protegidas para consultas parametrizadas
    // ----------------------------------------------------------------

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|false
     */
    protected function fetchOne(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * @param array<string, mixed> $params
     * @return mixed
     */
    protected function fetchValue(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $params
     */
    protected function run(string $sql, array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function onlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /**
     * PDO pgsql necesita booleanos como texto 'true'/'false'.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function bindable(array $row): array
    {
        foreach ($row as $k => $v) {
            if (is_bool($v)) {
                $row[$k] = $v ? 'true' : 'false';
            }
        }
        return $row;
    }
}
