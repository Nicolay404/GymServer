<?php

/**
 * Modelo de Pago (SERVIDOR - acceso a datos)
 */

require_once __DIR__ . '/BaseModel.php';

class Payment extends BaseModel
{
    protected string $table = 'payments';
    protected array $fillable = [
        'member_id', 'membership_type_id', 'amount', 'payment_date', 'payment_method', 'notes',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->fetchAll(
            'SELECT p.*, m.name AS member_name, mt.name AS membership_type_name,
                    p.payment_date + mt.duration_days AS valid_until
               FROM payments p
               JOIN members m ON m.id = p.member_id
               JOIN membership_types mt ON mt.id = p.membership_type_id
              ORDER BY p.payment_date DESC, p.id DESC'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getMembershipTypes(): array
    {
        return $this->fetchAll('SELECT * FROM membership_types ORDER BY price ASC');
    }
}
