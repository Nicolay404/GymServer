<?php

/**
 * API REST v1 (SERVIDOR) - ADR CS-002 y CS-005.
 * Rutas: /index.php/api/v1/{recurso}[/{id}] y /index.php/api/v1/eventos/casilleros (SSE).
 * Errores en formato Problem Details (RFC 9457).
 */
class Api
{
    /** recurso REST => [clave de permisos, controlador] */
    public const RESOURCES = [
        'miembros' => ['member', 'MemberController'],
        'clases' => ['class', 'ClassController'],
        'pagos' => ['payment', 'PaymentController'],
        'instructores' => ['instructor', 'InstructorController'],
        'prospectos' => ['lead', 'LeadController'],
        'servicios' => ['service', 'ServiceController'],
        'casilleros' => ['locker', 'LockerController'],
        'rutinas' => ['routine', 'RoutineController'],
        'dietas' => ['diet', 'DietController'],
        'accesos' => ['access', 'AccessController'],
        'productos' => ['product', 'ProductController'],
    ];

    public const VISTA = 'application/vnd.forja.vista+json';

    /** Rutas de la interfaz que no son un recurso: ruta => método => [controlador, acción] */
    public const PAGES = [
        'portada' => ['GET' => ['home', 'index']],
        'clases-gratis' => ['POST' => ['home', 'trial']],
        'sesion' => ['GET' => ['auth', 'index'], 'POST' => ['auth', 'login'], 'DELETE' => ['auth', 'logout']],
        'panel' => ['GET' => ['dashboard', 'index']],
        'privacidad' => ['GET' => ['privacy', 'index']],
    ];

    /** Subrutas de un registro: segmento => método => acción */
    public const SUBROUTES = [
        '' => ['GET' => 'show', 'PUT' => 'update', 'DELETE' => 'delete'],
        'edicion' => ['GET' => 'edit'],
        'exportacion' => ['GET' => 'export'],
        'elementos' => ['POST' => 'addItem', 'DELETE' => 'deleteItem'],
        'salida' => ['POST' => 'checkout'],
        'liberacion' => ['POST' => 'release'],
        'venta' => ['POST' => 'sell'],
    ];

    /**
     * Traduce método + ruta REST a [controlador, acción, id].
     *
     * @return array{0: string, 1: string, 2: int|null}|null
     */
    public static function route(string $method, string $path): ?array
    {
        $parts = explode('/', trim(substr($path, strlen('/api/v1')), '/'));
        if (count($parts) === 1 && isset(self::PAGES[$parts[0]][$method])) {
            return [...self::PAGES[$parts[0]][$method], null];
        }
        $resource = self::RESOURCES[$parts[0]] ?? null;
        if ($resource === null || count($parts) > 3) {
            return null;
        }
        $action = null;
        $id = null;
        if (count($parts) === 1) {
            $action = ['GET' => 'index', 'POST' => 'store'][$method] ?? null;
        } elseif (count($parts) === 2 && $parts[1] === 'nuevo') {
            $action = $method === 'GET' ? 'create' : null;
        } elseif (ctype_digit($parts[1])) {
            $id = (int) $parts[1];
            $action = self::SUBROUTES[$parts[2] ?? ''][$method] ?? null;
        }
        return $action === null ? null : [$resource[0], $action, $id];
    }

