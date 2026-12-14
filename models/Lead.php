<?php

/**
 * Prospectos captados en el sitio comercial (SERVIDOR).
 */

require_once __DIR__ . '/BaseModel.php';

class Lead extends BaseModel
{
    protected string $table = 'leads';
    protected array $fillable = ['name', 'email', 'phone', 'interest', 'status', 'consent', 'consent_date'];

    public function recentFromEmail(string $email): bool
    {
        return (int) $this->fetchValue(
            "SELECT COUNT(*) FROM leads WHERE email = :e AND created_at > CURRENT_TIMESTAMP - INTERVAL '1 day'",
            ['e' => $email]
        ) > 0;
    }
}
