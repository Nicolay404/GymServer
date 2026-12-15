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
    http_response_code(403);
    die('Acceso solo a través del nodo cliente.');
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

// SERVIDOR: sesión segura (CSRF + mensajes flash)
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => (($_SERVER['HTTPS'] ?? '') === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
]);
session_start();

// SERVIDOR: obtiene parámetros de la petición del CLIENTE
$controllerName = (string) ($_GET['controller'] ?? 'home');
$action = (string) ($_GET['action'] ?? 'index');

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

// SERVIDOR: lista blanca de acciones públicas
$allowedActions = [
    'index', 'create', 'store', 'edit', 'update', 'delete', 'show',
    'addItem', 'deleteItem', 'checkout', 'release', 'sell', 'export',
    'login', 'logout', 'trial',
];

// Acciones que modifican datos: solo por POST
$writeActions = [
    'store', 'update', 'delete', 'addItem', 'deleteItem', 'checkout', 'release', 'sell',
    'login', 'logout', 'trial',
];

if (!isset($controllers[$controllerName]) || !in_array($action, $allowedActions, true)) {
    http_response_code(404);
    die('Recurso no encontrado');
}

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

if (in_array($action, $writeActions, true) && !$isPost) {
    http_response_code(405);
    die('Método no permitido');
}

// SERVIDOR: todo POST debe traer un token CSRF válido
if ($isPost && !csrf_valid()) {
    http_response_code(403);
    die('Token CSRF inválido. Recargue la página e intente de nuevo.');
}

// SERVIDOR: autenticación y autorización por rol
if (!can_access($controllerName, $action)) {
    if (empty($_SESSION['user'])) {
        header('Location: ' . url('auth'));
        exit;
    }
    http_response_code(403);
    die('No tiene permisos para esta acción.');
}

$controllerClass = $controllers[$controllerName];

try {
    $controller = new $controllerClass();
    if (!method_exists($controller, $action)) {
        http_response_code(404);
        die('Acción no encontrada');
    }
    $controller->$action();
} catch (Throwable $e) {
    // SERVIDOR: el detalle técnico queda en el log, no se expone al CLIENTE
    error_log('Unhandled: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    die('Error interno del servidor.');
}
