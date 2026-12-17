<?php

/**
 * Tokens de renovación rotativos (ADR CS-004). En la base solo se guarda su huella SHA-256.
 */

require_once __DIR__ . '/BaseModel.php';

class RefreshToken extends BaseModel
{
    protected string $table = 'refresh_tokens';

    /** Segundos en que se tolera repetir un token (peticiones simultáneas del navegador). */
    private const GRACE = 10;

    public function issue(int $userId, string $family, int $ttl): string
    {
        $token = bin2hex(random_bytes(32));
        $this->run(
            'INSERT INTO refresh_tokens (token_hash, user_id, family, expires_at)
             VALUES (:h, :u, :f, CURRENT_TIMESTAMP + make_interval(secs => :t))',
            ['h' => hash('sha256', $token), 'u' => $userId, 'f' => $family, 't' => $ttl]
        );
        return $token;
    }

    /**
     * Consume el token. Si ya se había usado, se revoca toda su familia.
     *
     * @return array<string, mixed>|null
     */
    public function rotate(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $row = $this->fetchOne(
            'SELECT t.family, t.revoked, u.id, u.username, u.role,
                    t.expires_at > CURRENT_TIMESTAMP AS alive,
                    EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - t.used_at)) AS used_ago
             FROM refresh_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = :h',
            ['h' => $hash]
        );
        if (!$row || $row['revoked'] || !$row['alive']) {
            return null;
        }
        // UPDATE condicional: solo una petición puede consumir el token
        $consume = $this->db->prepare(
            'UPDATE refresh_tokens SET used_at = CURRENT_TIMESTAMP WHERE token_hash = :h AND used_at IS NULL'
        );
        $consume->execute(['h' => $hash]);
        $first = $consume->rowCount() === 1;
        if (!$first && (float) $row['used_ago'] > self::GRACE) {
            $this->revokeFamily((string) $row['family']);
            return null;
        }
        return $row + ['rotated' => $first];
    }

    public function revokeFamily(string $family): void
    {
        $this->run('UPDATE refresh_tokens SET revoked = TRUE WHERE family = :f', ['f' => $family]);
    }

    public function isRevoked(string $family): bool
    {
        return (bool) $this->fetchValue(
            'SELECT bool_or(revoked) FROM refresh_tokens WHERE family = :f',
            ['f' => $family]
        );
    }
}
