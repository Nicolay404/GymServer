<?php

/**
 * Modelo de Servicio (Módulo 1) - SERVIDOR
 */

require_once __DIR__ . '/BaseModel.php';

class Service extends BaseModel
{
    protected string $table = 'services';
    protected array $fillable = [
        'name', 'category', 'price', 'duration_minutes', 'instructor_id', 'description', 'status',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            'SELECT s.*, i.name AS instructor_name
               FROM services s LEFT JOIN instructors i ON i.id = s.instructor_id
              ORDER BY s.status, s.name'
        );
    }

    public function instructorIsActive(int $instructorId): bool
    {
        return (bool) $this->fetchValue(
            "SELECT COUNT(*) FROM instructors WHERE id = :id AND status = 'active'",
            ['id' => $instructorId]
        );
    }
}
