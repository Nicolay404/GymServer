<?php

/**
 * Genera docs/openapi.json a partir de fields() de cada controlador: el contrato y la
 * validación salen de la misma definición (ADR CS-002 y CS-005).
 * Uso: docker exec -i forja-servidor php < tools/generar_openapi.php > docs/openapi.json
 */

$base = '/var/www/html';
spl_autoload_register(function ($class) use ($base) {
    foreach (['models', 'controllers', 'config'] as $dir) {
        if (file_exists("$base/$dir/$class.php")) {
            require_once "$base/$dir/$class.php";
            return;
        }
    }
});
require_once "$base/config/database.php";
require_once "$base/config/helpers.php";

$ref = fn (string $name) => ['$ref' => "#/components/$name"];
$problem = fn (string $text) => [
    'description' => $text,
    'content' => ['application/problem+json' => ['schema' => $ref('schemas/Problema')]],
];
$schemas = [
    'Problema' => [
        'type' => 'object',
        'required' => ['type', 'title', 'status', 'traceparent'],
        'properties' => [
            'type' => ['type' => 'string'], 'title' => ['type' => 'string'], 'status' => ['type' => 'integer'],
            'detail' => ['type' => 'string'], 'instance' => ['type' => 'string'],
            'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
            'traceparent' => ['type' => 'string'],
        ],
    ],
];
$paths = [];

