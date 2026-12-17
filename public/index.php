<?php

/**
 * Punto de Entrada Principal - Router (SERVIDOR)
 *
 * Flujo Cliente-Servidor:
 * 1. CLIENTE (navegador) → envía petición HTTP a este archivo
 * 2. SERVIDOR → aplica controles de seguridad (sesión, CSRF, método HTTP)
 * 3. SERVIDOR → interpreta la URL y delega al controlador (lista blanca)
 * 4. CONTROLADOR → usa el MODELO (PostgreSQL) y genera la VISTA (HTML)
 * 5. SERVIDOR → responde HTML al CLIENTE, que lo renderiza
 */

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

ini_set('display_errors', getenv('APP_DEBUG') === '1' ? '1' : '0');

// Autocarga de clases (models/, controllers/, config/)
spl_autoload_register(function ($class) {
    $paths = [
        BASE_PATH . '/models/' . $class . '.php',
        BASE_PATH . '/controllers/' . $class . '.php',
        BASE_PATH . '/config/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }
});

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/config/helpers.php';

// SERVIDOR: si hay clave configurada (nube), solo atiende al nodo CLIENTE
$apiKey = (string) getenv('API_KEY');
if ($apiKey !== '' && !hash_equals($apiKey, (string) ($_SERVER['HTTP_X_API_KEY'] ?? ''))) {
    Api::problem(403, 'Acceso solo a través del nodo cliente');
}

// SERVIDOR: cabeceras de seguridad enviadas al CLIENTE
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; "
    . "script-src 'self'; frame-ancestors 'none'; form-action 'self'"
);
// Evidencia de la arquitectura distribuida: qué nodo SERVIDOR respondió
header('X-Served-By: ' . (gethostname() ?: 'servidor'));

// SERVIDOR: sin estado; la identidad llega en tokens firmados (ADR CS-004)
Auth::boot();

// SERVIDOR: toda petición entra por la API REST v1 (ADR CS-002)
$path = (string) ($_SERVER['PATH_INFO'] ?? '');
if (!str_starts_with($path, '/api/v1/')) {
    Api::problem(404, 'Recurso no encontrado');
}
// Representación "vista" para la interfaz web; en otro caso, datos
if (!str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), Api::VISTA)) {
    try {
        Api::handle($path);
    } catch (Throwable $e) {
        error_log('Unhandled: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        Api::problem(500, 'Error interno del servidor');
    }
    exit;
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$route = Api::route($method, $path);
if ($route === null) {
    Api::problem(404, 'Recurso no encontrado');
}
[$controllerName, $action, $id] = $route;
$_GET['controller'] = $controllerName;
$_GET['action'] = $action;
if ($id !== null) {
    $_GET['id'] = (string) $id;
    unset($_POST['id']);
}
// PHP solo llena $_POST en POST: PUT y DELETE se leen aquí
if (in_array($method, ['PUT', 'DELETE'], true)) {
    parse_str((string) file_get_contents('php://input'), $_POST);
    unset($_POST['id']);
}

// SERVIDOR: lista blanca de controladores
$controllers = [
    'home' => 'SiteController',
    'auth' => 'AuthController',
    'lead' => 'LeadController',
    'dashboard' => 'DashboardController',
    'member' => 'MemberController',
    'class' => 'ClassController',
    'payment' => 'PaymentController',
    'instructor' => 'InstructorController',
    'service' => 'ServiceController',
    'locker' => 'LockerController',
    'routine' => 'RoutineController',
    'diet' => 'DietController',
    'access' => 'AccessController',
    'product' => 'ProductController',
    'privacy' => 'PrivacyController',
];

// SERVIDOR: todo cambio debe traer un token CSRF válido
if ($method !== 'GET' && !csrf_valid()) {
    Api::problem(403, 'Token CSRF inválido', 'Recargue la página e intente de nuevo.');
}

// SERVIDOR: autenticación y autorización por rol
if (!can_access($controllerName, $action)) {
    if (empty($GLOBALS['estado']['user'])) {
        header('Location: ' . url('auth'));
        exit;
    }
    Api::problem(403, 'No tiene permisos para esta acción');
}

// Operaciones sensibles: además se consulta la lista de revocación
if (in_array($action, ['delete', 'export'], true) && Auth::revoked()) {
    Api::problem(403, 'La sesión fue revocada', 'Vuelva a iniciar sesión.');
}

$controllerClass = $controllers[$controllerName];

try {
    $controller = new $controllerClass();
    if (!method_exists($controller, $action)) {
        Api::problem(404, 'Acción no encontrada');
    }
    $controller->$action();
} catch (Throwable $e) {
    // SERVIDOR: el detalle técnico queda en el log, no se expone al CLIENTE
    error_log('Unhandled: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Api::problem(500, 'Error interno del servidor');
}
