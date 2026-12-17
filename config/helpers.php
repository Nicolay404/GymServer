<?php

/**
 * Helpers globales del SERVIDOR (seguridad, formato y navegación).
 * Se cargan una sola vez desde public/index.php.
 */

/**
 * Escapa texto para HTML (anti-XSS). Envoltura de htmlspecialchars.
 *
 * @param mixed $value
 */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Control de acceso por ROL (SERVIDOR).
 *  - público (sin sesión): sitio comercial, login y privacidad
 *  - recepcion: operación diaria; no puede eliminar ni exportar datos
 *  - admin: todo
 */
function public_routes(): array
{
    return ['home' => ['index', 'trial'], 'auth' => ['index', 'login'], 'privacy' => ['index']];
}

function current_role(): string
{
    return (string) ($GLOBALS['estado']['user']['role'] ?? '');
}

function can_access(string $controller, string $action = 'index'): bool
{
    $public = public_routes();
    if (isset($public[$controller]) && in_array($action, $public[$controller], true)) {
        return true;
    }
    $role = current_role();
    if ($role === 'admin') {
        return true;
    }
    if ($role === 'recepcion') {
        $map = [
            'dashboard' => ['index'],
            'access' => ['index', 'create', 'store', 'checkout'],
            'member' => ['index', 'create', 'store', 'edit', 'update', 'show'],
            'payment' => ['index', 'create', 'store'],
            'class' => ['index'],
            'locker' => ['index', 'create', 'store', 'edit', 'update', 'release'],
            'product' => ['index', 'sell'],
            'lead' => ['index', 'create', 'store', 'edit', 'update'],
            'auth' => ['index', 'login', 'logout'],
        ];
        return isset($map[$controller]) && in_array($action, $map[$controller], true);
    }
    return false;
}

/**
 * Devuelve un fragmento HTML fijo (clase, atributo) solo si se cumple la condición.
 * El fragmento lo escribe el desarrollador; cualquier valor dinámico dentro
 * debe venir ya escapado con e().
 */
function when(bool $condition, string $html): string
{
    return $condition ? $html : '';
}

/**
 * Construye una URL interna del router.
 *
 * @param array<string, scalar> $params
 */
function url(string $controller, string $action = 'index', array $params = []): string
{
    $query = array_merge(['controller' => $controller, 'action' => $action], $params);
    return '/index.php?' . http_build_query($query);
}

/**
 * Token CSRF de la sesión (se crea una vez por sesión).
 */
function csrf_token(): string
{
    if (empty($GLOBALS['estado']['csrf'])) {
        $GLOBALS['estado']['csrf'] = bin2hex(random_bytes(32));
    }
    return $GLOBALS['estado']['csrf'];
}

/**
 * Campo oculto con el token CSRF para incluir en cada formulario POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Verifica el token CSRF recibido del CLIENTE.
 */
function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && !empty($GLOBALS['estado']['csrf']) && hash_equals($GLOBALS['estado']['csrf'], $sent);
}

/**
 * Guarda un mensaje flash para la siguiente petición.
 */
function flash(string $type, string $message): void
{
    $GLOBALS['estado']['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Obtiene y elimina el mensaje flash.
 *
 * @return array{type: string, message: string}|null
 */
function consume_flash(): ?array
{
    $flash = $GLOBALS['estado']['flash'] ?? null;
    unset($GLOBALS['estado']['flash']);
    return $flash;
}

function money($value): string
{
    return '$' . number_format((float) $value, 2);
}

function fmt_date($value): string
{
    if (empty($value)) {
        return '—';
    }
    $ts = strtotime((string) $value);
    return $ts ? date('d/m/Y', $ts) : (string) $value;
}

function fmt_datetime($value): string
{
    if (empty($value)) {
        return '—';
    }
    $ts = strtotime((string) $value);
    return $ts ? date('d/m/Y H:i', $ts) : (string) $value;
}

/**
 * Días de la semana (ISO 1 = lunes).
 *
 * @return array<int, string>
 */
function week_days(): array
{
    return [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves',
        5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];
}

/**
 * Etiquetas legibles y tono visual para los estados guardados en BD.
 *
 * @return array{0: string, 1: string} [etiqueta, tono]
 */
function status_meta(string $value): array
{
    $map = [
        'active' => ['Activo', 'ok'],
        'inactive' => ['Inactivo', 'muted'],
        'suspended' => ['Suspendido', 'bad'],
        'available' => ['Libre', 'ok'],
        'occupied' => ['Ocupado', 'info'],
        'maintenance' => ['Mantenimiento', 'warn'],
        'completed' => ['Completada', 'info'],
        'cancelled' => ['Cancelada', 'muted'],
        'granted' => ['Permitido', 'ok'],
        'denied' => ['Denegado', 'bad'],
        'inside' => ['En el gym', 'info'],
    ];
    return $map[$value] ?? [ucfirst($value), 'muted'];
}

/**
 * Registro de auditoría (LOPDP art. 37/47): quién hizo qué y cuándo.
 * Nunca guarda el contenido del dato personal, solo la acción.
 */
function audit(string $action, string $entity, ?int $entityId = null): void
{
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            'INSERT INTO audit_log (action, entity, entity_id, ip) VALUES (:a, :e, :id, :ip)'
        );
        $stmt->execute([
            'a' => $action,
            'e' => $entity,
            'id' => $entityId,
            // Docker oculta la IP de origen: se usa la que informa el nodo CLIENTE si es válida
            'ip' => filter_var($_SERVER['HTTP_X_NODE_IP'] ?? '', FILTER_VALIDATE_IP)
                ?: ($_SERVER['REMOTE_ADDR'] ?? 'cli'),
        ]);
    } catch (Throwable $t) {
        error_log('audit error: ' . $t->getMessage());
    }
}

/**
 * URL de un recurso estático con versión según su fecha de cambio
 * (evita que el CLIENTE use una copia antigua en caché).
 */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/public' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}