foreach (Api::RESOURCES as $resource => [$key, $class]) {
    $controller = new $class();
    $properties = [];
    $required = [];
    foreach ($controller->apiFields() as $field) {
        $type = $field['type'] ?? 'text';
        $property = ['type' => 'string', 'title' => $field['label']];
        if ($type === 'checkbox') {
            $property['type'] = 'boolean';
        } elseif (in_array($type, ['number', 'money'], true)) {
            $property['type'] = 'number';
            isset($field['min']) && $property['minimum'] = (float) $field['min'];
            isset($field['max']) && $property['maximum'] = (float) $field['max'];
        } elseif (in_array($type, ['date', 'email'], true)) {
            $property['format'] = $type;
        }
        isset($field['maxlength']) && $property['maxLength'] = (int) $field['maxlength'];
        $type === 'tel' && $property['pattern'] = '^[0-9+\\- ]{7,20}$';
        // Solo listas fijas; las que salen de la base (ids) no forman parte del contrato
        $options = array_keys($field['options'] ?? []);
        if ($options && count(array_filter($options, 'is_int')) === 0) {
            $property['enum'] = $options;
        }
        $properties[$field['name']] = $property;
        if (!empty($field['required'])) {
            $required[] = $field['name'];
        }
    }
    $name = str_replace('Controller', '', $class);
    $schemas[$name] = ['type' => 'object', 'x-forja-modulo' => $key, 'properties' => $properties]
        + ($required ? ['required' => $required] : []);

    // Esquema de respuesta: columnas reales de la tabla
    $model = (new ReflectionMethod($controller, 'model'))->invoke($controller);
    $table = (new ReflectionProperty($model, 'table'))->getValue($model);
    $columns = Database::getInstance()->getConnection()->prepare(
        'SELECT column_name, data_type, is_nullable FROM information_schema.columns
         WHERE table_schema = current_schema() AND table_name = :t ORDER BY ordinal_position'
    );
    $columns->execute(['t' => $table]);
    $record = [];
    foreach ($columns->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $json = ['integer' => 'integer', 'smallint' => 'integer', 'boolean' => 'boolean'][$column['data_type']] ?? 'string';
        $record[$column['column_name']] = ['type' => $column['is_nullable'] === 'YES' ? [$json, 'null'] : $json];
    }
    $schemas[$name . 'Registro'] = ['type' => 'object', 'properties' => $record, 'required' => array_keys($record)];

    $tag = [$resource];
    $body = ['required' => true, 'content' => ['application/json' => ['schema' => $ref("schemas/$name")]]];
    $errors = ['401' => $problem('No autenticado'), '403' => $problem('Sin permisos')];
    $data = fn (array $schema) => ['content' => ['application/json' => ['schema' => [
        'type' => 'object', 'required' => ['data'], 'properties' => ['data' => $schema],
    ]]]];
    $id = [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer', 'minimum' => 1]]];
    $op = fn (string $verb, string $text, array $responses, array $extra = []) => [
        'operationId' => $verb . $name, 'summary' => "$text: $resource", 'description' => "$text: $resource",
        'tags' => $tag, 'responses' => $responses + $errors,
    ] + $extra;

    $paths["/$resource"] = [
        'get' => $op('listar', 'Listar', ['200' => ['description' => 'Lista'] + $data(['type' => 'array', 'items' => $ref("schemas/{$name}Registro")])]),
    ];
    $paths["/$resource/{id}"] = [
        'parameters' => $id,
        'get' => $op('ver', 'Consultar', ['200' => ['description' => 'Registro'] + $data($ref("schemas/{$name}Registro")), '404' => $problem('No encontrado')]),
        'delete' => $op('eliminar', 'Eliminar', ['204' => ['description' => 'Eliminado'], '404' => $problem('No encontrado')]),
    ];
    if ($controller->apiWritable(null)) {
        $paths["/$resource"]['post'] = $op('crear', 'Crear', [
            '201' => ['description' => 'Creado'] + $data(['type' => 'object']),
            '400' => $problem('Cuerpo no válido'), '422' => $problem('Datos no válidos'),
        ], ['requestBody' => $body]);
    }
    if ($controller->apiWritable(1)) {
        $paths["/$resource/{id}"]['put'] = $op('reemplazar', 'Reemplazar', [
            '200' => ['description' => 'Actualizado'] + $data(['type' => 'object']),
            '404' => $problem('No encontrado'), '422' => $problem('Datos no válidos'),
        ], ['requestBody' => $body]);
    }
}
// Representación "vista" que consume la interfaz web (mismos recursos y verbos)
$view = [Api::VISTA => ['schema' => [
    'type' => 'object', 'required' => ['view', 'data', 'ctx'],
    'properties' => ['view' => ['type' => 'string'], 'data' => ['type' => 'object'], 'ctx' => ['type' => 'object']],
]]];
$screen = function (string $path, string $method, string $action) use (&$paths, $view, $problem) {
    $write = $method !== 'get';
    $ok = $write ? '302' : '200';
    if (!isset($paths[$path][$method])) {
        $slug = str_replace(['{id}', '/', '-'], ['uno', '_', '_'], trim($path, '/'));
        $paths[$path][$method] = [
            'operationId' => $method . '_' . $slug, 'summary' => "$action: $path", 'description' => "$action: $path",
            'tags' => ['web'], 'responses' => ['403' => $problem('Sin permisos')],
        ];
        if (str_contains($path, '{id}') && !isset($paths[$path]['parameters'])) {
            $paths[$path]['parameters'] = [['name' => 'id', 'in' => 'path', 'required' => true,
                'schema' => ['type' => 'integer', 'minimum' => 0]]];
        }
    }
    $response = $paths[$path][$method]['responses'][$ok] ?? ['description' => $write ? 'Redirección de la interfaz web' : 'Pantalla'];
    if (!$write) {
        $response['content'] = ($response['content'] ?? []) + $view;
    }
    $paths[$path][$method]['responses'][$ok] = $response;
};
foreach (Api::PAGES as $page => $methods) {
    foreach ($methods as $method => [$key, $action]) {
        $screen("/$page", strtolower($method), $action);
    }
}
foreach (Api::RESOURCES as $resource => [$key, $class]) {
    $screen("/$resource", 'get', 'index');
    if (method_exists($class, 'store')) {
        $screen("/$resource", 'post', 'store');
        $screen("/$resource/nuevo", 'get', 'create');
    }
    foreach (Api::SUBROUTES as $segment => $methods) {
        foreach ($methods as $method => $action) {
            if (method_exists($class, $action)) {
                $screen("/$resource/{id}" . ($segment === '' ? '' : "/$segment"), strtolower($method), $action);
            }
        }
    }
}
$paths['/eventos/casilleros'] = ['get' => [
    'operationId' => 'eventosCasilleros', 'summary' => 'Cambios de casilleros (SSE)',
    'description' => 'Flujo text/event-stream; evento "casilleros" en cada cambio.', 'tags' => ['casilleros'],
    'responses' => ['200' => ['description' => 'Flujo de eventos', 'content' => ['text/event-stream' => ['schema' => ['type' => 'string']]]],
        '401' => $problem('No autenticado')],
]];

echo json_encode([
    'openapi' => '3.1.0',
    'info' => [
        'title' => 'FORJA API', 'version' => '1.0.0', 'description' => 'Contrato del nodo servidor de FORJA.',
        'contact' => ['name' => 'Equipo FORJA', 'url' => 'https://github.com/Nicolay404/GymServer'],
    ],
    'servers' => [['url' => '/index.php/api/v1']],
    'tags' => array_map(fn ($r) => ['name' => $r, 'description' => "Operaciones sobre $r"],
        [...array_keys(Api::RESOURCES), 'web']),
    'security' => [['claveNodo' => [], 'bearer' => []]],
    'components' => [
        'securitySchemes' => [
            'claveNodo' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-Api-Key'],
            'bearer' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT'],
        ],
        'schemas' => $schemas,
    ],
    'paths' => $paths,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
