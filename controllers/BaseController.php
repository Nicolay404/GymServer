<?php

/**
 * Controlador base (SERVIDOR)
 *
 * Utilidades comunes: renderizar vistas (respuesta HTML al CLIENTE),
 * redirigir, leer parámetros de forma segura.
 */

abstract class BaseController
{
    /**
     * SERVIDOR: genera la respuesta HTML para el CLIENTE.
     *
     * @param array<string, mixed> $data Variables disponibles en la vista
     */
    protected function render(string $view, array $data = []): void
    {
        if (!preg_match('#^[a-z_]+/[a-z_]+$#', $view)) {
            throw new InvalidArgumentException('Vista inválida');
        }
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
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
