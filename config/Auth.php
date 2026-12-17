<?php

/**
 * Identidad sin estado en el SERVIDOR (ADR CS-004).
 *  - Token de acceso JWT de 10 minutos en cookie HttpOnly.
 *  - Token de renovación de un solo uso, con detección de reutilización (tabla compartida).
 *  - CSRF y avisos viajan en una cookie firmada: cualquier instancia atiende cualquier petición.
 */
class Auth
{
    public const ACCESS_TTL = 600;
    private const REFRESH_TTL = 28800;
    private const STATE_TTL = 28800;

    private static string $loadedState = '';

    /** Reconstruye el estado de la petición a partir de las cookies del CLIENTE. */
    public static function boot(): void
    {
        $claims = Jwt::verify((string) ($_COOKIE['forja_estado'] ?? ''), 'estado');
        $GLOBALS['estado'] = is_array($claims['data'] ?? null) ? $claims['data'] : [];
        self::$loadedState = (string) json_encode($GLOBALS['estado']);

        $access = Jwt::verify(Api::bearer() ?: (string) ($_COOKIE['forja_acceso'] ?? ''), 'acceso');
        if ($access) {
            $GLOBALS['estado']['user'] = [
                'id' => (int) $access['sub'],
                'username' => (string) $access['name'],
                'role' => (string) $access['role'],
                'family' => (string) $access['fam'],
            ];
        } elseif (!empty($_COOKIE['forja_renovacion'])) {
            self::refresh((string) $_COOKIE['forja_renovacion']);
        }
        header_register_callback([self::class, 'persist']);
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        $family = bin2hex(random_bytes(16));
        self::issue($user, $family);
    }

    public static function logout(): void
    {
        $family = (string) ($GLOBALS['estado']['user']['family'] ?? '');
        if ($family !== '') {
            (new RefreshToken())->revokeFamily($family);
        }
        unset($GLOBALS['estado']['user']);
        self::cookie('forja_acceso', '', -3600);
        self::cookie('forja_renovacion', '', -3600);
    }

    /** Operaciones sensibles: se consulta la lista de revocación. */
    public static function revoked(): bool
    {
        $family = (string) ($GLOBALS['estado']['user']['family'] ?? '');
        return $family === '' || (new RefreshToken())->isRevoked($family);
    }

    private static function refresh(string $token): void
    {
        $user = (new RefreshToken())->rotate($token);
        if ($user === null) {
            self::cookie('forja_renovacion', '', -3600);
            return;
        }
        // Peticiones paralelas del mismo navegador: solo la primera recibe el token nuevo
        self::issue($user, (string) $user['family'], (bool) $user['rotated']);
    }

    /**
     * @param array<string, mixed> $user
     */
    private static function issue(array $user, string $family, bool $newRefresh = true): void
    {
        $identity = [
            'id' => (int) $user['id'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'family' => $family,
        ];
        $GLOBALS['estado']['user'] = $identity;
        $access = Jwt::sign(
            ['sub' => $identity['id'], 'name' => $identity['username'], 'role' => $identity['role'], 'fam' => $family],
            'acceso',
            self::ACCESS_TTL
        );
        self::cookie('forja_acceso', $access, self::ACCESS_TTL);
        if ($newRefresh) {
            $refresh = (new RefreshToken())->issue($identity['id'], $family, self::REFRESH_TTL);
            self::cookie('forja_renovacion', $refresh, self::REFRESH_TTL);
        }
    }

    /** Se ejecuta justo antes de enviar las cabeceras. */
    public static function persist(): void
    {
        $data = $GLOBALS['estado'] ?? [];
        unset($data['user']);
        if ((string) json_encode($data) !== self::$loadedState) {
            self::cookie('forja_estado', Jwt::sign(['data' => $data], 'estado', self::STATE_TTL), self::STATE_TTL);
        }
    }

    private static function cookie(string $name, string $value, int $ttl): void
    {
        setcookie($name, $value, [
            'expires' => time() + $ttl,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => (($_SERVER['HTTPS'] ?? '') === 'on')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
        ]);
    }
}
