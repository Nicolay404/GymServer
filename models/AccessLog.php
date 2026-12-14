<?php

/**
 * Modelo de Control de accesos (Módulo 5) - SERVIDOR
 */

require_once __DIR__ . '/BaseModel.php';

class AccessLog extends BaseModel
{
    protected string $table = 'access_logs';
    protected array $fillable = ['member_id', 'check_in', 'check_out', 'access_granted', 'denial_reason'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            "SELECT a.*, m.name AS member_name,
                    CASE WHEN NOT a.access_granted THEN 'denied'
                         WHEN a.check_out IS NULL THEN 'inside'
                         ELSE 'granted' END AS state,
                    CASE WHEN a.check_out IS NOT NULL
                         THEN CONCAT(FLOOR(EXTRACT(EPOCH FROM (a.check_out - a.check_in)) / 60)::INT, ' min')
                    END AS duration
               FROM access_logs a JOIN members m ON m.id = a.member_id
              ORDER BY a.check_in DESC
              LIMIT 200"
        );
    }

    /**
     * Regla de negocio: decide si el miembro puede entrar.
     * Devuelve null si se permite, o el motivo de rechazo.
     */
    public function denialReason(int $memberId): ?string
    {
        $m = $this->fetchOne(
            "SELECT m.status,
                    (SELECT MAX(p.payment_date + mt.duration_days)
                       FROM payments p JOIN membership_types mt ON mt.id = p.membership_type_id
                      WHERE p.member_id = m.id) AS valid_until
               FROM members m WHERE m.id = :id",
            ['id' => $memberId]
        );
        if (!$m) {
            return 'Miembro inexistente';
        }
        if ($m['status'] === 'suspended') {
            return 'Miembro suspendido';
        }
        if ($m['status'] !== 'active') {
            return 'Miembro inactivo';
        }
        if (empty($m['valid_until'])) {
            return 'Sin membresía pagada';
        }
        if ($m['valid_until'] < date('Y-m-d')) {
            return 'Membresía vencida';
        }
        return null;
    }

    public function hasOpenEntry(int $memberId): bool
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM access_logs WHERE member_id = :m AND access_granted AND check_out IS NULL',
            ['m' => $memberId]
        ) > 0;
    }

    public function register(int $memberId, ?string $reason): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO access_logs (member_id, access_granted, denial_reason) VALUES (:m, :g, :r) RETURNING id'
        );
        $stmt->execute(['m' => $memberId, 'g' => $reason === null ? 'true' : 'false', 'r' => $reason]);
        return (int) $stmt->fetchColumn();
    }

    public function checkout(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE access_logs SET check_out = CURRENT_TIMESTAMP
              WHERE id = :id AND access_granted AND check_out IS NULL'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
