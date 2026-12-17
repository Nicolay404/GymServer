<?php

// Prueba CS-005: ventas simultáneas de la última unidad. Usar SOLO con una base de pruebas.
// Uso: php venta_concurrente.php <id de producto>
if (getenv('DB_NAME') !== 'forja_pruebas') {
    fwrite(STDERR, "Se requiere DB_NAME=forja_pruebas\n");
    exit(2);
}
require '/var/www/html/config/database.php';
require '/var/www/html/models/BaseModel.php';
require '/var/www/html/models/Product.php';
echo (new Product())->sell((int) $argv[1], 1, null) ?? 'VENDIDO', "\n";
