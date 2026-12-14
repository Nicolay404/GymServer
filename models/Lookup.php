<?php

/**
 * Consultas auxiliares para listas desplegables (SERVIDOR).
 */

require_once __DIR__ . '/BaseModel.php';

class Lookup extends BaseModel
{
    protected string $table = 'members';

    /**
     * @return array<string, string> [id => "Nombre"]
     */
    public function members(bool $activeOnly = false): array
    {
        $sql = 'SELECT id, name FROM members' . ($activeOnly ? " WHERE status = 'active'" : '') . ' ORDER BY name';
        return $this->pairs($sql);
    }

    /**
     * @return array<string, string>
     */
    public function instructors(bool $activeOnly = true): array
    {
        $sql = 'SELECT id, name FROM instructors' . ($activeOnly ? " WHERE status = 'active'" : '') . ' ORDER BY name';
        return $this->pairs($sql);
    }

    /**
     * @return array<string, string>
     */
    private function pairs(string $sql): array
    {
        $out = [];
        foreach ($this->fetchAll($sql) as $r) {
            $out[(string) $r['id']] = (string) $r['name'];
        }
        return $out;
    }
}
