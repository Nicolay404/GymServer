<?php
/**
 * Inicio de sesión (CLIENTE). El formulario se envía al SERVIDOR por POST con token CSRF.
 */
$loginPhoto = is_file(PUBLIC_PATH . '/assets/img/hero-amber.jpg')
    ? asset('/assets/img/hero-amber.jpg')
    : '';
$vid1 = is_file(PUBLIC_PATH . '/assets/video/forja-hero-1.mp4')
    ? asset('/assets/video/forja-hero-1.mp4')
    : '';
$vid2 = is_file(PUBLIC_PATH . '/assets/video/forja-hero-2.mp4')
    ? asset('/assets/video/forja-hero-2.mp4')
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresar · FORJA</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('/assets/img/isotipo-forja.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/style.css')) ?>">
</head>
<body class="login-stage-body">
<div class="login-backdrop" aria-hidden="true"></div>

<main class="login-shell">
    <div class="login-frame">
        <!-- Panel izquierdo con video 1080p HD de FORJA y corte diagonal -->
        <section class="login-visual" data-login-reel>
            <div class="login-media" aria-hidden="true">
                <?php if ($vid1 !== '') : ?>
                    <video class="login-vid is-active" autoplay muted loop playsinline preload="auto" poster="<?= e($loginPhoto) ?>">
                        <source src="<?= e($vid1) ?>" type="video/mp4">
                    </video>
                <?php endif; ?>
                <?php if ($vid2 !== '') : ?>
                    <video class="login-vid" muted loop playsinline preload="auto" poster="<?= e($loginPhoto) ?>">
                        <source src="<?= e($vid2) ?>" type="video/mp4">
                    </video>
                <?php elseif ($vid1 === '' && $loginPhoto !== '') : ?>
                    <img class="login-vid is-active" src="<?= e($loginPhoto) ?>" alt="">
                <?php endif; ?>
            </div>
            <div class="login-visual-scrim" aria-hidden="true"></div>

            <div class="login-visual-top">
                <span class="lv-tag">Piso FORJA · En vivo</span>
                <div class="lv-links">
                    <a href="<?= e(url('home')) ?>">Sitio</a>
                    <a class="lv-pill" href="<?= e(url('home')) ?>#unete">Clase gratis</a>
                </div>
            </div>

            <div class="login-visual-bottom">
                <div class="lv-author">
                    <span class="lv-avatar"><?php require __DIR__ . '/../partials/logo.php'; ?></span>
                    <div>
                        <strong>FORJA Centro</strong>
                        <small>Fuerza, clases y nutrición</small>
                    </div>
                </div>
                <?php if ($vid1 !== '' && $vid2 !== '') : ?>
                    <div class="lv-arrows">
                        <button type="button" class="lv-circle" data-reel-prev aria-label="Video anterior">←</button>
                        <button type="button" class="lv-circle" data-reel-next aria-label="Siguiente video">→</button>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Panel derecho limpio y minimalista -->
        <section class="login-form-pane">
            <div class="lf-top">
                <a class="lf-brand" href="<?= e(url('home')) ?>">
                    <?php require __DIR__ . '/../partials/logo.php'; ?>
                    <span>FORJA</span>
                </a>
                <a class="lf-back-pill" href="<?= e(url('home')) ?>">← Volver al sitio</a>
            </div>

            <div class="lf-center">
                <header class="lf-head">
                    <h1>Hola, Staff</h1>
                    <p>Bienvenido al panel operativo de FORJA</p>
                </header>

                <form method="POST" action="<?= e(url('auth', 'login')) ?>" class="form lf-form">
                    <?= csrf_field() ?>
                    <?php if (!empty($error)) : ?>
                        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="sr-only" for="username">Usuario</label>
                        <input id="username" name="username" autocomplete="username" required maxlength="50"
                               placeholder="Usuario (admin o recepcion)" value="<?= e($username) ?>">
                    </div>

                    <div class="form-group">
                        <label class="sr-only" for="password">Contraseña</label>
                        <input id="password" name="password" type="password" autocomplete="current-password"
                               required placeholder="Contraseña">
                    </div>

                    <div class="lf-meta-row">
                        <span class="mono">00 / ACCESO AUTORIZADO</span>
                        <a href="<?= e(url('privacy')) ?>">Privacidad LOPDP</a>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block lf-submit">
                        <span>Ingresar al panel</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </button>
                </form>

            </div>
        </section>
    </div>
</main>
<script src="<?= e(asset('/assets/js/main.js')) ?>"></script>
</body>
</html>
