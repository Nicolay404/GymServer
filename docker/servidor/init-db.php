<?php

/**
 * Crea las tablas y los datos de ejemplo si la base está vacía (solo con AUTO_MIGRATE=1).
 * Si ya existen tablas no toca nada.
 */

if (getenv('AUTO_MIGRATE') !== '1') {
    exit(0);
}

require '/var/www/html/config/database.php';

$db = Database::getInstance()->getConnection();
$check = $db->prepare("SELECT to_regclass('public.members') IS NOT NULL");
$check->execute();
if ($check->fetchColumn()) {
    $db->exec((string) file_get_contents('/opt/forja/refresh_tokens.sql'));
    echo "Base de datos ya inicializada.\n";
    exit(0);
}

$db->beginTransaction();
$db->exec((string) file_get_contents('/opt/forja/schema.sql'));
$db->commit();
echo "Base de datos inicializada.\n";