    public static function handle(string $path): void
    {
        header('X-Trace-Parent: ' . self::traceParent());
        $parts = explode('/', trim(substr($path, strlen('/api/v1')), '/'));
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if ($parts === ['eventos', 'casilleros']) {
            self::allow('locker', 'index');
            self::lockerEvents();
            return;
        }

        $resource = self::RESOURCES[$parts[0]] ?? null;
        $id = isset($parts[1]) ? (int) $parts[1] : null;
        if ($resource === null || count($parts) > 2 || ($id !== null && $id < 1)) {
            self::problem(404, 'Recurso no encontrado');
        }
        [$key, $class] = $resource;

        $actions = ['GET' => 'index', 'POST' => 'store', 'PUT' => 'update', 'DELETE' => 'delete'];
        if (
            !isset($actions[$method])
            || ($method === 'POST' && $id !== null)
            || (in_array($method, ['PUT', 'DELETE'], true) && $id === null)
        ) {
            self::problem(405, 'Método no permitido');
        }

        // Escrituras: solo con token en Authorization, que un sitio ajeno no puede enviar (sin CSRF)
        if ($method !== 'GET' && self::bearer() === '') {
            self::problem(401, 'Se requiere token', 'Envíe Authorization: Bearer <token de acceso>.');
        }
        self::allow($key, $actions[$method]);
        if ($method === 'DELETE' && Auth::revoked()) {
            self::problem(403, 'Sesión revocada');
        }

        $controller = new $class();
        try {
            if ($method === 'GET') {
                $data = $id === null ? $controller->apiList() : $controller->apiGet($id);
                if ($data === false) {
                    self::problem(404, 'Registro no encontrado');
                }
                self::json(200, ['data' => $data]);
            }
            if ($id !== null && !$controller->apiGet($id)) {
                self::problem(404, 'Registro no encontrado');
            }
            if ($method === 'DELETE') {
                $controller->apiDelete($id);
                audit('delete', $key, $id);
                http_response_code(204);
                return;
            }
            if (!$controller->apiWritable($id)) {
                self::problem(405, 'Método no permitido', 'Este recurso se modifica solo desde la aplicación.');
            }
            $body = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($body)) {
                self::problem(400, 'Cuerpo no válido', 'Envíe un objeto JSON.');
            }
            [$saved, $errors] = $controller->apiSave($body, $id);
            if ($errors) {
                self::problem(422, 'Datos no válidos', 'Revise los campos indicados.', $errors);
            }
            audit($id === null ? 'create' : 'update', $key, $saved);
            if ($id === null) {
                header('Location: /index.php/api/v1/' . $parts[0] . '/' . $saved);
            }
            self::json($id === null ? 201 : 200, ['data' => $controller->apiGet($saved)]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            self::problem(409, 'Conflicto con los datos existentes');
        }
    }

    /** SSE: avisa al CLIENTE cuando cambia algún casillero. El navegador se reconecta solo. */
    private static function lockerEvents(): void
    {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-store');
        header('X-Accel-Buffering: no');
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        $db = Database::getInstance()->getConnection();
        $sql = "SELECT md5(COALESCE(string_agg(l::text, ',' ORDER BY l.id), '')) FROM lockers l";
        $last = (string) ($_SERVER['HTTP_LAST_EVENT_ID'] ?? '');
        echo "retry: 1000\n\n";
        flush();
        // Conexión corta (25 s) para no retener procesos de Apache
        for ($i = 0; $i < 50 && !connection_aborted(); $i++) {
            $hash = (string) $db->query($sql)->fetchColumn();
            if ($hash !== $last) {
                $last = $hash;
                echo 'id: ' . $hash . "\nevent: casilleros\ndata: {\"cambio\":true}\n\n";
            } else {
                echo ": vivo\n\n";
            }
            flush();
            usleep(500000);
        }
    }

    private static function allow(string $key, string $action): void
    {
        if (!can_access($key, $action)) {
            if (empty($GLOBALS['estado']['user'])) {
                self::problem(401, 'No autenticado');
            }
            self::problem(403, 'Sin permisos para esta operación');
        }
    }

    public static function bearer(): string
    {
        $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders()) : [];
        $value = (string) ($headers['authorization'] ?? '');
        return stripos($value, 'Bearer ') === 0 ? substr($value, 7) : '';
    }

    /** Propaga el traceparent W3C del CLIENTE o crea uno nuevo. */
    public static function traceParent(): string
    {
        static $trace = null;
        if ($trace === null) {
            $received = (string) ($_SERVER['HTTP_TRACEPARENT'] ?? '');
            $trace = preg_match('/^00-[0-9a-f]{32}-[0-9a-f]{16}-[0-9a-f]{2}$/', $received)
                ? $received
                : '00-' . bin2hex(random_bytes(16)) . '-' . bin2hex(random_bytes(8)) . '-01';
        }
        return $trace;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function json(int $status, array $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        print json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    /**
     * @param array<string, string> $errors
     */
    public static function problem(int $status, string $title, string $detail = '', array $errors = []): void
    {
        http_response_code($status);
        header('Content-Type: application/problem+json; charset=utf-8');
        print json_encode(array_filter([
            'type' => 'about:blank',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => (string) ($_SERVER['PATH_INFO'] ?? ''),
            'errors' => $errors,
            'traceparent' => self::traceParent(),
        ]), JSON_UNESCAPED_UNICODE);
        exit;
    }
}
