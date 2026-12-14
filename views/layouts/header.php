<?php
/**
 * Layout principal (CLIENTE) — Sidebar blanco colapsable con pestaña curva líquida
 * + Dashboard Bento FINNOVA. El SERVIDOR genera el HTML; el CLIENTE lo renderiza.
 */

$currentController = (string) ($_GET['controller'] ?? 'dashboard');
$pageTitle = isset($meta['title']) ? $meta['title'] : ($pageTitle ?? 'Panel');
$pageNumber = isset($meta['number']) ? $meta['number'] : ($pageNumber ?? '01');

$navItems = [
    'dashboard' => ['Dashboard', 'M3 13h8V3H3zm10 8h8V11h-8zM3 21h8v-6H3zm10-18v6h8V3z'],
    'access' => ['Accesos', 'M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3'],
    'class' => ['Clases', 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z'],
    'locker' => ['Casilleros', 'M4 3h16v18H4zM12 3v18M8 9h1M15 9h1'],
    'member' => ['Miembros', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
    'instructor' => ['Instructores', 'M12 15a5 5 0 1 0 0-10 5 5 0 0 0 0 10zM8.2 13.9 7 22l5-3 5 3-1.2-8.1'],
    'lead' => ['Prospectos', 'M4 4h16v16H4zM4 7l8 6 8-6'],
    'payment' => ['Pagos', 'M2 7h20v12H2zM2 11h20M6 15h4'],
    'service' => ['Servicios', 'M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z'],
    'product' => ['Productos', 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'],
    'routine' => ['Rutinas', 'M6 5v14M18 5v14M2 9v6M22 9v6M6 12h12'],
    'diet' => ['Dieta semanal', 'M12 21c-4 0-8-3-8-9 0-4 3-6 5-6 1.5 0 2.3.8 3 .8S13.5 6 15 6c2 0 5 2 5 6 0 6-4 9-8 9z'],
];
$navItems = array_filter($navItems, fn ($k) => can_access($k), ARRAY_FILTER_USE_KEY);
$flashMsg = consume_flash();
$userName = (string) ($_SESSION['user']['username'] ?? 'Staff');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · FORJA</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('/assets/img/isotipo-forja.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/style.css')) ?>">
</head>
<body class="app-body">
<a class="skip-link" href="#main">Saltar al contenido</a>

<!-- CLIENTE: sidebar blanco colapsable con pestaña curva -->
<aside class="c-sidebar" data-sidebar aria-label="Navegación principal">
    <div class="c-brand-row">
        <a class="c-brand" href="<?= e(url(!empty($_SESSION['user']) ? 'dashboard' : 'home')) ?>" title="FORJA">
            <span class="c-brand-ico"><?php require __DIR__ . '/../partials/logo.php'; ?></span>
            <span class="c-brand-name">FORJA</span>
        </a>
        <button type="button" class="c-toggle" data-sidebar-toggle aria-label="Expandir o contraer menú" title="Expandir / contraer">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </button>
    </div>

    <ul class="c-nav">
        <?php foreach ($navItems as $key => $item) : ?>
            <li class="<?= when($currentController === $key, 'is-active') ?>">
                <a href="<?= e(url($key)) ?>" title="<?= e($item[0]) ?>" <?= when($currentController === $key, 'aria-current="page"') ?>>
                    <span class="c-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($item[1]) ?>"/></svg>
                    </span>
                    <span class="c-txt"><?= e($item[0]) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="c-foot">
        <div class="c-user" title="<?= e($userName) ?> (<?= e(current_role()) ?>)">
            <span class="c-user-av"><?= e(mb_strtoupper(mb_substr($userName, 0, 2))) ?></span>
            <span class="c-user-meta">
                <strong><?= e(ucfirst($userName)) ?></strong>
                <small class="mono"><?= e(current_role() ?: 'staff') ?></small>
            </span>
        </div>
        <?php if (!empty($_SESSION['user'])) : ?>
            <form method="POST" action="<?= e(url('auth', 'logout')) ?>" class="c-logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="c-logout" title="Cerrar sesión">
                    <span class="c-ico">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    </span>
                    <span class="c-txt">Salir</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</aside>

<div class="c-shell">
    <header class="c-topbar">
        <div class="c-topbar-left">
            <button type="button" class="util-btn c-mobile-open" data-sidebar-toggle aria-label="Menú">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <p class="c-crumb"><span class="mono"><?= e($pageNumber) ?></span> <i>/</i> <?= e($pageTitle) ?></p>
        </div>
        <div class="app-utils">
            <span class="mono sub-dock-date"><?= e(date('d.m.Y')) ?></span>
            <a class="util-btn" href="<?= e(url('home')) ?>" title="Ver sitio público" aria-label="Ver sitio público">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14L21 3"/></svg>
            </a>
            <a class="util-btn" href="<?= e(url('privacy')) ?>" title="Privacidad LOPDP" aria-label="Política de privacidad">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </a>
        </div>
    </header>

    <main id="main" class="main">
        <?php if ($flashMsg) : ?>
            <div class="alert alert-<?= e($flashMsg['type']) ?>" role="status" data-autohide>
                <span><?= e($flashMsg['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Cerrar" data-dismiss>&times;</button>
            </div>
        <?php endif; ?>
