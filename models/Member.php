<?php

/**
 * Modelo de Miembro (SERVIDOR - acceso a datos)
 */

require_once __DIR__ . '/BaseModel.php';

class Member extends BaseModel
{
    protected string $table = 'members';
    protected array $fillable = [
        'name', 'email', 'phone', 'registration_date', 'status', 'privacy_consent', 'consent_date',
    ];

    /**
     * Lista con vigencia de membresía calculada a partir de los pagos.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            "SELECT m.*, v.valid_until
               FROM members m
               LEFT JOIN (
                    SELECT p.member_id, MAX(p.payment_date + mt.duration_days) AS valid_until
                      FROM payments p JOIN membership_types mt ON mt.id = p.membership_type_id
                     GROUP BY p.member_id
               ) v ON v.member_id = m.id
              ORDER BY m.created_at DESC, m.id DESC"
        );
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        return $this->existsValue('email', $email, $excludeId);
    }

    /**
     * Elimina al miembro liberando antes su casillero (derecho de supresión LOPDP).
     */
    public function delete(int $id): bool
    {
        $this->run(
            "UPDATE lockers SET member_id = NULL, status = 'available', start_date = NULL, end_date = NULL
              WHERE member_id = :id",
            ['id' => $id]
        );
        return parent::delete($id);
    }

    /**
     * Todos los datos personales del miembro (derecho de acceso / portabilidad).
     *
     * @return array<string, mixed>
     */
    public function fullProfile(int $id): array
    {
        return [
            'member' => $this->getById($id),
            'payments' => $this->fetchAll(
                'SELECT p.payment_date, p.amount, p.payment_method, mt.name AS membership
                   FROM payments p JOIN membership_types mt ON mt.id = p.membership_type_id
                  WHERE p.member_id = :id ORDER BY p.payment_date DESC',
                ['id' => $id]
            ),
            'lockers' => $this->fetchAll(
                'SELECT code, start_date, end_date FROM lockers WHERE member_id = :id',
                ['id' => $id]
            ),
            'routines' => $this->fetchAll(
                'SELECT name, goal, level, status, start_date FROM routines WHERE member_id = :id ORDER BY id DESC',
                ['id' => $id]
            ),
            'diets' => $this->fetchAll(
                'SELECT name, goal, daily_calories, week_start, health_consent_date
                   FROM diet_plans WHERE member_id = :id ORDER BY week_start DESC',
                ['id' => $id]
            ),
            'accesses' => $this->fetchAll(
                'SELECT check_in, check_out, access_granted, denial_reason
                   FROM access_logs WHERE member_id = :id ORDER BY check_in DESC LIMIT 50',
                ['id' => $id]
            ),
        ];
    }
}
