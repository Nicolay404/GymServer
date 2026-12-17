<?php

/**
 * Tokens firmados JWT con HS256 (ADR CS-004). El SERVIDOR los valida sin guardar estado.
 */
class Jwt
{
    private const ISSUER = 'forja-servidor';

    private static function secret(): string
    {
        $secret = (string) getenv('JWT_SECRET');
        if ($secret !== '') {
            return $secret;
        }
        // Sin JWT_SECRET se deriva de un secreto que ya comparten todas las instancias
        $base = (string) (getenv('API_KEY') ?: getenv('DB_PASS'));
        if ($base === '') {
            throw new RuntimeException('Defina JWT_SECRET');
        }
        return hash_hmac('sha256', 'forja-jwt', $base);
    }

    private static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }

    /**
     * @param array<string, mixed> $claims
     */
    public static function sign(array $claims, string $audience, int $ttl): string
    {
        $claims += ['iss' => self::ISSUER, 'aud' => $audience, 'iat' => time(), 'exp' => time() + $ttl];
        $head = self::encode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = self::encode((string) json_encode($claims));
        $mac = self::encode(hash_hmac('sha256', $head . '.' . $body, self::secret(), true));
        return $head . '.' . $body . '.' . $mac;
    }

    /**
     * Devuelve los datos solo si firma, algoritmo, emisor, audiencia y vigencia son correctos.
     *
     * @return array<string, mixed>|null
     */
    public static function verify(string $token, string $audience): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$head, $body, $mac] = $parts;
        $header = json_decode(self::decode($head), true);
        // Algoritmo fijo: se rechaza "none" o cualquier otro
        if (($header['alg'] ?? '') !== 'HS256') {
            return null;
        }
        $expected = self::encode(hash_hmac('sha256', $head . '.' . $body, self::secret(), true));
        if (!hash_equals($expected, $mac)) {
            return null;
        }
        $claims = json_decode(self::decode($body), true);
        if (
            !is_array($claims)
            || ($claims['iss'] ?? '') !== self::ISSUER
            || ($claims['aud'] ?? '') !== $audience
            || (int) ($claims['exp'] ?? 0) <= time()
        ) {
            return null;
        }
        return $claims;
    }
}
