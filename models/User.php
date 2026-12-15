<?php

/**
 * Usuarios del panel administrativo (SERVIDOR).
 * Las contraseñas se guardan con password_hash (bcrypt), nunca en texto plano.
 * Roles: admin (todo) y recepcion (operación diaria, sin eliminar ni exportar).
 */

require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel
{
    protected string $table = 'users';
    protected array $fillable = ['username', 'password_hash', 'role'];

    /**
     * @return array<string, mixed>|null
     */
    public function verify(string $username, string $plain): ?array
    {
        $this->bootstrap();
        $user = $this->fetchOne('SELECT * FROM users WHERE username = :u', ['u' => $username]);
        // Siempre se verifica un hash (aunque el usuario no exista) para no revelar cuentas
        $hash = $user ? (string) $user['password_hash'] : password_hash('cuenta-inexistente', PASSWORD_DEFAULT);
        if (!password_verify($plain, $hash) || !$user) {
            return null;
        }
        $this->run('UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id', ['id' => $user['id']]);
        return $user;
    }

    /**
     * Asegura que existan las cuentas configuradas en variables de entorno
     * (ADMIN_USER/ADMIN_PASS y, opcional, RECEP_USER/RECEP_PASS).
     */
    private function bootstrap(): void
    {
        $accounts = [
            'admin' => [getenv('ADMIN_USER') ?: '', getenv('ADMIN_PASS') ?: ''],
            'recepcion' => [getenv('RECEP_USER') ?: '', getenv('RECEP_PASS') ?: ''],
        ];
        foreach ($accounts as $role => [$user, $secret]) {
            if ($user === '' || strlen($secret) < 8) {
                continue;
            }
            $exists = $this->fetchValue('SELECT 1 FROM users WHERE username = :u', ['u' => $user]);
            if (!$exists) {
                $this->run(
                    'INSERT INTO users (username, password_hash, role) VALUES (:u, :h, :r) '
                    . 'ON CONFLICT (username) DO NOTHING',
                    ['u' => $user, 'h' => password_hash($secret, PASSWORD_DEFAULT), 'r' => $role]
                );
            }
        }
    }
}
