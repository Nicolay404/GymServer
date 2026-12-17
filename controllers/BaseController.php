<?php

/**
 * Controlador base (SERVIDOR)
 *
 * Utilidades comunes: entregar datos al CLIENTE (JSON),
 * redirigir, leer parámetros de forma segura.
 */

abstract class BaseController
{
    /**
     * SERVIDOR: entrega al nodo CLIENTE (Astro) los datos de la pantalla en JSON.
     * El SERVIDOR no genera HTML; la interfaz la dibuja el CLIENTE.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = []): void
    {
        // Las acciones por fila se calculan aquí, donde están los permisos
        if (isset($data['rowActions'])) {
            $data['actions'] = array_map($data['rowActions'], $data['rows'] ?? []);
            unset($data['rowActions']);
        }
        // Opciones como lista [valor, etiqueta] para conservar el orden en JSON
        foreach ($data['fields'] ?? [] as $i => $field) {
            if (isset($field['options'])) {
                $pairs = [];
                foreach ($field['options'] as $value => $label) {
                    $pairs[] = [(string) $value, $label];
                }
                $data['fields'][$i]['options'] = $pairs;
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        header('X-Forja-View: 1');
        print json_encode(
            ['view' => $view, 'data' => $data, 'ctx' => $this->context($view)],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    /**
     * Contexto común que el CLIENTE necesita para dibujar la pantalla.
     *
     * @return array<string, mixed>
     */
    private function context(string $view): array
    {
        $controller = (string) ($_GET['controller'] ?? 'home');
        $sections = [
            'dashboard', 'access', 'class', 'locker', 'member', 'instructor',
            'lead', 'payment', 'service', 'product', 'routine', 'diet',
        ];
        $usesPanel = $view !== 'site/home' && $view !== 'auth/login';
        $user = $GLOBALS['estado']['user'] ?? null;

        return [
            'csrf' => csrf_token(),
            'flash' => $usesPanel ? consume_flash() : null,
            'user' => $user ? ['username' => $user['username'], 'role' => $user['role']] : null,
            'nav' => array_values(array_filter($sections, fn ($s) => can_access($s))),
            'isAdmin' => current_role() === 'admin',
            'canCreate' => can_access($controller, 'create'),
            'canEdit' => can_access($controller, 'edit'),
            'canDelete' => can_access($controller, 'delete'),
            'canExport' => can_access($controller, 'export'),
            'controller' => $controller,
            'highlight' => (int) ($_GET['hl'] ?? 0),
            // Evidencia de los nodos para el pie del panel
            // NODE_IP / x-node-ip: IP real de cada PC (Docker solo ve sus IPs internas)
            'serverIp' => getenv('NODE_IP') ?: ($_SERVER['SERVER_ADDR'] ?? 'desconocida'),
            'serverHost' => gethostname() ?: '',
            'clientNodeIp' => $_SERVER['HTTP_X_NODE_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'desconocida',
            'browserIp' => $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        ];
    }

    /**
     * SERVIDOR: indica al CLIENTE que haga una nueva petición (patrón PRG).
     *
     * @param array<string, scalar> $params
     */
    protected function redirect(string $controller, string $action = 'index', array $params = []): void
    {
        header('Location: ' . url($controller, $action, $params));
        exit;
    }

    /**
     * Lee un id entero positivo de GET o POST.
     */
    protected function intParam(string $key = 'id'): int
    {
        $raw = $_POST[$key] ?? $_GET[$key] ?? null;
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? 0 : (int) $id;
    }
}
