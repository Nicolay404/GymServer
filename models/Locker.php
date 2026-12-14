<?php

/**
 * Modelo de Casillero (Módulo 2) - SERVIDOR
 */

require_once __DIR__ . '/BaseModel.php';

class Locker extends BaseModel
{
    protected string $table = 'lockers';
    protected array $fillable = ['code', 'location', 'status', 'member_id', 'monthly_fee', 'start_date', 'end_date'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            "SELECT l.*, m.name AS member_name,
                    CASE WHEN l.status = 'occupied' AND l.end_date < CURRENT_DATE THEN 'Vencido'
                         WHEN l.status = 'occupied' AND l.end_date <= CURRENT_DATE + 5 THEN 'Por vencer'
                         ELSE NULL END AS rental_alert
               FROM lockers l LEFT JOIN members m ON m.id = l.member_id
              ORDER BY l.code"
        );
    }

    public function memberHasLocker(int $memberId, ?int $excludeId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM lockers WHERE member_id = :m AND id <> :x',
            ['m' => $memberId, 'x' => $excludeId ?? 0]
        ) > 0;
    }

    public function memberIsActive(int $memberId): bool
    {
        return (bool) $this->fetchValue(
            "SELECT COUNT(*) FROM members WHERE id = :id AND status = 'active'",
            ['id' => $memberId]
        );
    }

    public function release(int $id): bool
    {
        return $this->run(
            "UPDATE lockers SET status = 'available', member_id = NULL, start_date = NULL, end_date = NULL
              WHERE id = :id",
            ['id' => $id]
        );
    }
}
