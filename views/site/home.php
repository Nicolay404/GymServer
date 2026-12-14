<?php
/**
 * Sitio comercial público (CLIENTE). Experiencia dark-luxury cinematográfica FORJA.
 * Los datos (aforo, servicios, clases, planes, tienda, equipo) provienen del SERVIDOR (PostgreSQL).
 */

$dayKeys = ['lun' => 'Lunes', 'mar' => 'Martes', 'mie' => 'Miércoles', 'jue' => 'Jueves', 'vie' => 'Viernes', 'sab' => 'Sábado'];
$dayShort = ['lun' => 'Lu', 'mar' => 'Ma', 'mie' => 'Mi', 'jue' => 'Ju', 'vie' => 'Vi', 'sab' => 'Sá'];
$order = array_keys($dayKeys);
$norm = fn (string $s) => strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
$daysOf = function (string $text) use ($norm, $order): array {
    $txt = $norm($text);
    $days = [];
    if (preg_match('/(lun|mar|mie|jue|vie|sab)\w*\s+a\s+(lun|mar|mie|jue|vie|sab)/', $txt, $m)) {
        $from = (int) array_search($m[1], $order, true);
        $to = (int) array_search($m[2], $order, true);
        $days = array_slice($order, $from, $to - $from + 1);
    }
    foreach ($order as $k) {
        if (strpos($txt, $k) !== false) {
            $days[] = $k;
        }
    }
    return array_unique($days);
};
$prodLabels = [
    'supplement' => 'Suplemento',
    'beverage' => 'Bebida',
    'accessory' => 'Accesorio',
    'apparel' => 'Ropa',
];
$svcLabels = [
    'training' => 'Entrenamiento',
    'nutrition' => 'Nutrición',
    'wellness' => 'Bienestar',
    'recovery' => 'Recuperación',
    'assessment' => 'Evaluación',
    'other' => 'Otro',
];
$todayIso = (int) date('N');
$isoToDay = [1 => 'lun', 2 => 'mar', 3 => 'mie', 4 => 'jue', 5 => 'vie', 6 => 'sab'];
$todayKey = $isoToDay[$todayIso] ?? '';
$maxHour = max($hourly ?: [0]) ?: 1;
$peak = (int) max($hourly ?: [0]);
$peakKeys = array_keys($hourly, $peak, true);
$peakHours = implode(' y ', array_map(fn ($h) => sprintf('%02d:00', (int) $h), $peakKeys));
$manyPeaks = count($peakKeys) > 1;
$nowHour = (int) date('G');

$photo = function (string ...$names): string {
    foreach ($names as $name) {
        if (preg_match('/^[a-z0-9-]+$/i', $name) && is_file(PUBLIC_PATH . '/assets/img/' . $name . '.jpg')) {
            return asset('/assets/img/' . $name . '.jpg');
        }
    }
    return '';
};

$heroSrc = $photo('hero-amber', 'hero-athlete');
$heroVid1 = is_file(PUBLIC_PATH . '/assets/video/forja-hero-1.mp4') ? asset('/assets/video/forja-hero-1.mp4') : '';
$heroVid2 = is_file(PUBLIC_PATH . '/assets/video/forja-hero-2.mp4') ? asset('/assets/video/forja-hero-2.mp4') : '';
$gymAudio = is_file(PUBLIC_PATH . '/assets/audio/forja-gym.mp3') ? asset('/assets/audio/forja-gym.mp3') : '';
$studioSrc = $photo('studio-forge');
$processSrc = $photo('process-ring');
$programs = [
    [
        'cat' => 'rendimiento',
        'badge' => 'FUERZA',
        'title' => 'Fuerza & Potencia',
        'copy' => 'Progresión en barra con series, reps, kilos y pausas registradas por día.',
        'img' => $photo('prog-strength'),
    ],
    [
        'cat' => 'rendimiento',
        'badge' => 'HIIT & METCON',
        'title' => 'Acondicionamiento',
        'copy' => 'Bloques de alta intensidad con trineo, remo y cupos cerrados en sala.',
        'img' => $photo('prog-hiit'),
    ],
    [
        'cat' => 'recuperacion',
        'badge' => 'MOVILIDAD',
        'title' => 'Movilidad & Core',
        'copy' => 'Control articular, estabilidad lumbar y recuperación activa guiada.',
        'img' => $photo('prog-mobility'),
    ],
    [
        'cat' => 'nutricion',
        'badge' => 'NUTRICIÓN',
        'title' => 'Dieta Semanal ±10%',
        'copy' => 'Pauta día × comida con control calórico exacto y proteína por objetivo.',
        'img' => $photo('prog-nutrition'),
    ],
];
$manifestoWords = [
    'Construimos', 'fuerza', 'que', 'se', 'nota', 'y', 'se', 'mide.',
    'Cada', 'serie', 'en', 'barra,', 'cada', 'gramo', 'de', 'proteína',
    'y', 'cada', 'sesión', 'en', 'sala', 'trabajan', 'juntos', 'en', 'un', 'solo', 'sistema.'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FORJA · Centro de Entrenamiento</title>
    <meta name="description" content="FORJA, centro de entrenamiento de alto rendimiento. Fuerza medida en kilos, clases con cupo cerrado y nutrición real. Tu primera clase es gratis.">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('/assets/img/isotipo-forja.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('/assets/css/site-fx.css')) ?>">
</head>
<body class="site">
<div class="grain-layer" aria-hidden="true"></div>
<a class="skip" href="#contenido">Saltar al contenido</a>

<!-- AUDIO REAL DE GIMNASIO (local 'self', 100% compatible con CSP) -->
<?php if ($gymAudio !== '') : ?>
<audio id="forja-audio" loop preload="none" src="<?= e($gymAudio) ?>"></audio>
<?php endif; ?>

<!-- BOTÓN FLOTANTE DE AUDIO GYM -->
<button type="button" class="audio-fab" data-audio-toggle aria-pressed="false" aria-label="Activar música FORJA">
    <span class="eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
    <span class="audio-label mono" data-audio-label>MÚSICA · OFF</span>
</button>

<!-- BARRA SUPERIOR FLOTANTE FIJA -->
<header class="nav in-down" data-nav>
    <div class="nav-bar">
        <a class="brand" href="<?= e(url('home')) ?>">
            <?php require __DIR__ . '/../partials/logo.php'; ?>
            <span class="brand-name">FORJA</span>
        </a>

        <nav class="nav-pill" aria-label="Secciones" data-nav-pill>
            <span class="nav-slider" aria-hidden="true" data-nav-slider></span>
            <a href="#programas" class="is-active">Programas</a>
            <a href="#filosofia">Estudio</a>
            <a href="#servicios">Servicios</a>
            <a href="#horario">Horario</a>
            <a href="#planes">Planes</a>
            <a href="#tienda">Tienda</a>
        </nav>

        <div class="nav-end">
            <a class="nav-login" href="<?= e(url('auth')) ?>">Ingresar</a>
            <span class="magnet" data-padding="46" data-strength="4">
                <a class="pill-btn pill-fire" href="#unete">
                    <span>Clase gratis</span>
                    <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                </a>
            </span>
        </div>
    </div>
</header>

<main id="contenido">

    <!-- 01 · INSET CINEMATIC AMBER HERO STAGE (inspirado en Bili.) -->
    <div class="hero-wrap">
        <section class="hero-stage" data-px-scene>
            <div class="hero-bg in-zoom" aria-hidden="true" data-px="10" data-hero-reel>
                <?php if ($heroVid1 !== '') : ?>
                    <video class="hero-vid is-active" autoplay muted loop playsinline preload="auto" poster="<?= e($heroSrc) ?>">
                        <source src="<?= e($heroVid1) ?>" type="video/mp4">
                    </video>
                <?php endif; ?>
                <?php if ($heroVid2 !== '') : ?>
                    <video class="hero-vid" muted loop playsinline preload="none" poster="<?= e($heroSrc) ?>">
                        <source src="<?= e($heroVid2) ?>" type="video/mp4">
                    </video>
                <?php elseif ($heroVid1 === '' && $heroSrc !== '') : ?>
                    <img class="reel-slide is-active" src="<?= e($heroSrc) ?>" alt="" fetchpriority="high">
                <?php endif; ?>
            </div>
            <div class="hero-flare" aria-hidden="true"></div>
            <canvas class="hero-embers" data-embers aria-hidden="true"></canvas>
            <div class="hero-scrim" aria-hidden="true"></div>

            <!-- Cuerpo principal del Hero -->
            <div class="hero-body">
                <div class="hero-left">
                    <p class="hero-chip appear appear--pop" style="--d:.16s">
                        <i class="pulse-dot" aria-hidden="true"></i>
                        <span class="mono">CENTRO DE ENTRENAMIENTO · <?= e($stats['inside_now'] ?? 0) ?> EN SALA AHORA</span>
                    </p>

                    <h1>
                        <span class="h-mask"><span class="appear appear--mask" style="--d:.24s">FORJAMOS</span></span>
                        <span class="h-mask"><span class="appear appear--mask" style="--d:.36s">FUERZA</span></span>
                        <span class="h-mask"><span class="appear appear--mask" style="--d:.48s">MEDIBLE.</span></span>
                    </h1>

                    <p class="hero-lead appear appear--soft" style="--d:.62s">
                        Entrenamiento de fuerza, clases con cupo cerrado, casilleros y nutrición semanal — todo medido en tiempo real.
                    </p>
                </div>

                <!-- Tarjeta derecha de cristal ámbar estilo Bili. -->
                <aside class="hero-glass-card appear appear--side" style="--d:.56s" data-px="18">
                    <p class="gc-status"><i class="pulse-dot" aria-hidden="true"></i> Cupos abiertos hoy</p>
                    <div class="gc-thumb">
                        <?php if ($studioSrc !== '') : ?>
                            <img src="<?= e($studioSrc) ?>" alt="Estudio FORJA">
                        <?php endif; ?>
                    </div>
                    <div class="gc-info">
                        <strong>Primera sesión sin costo</strong>
                        <small class="mono"><?= e($peak > 0 ? 'Pico hoy: ' . $peakHours . ' (' . $peak . ' pers.)' : 'Sala despejada ahora') ?></small>
                    </div>
                    <a class="pill-btn pill-fire pill-full" href="#unete">
                        <span>Agendar prueba</span>
                        <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                    </a>
                </aside>
            </div>

            <!-- Franja inferior del Hero: 2 stat cards (blanca + vidrio) + CTAs + indicador en vivo -->
            <div class="hero-bottom appear appear--stat" style="--d:.76s">
                <div class="hero-stat-cards">
                    <div class="stat-tile is-white">
                        <strong class="mono" data-count="<?= e($stats['members'] ?? 0) ?>" data-suffix="+"><?= e($stats['members'] ?? 0) ?>+</strong>
                        <span>Miembros activos entrenando</span>
                    </div>
                    <div class="stat-tile is-glass">
                        <strong class="mono" data-count="<?= e($stats['today'] ?? 0) ?>"><?= e($stats['today'] ?? 0) ?></strong>
                        <span>Ingresos registrados hoy</span>
                    </div>
                </div>

                <div class="hero-cta-row">
                    <span class="magnet" data-padding="58" data-strength="3.5">
                        <a class="pill-btn pill-white pill-lg" href="#unete">
                            <span>Quiero mi clase gratis</span>
                            <span class="btn-arrow-chip chip-fire" aria-hidden="true">↗</span>
                        </a>
                    </span>
                    <a class="pill-btn pill-glass pill-lg" href="#programas">
                        <span>Explorar programas</span>
                        <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
        </section>
    </div>

    <!-- CINTA CINÉTICA INFINITA -->
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <span>FUERZA MEDIDA EN KILOS</span><i class="m-dot">✦</i>
            <span>CUPOS CERRADOS POR CLASE</span><i class="m-dot">✦</i>
            <span>RUTINAS DE 7 DÍAS</span><i class="m-dot">✦</i>
            <span>DIETA SEMANAL ±10% KCAL</span><i class="m-dot">✦</i>
            <span>CONTROL DE ACCESO EN VIVO</span><i class="m-dot">✦</i>
            <span>FUERZA MEDIDA EN KILOS</span><i class="m-dot">✦</i>
            <span>CUPOS CERRADOS POR CLASE</span><i class="m-dot">✦</i>
            <span>RUTINAS DE 7 DÍAS</span><i class="m-dot">✦</i>
            <span>DIETA SEMANAL ±10% KCAL</span><i class="m-dot">✦</i>
            <span>CONTROL DE ACCESO EN VIVO</span><i class="m-dot">✦</i>
        </div>
    </div>

    <!-- 02 · PROGRAMAS FOTOGRÁFICOS CON FILTRO INTERACTIVO (inspirado en pliability + FITONE) -->
    <section id="programas" class="section programs-sec">
        <div class="container">
            <div class="center-head" data-reveal>
                <p class="kicker">DISCIPLINAS EN PISO</p>
                <h2>Para quienes entrenan con <span class="txt-fire">propósito cada día.</span></h2>
                <p class="center-lead">Combina fuerza progresiva, acondicionamiento metabólico, movilidad y nutrición controlada por tu coach.</p>

                <div class="filter-tabs" role="tablist" aria-label="Filtrar programas" data-filter-tabs>
                    <button type="button" class="ftab is-active" data-filter-cat="all" role="tab" aria-selected="true">TODOS</button>
                    <button type="button" class="ftab" data-filter-cat="rendimiento" role="tab" aria-selected="false">RENDIMIENTO</button>
                    <button type="button" class="ftab" data-filter-cat="recuperacion" role="tab" aria-selected="false">RECUPERACIÓN</button>
                    <button type="button" class="ftab" data-filter-cat="nutricion" role="tab" aria-selected="false">NUTRICIÓN</button>
                </div>
            </div>

            <div class="prog-grid" data-prog-grid>
                <?php foreach ($programs as $i => $pr) : ?>
                    <article class="prog-card" data-cat="<?= e($pr['cat']) ?>" data-reveal data-delay="<?= e($i * 90) ?>">
                        <?php if ($pr['img'] !== '') : ?>
                            <img src="<?= e($pr['img']) ?>" alt="<?= e($pr['title']) ?>" loading="lazy">
                        <?php endif; ?>
                        <div class="prog-overlay"></div>
                        <div class="prog-top">
                            <span class="prog-badge mono"><?= e($pr['badge']) ?></span>
                            <a class="prog-plus" href="#unete" aria-label="Más sobre <?= e($pr['title']) ?>">+</a>
                        </div>
                        <div class="prog-bottom">
                            <h3><?= e($pr['title']) ?></h3>
                            <p><?= e($pr['copy']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 03 · MANIFIESTO + BENTO EDITORIAL BILI-STYLE (scroll word-fill + white/amber/photo cards) -->
    <section id="filosofia" class="section about-sec">
        <div class="container">
            <div class="statement-wrap" data-statement>
                <p class="kicker">SOBRE FORJA</p>
                <p class="statement">
                    <?php foreach ($manifestoWords as $w) : ?>
                        <span class="st-word"><?= e($w) ?></span>
                    <?php endforeach; ?>
                </p>
            </div>

            <div class="bento-about" data-reveal>
                <figure class="bento-photo">
                    <?php if ($studioSrc !== '') : ?>
                        <img src="<?= e($studioSrc) ?>" alt="Interior arquitectónico FORJA" loading="lazy">
                    <?php endif; ?>
                    <figcaption class="bento-pill mono"><i class="pulse-dot" aria-hidden="true"></i> Piso FORJA · Quito</figcaption>
                </figure>

                <div class="bento-right">
                    <div class="bento-copy">
                        <h3>Sudar sin registro es solo <span class="txt-fire">cansarse.</span></h3>
                        <p>Entrenas en bloques claros donde cada serie, tu casillero asignado, tu acceso diario y tu dieta semanal viven sincronizados con tu coach.</p>
                        <a class="pill-btn pill-glass" href="#horario">
                            <span>Ver horario semanal</span>
                            <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                        </a>
                    </div>

                    <div class="bento-cards">
                        <div class="bcard bcard-white">
                            <strong class="mono" data-count="100" data-suffix="%">100%</strong>
                            <p>Progreso documentado en rutinas de 7 días y control nutricional.</p>
                            <a class="pill-btn pill-fire" href="#unete">
                                <span>Empezar hoy</span>
                                <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                            </a>
                        </div>
                        <div class="bcard bcard-amber">
                            <strong class="mono" data-count="<?= e($stats['coaches'] ?? 0) ?>" data-suffix=" coaches"><?= e($stats['coaches'] ?? 0) ?> coaches</strong>
                            <p>Entrenadores de planta corrigiendo técnica en cada sesión.</p>
                            <span class="mono bcard-meta"><?= e($stats['classes'] ?? 0) ?> clases activas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 04 · SERVICIOS (3 tarjetas alto contraste estilo Bili.: blanca / naranja fuego / blanca) -->
    <section id="servicios" class="section services-sec">
        <div class="container">
            <header class="sec-head" data-reveal>
                <div>
                    <p class="kicker">NUESTROS SERVICIOS</p>
                    <h2>Cómo construimos <span class="txt-fire">resultados reales.</span></h2>
                </div>
                <p class="sec-desc">No necesitas todo — solo lo que funciona, medido semana a semana.</p>
            </header>

            <div class="bili-deck">
                <article class="bili-card is-light" data-reveal data-delay="0">
                    <div class="bili-media">
                        <img src="<?= e($photo('prog-strength', 'plan-1')) ?>" alt="Fuerza y Rendimiento" loading="lazy">
                        <span class="mono bili-media-tag">01 / SALA DE HIERRO</span>
                        <a class="circle-arrow" href="#unete" aria-label="Fuerza">↗</a>
                    </div>
                    <div class="bili-body">
                        <h3>Fuerza &amp; Rendimiento</h3>
                        <p>Programación progresiva por día con cargas reales y seguimiento técnico en piso.</p>
                        <ul class="bili-list">
                            <li>Rutinas semanales día por día (1–7)</li>
                            <li>Registro exacto de series, reps y kg</li>
                            <li>Corrección de técnica con coach de planta</li>
                        </ul>
                        <div class="bili-foot">
                            <span class="mono">PROGRESIÓN MEDIBLE</span>
                            <a href="#unete">Probar piso →</a>
                        </div>
                    </div>
                </article>

                <article class="bili-card is-fire" data-reveal data-delay="110">
                    <div class="bili-media">
                        <img src="<?= e($photo('prog-hiit', 'plan-2')) ?>" alt="Clases Grupales" loading="lazy">
                        <span class="mono bili-media-tag">02 / CUPO CONTROLADO</span>
                        <a class="circle-arrow circle-white" href="#horario" aria-label="Clases">↗</a>
                    </div>
                    <div class="bili-body">
                        <h3>Clases Grupales</h3>
                        <p>Sesiones de alta energía con cupo cerrado por horario para garantizar espacio y ritmo.</p>
                        <ul class="bili-list">
                            <li>CrossFit, Spinning, Yoga y Pilates</li>
                            <li>Cupos reales entre 15 y 25 personas</li>
                            <li>Horario sincronizado en vivo</li>
                        </ul>
                        <div class="bili-foot">
                            <span class="mono"><?= e($stats['classes'] ?? 0) ?> DISCIPLINAS ACTIVAS</span>
                            <a href="#horario">Ver horario →</a>
                        </div>
                    </div>
                </article>

                <article class="bili-card is-light" data-reveal data-delay="220">
                    <div class="bili-media">
                        <img src="<?= e($photo('prog-nutrition', 'plan-3')) ?>" alt="Nutrición y Seguimiento" loading="lazy">
                        <span class="mono bili-media-tag">03 / PLAN SEMANAL</span>
                        <a class="circle-arrow" href="#unete" aria-label="Nutrición">↗</a>
                    </div>
                    <div class="bili-body">
                        <h3>Nutrición &amp; Seguimiento</h3>
                        <p>Matriz nutricional día × comida calibrada a tu gasto energético y objetivo.</p>
                        <ul class="bili-list">
                            <li>Control calórico con alerta ±10 %</li>
                            <li>Seguimiento de proteína diaria en gramos</li>
                            <li>Datos de salud protegidos (LOPDP)</li>
                        </ul>
                        <div class="bili-foot">
                            <span class="mono">PRECISIÓN ±10 % KCAL</span>
                            <a href="#unete">Agendar evaluación →</a>
                        </div>
                    </div>
                </article>
            </div>

            <?php if (!empty($services)) : ?>
                <div class="service-strip" data-reveal>
                    <?php foreach (array_slice($services, 0, 6) as $s) : ?>
                        <a class="svc-pill" href="#unete">
                            <div class="svc-pill-top">
                                <span class="svc-cat mono"><?= e($svcLabels[$s['category']] ?? ucfirst((string) $s['category'])) ?></span>
                                <span class="mono svc-price"><?= e(money($s['price'])) ?></span>
                            </div>
                            <h4><?= e($s['name']) ?></h4>
                            <div class="svc-meta-row">
                                <span class="svc-meta"><span class="mono"><?= e($s['duration_minutes']) ?> min</span><?= e(!empty($s['coach']) ? ' · ' . $s['coach'] : '') ?></span>
                                <span class="svc-go" aria-hidden="true">↗</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 05 · HORARIO SEMANAL CON AMBIENTACIÓN VISUAL + MATRIZ INTERACTIVA + AFLUENCIA -->
    <section id="horario" class="section schedule-sec">
        <div class="schedule-bg" aria-hidden="true">
            <img src="<?= e($photo('footer', 'studio-forge')) ?>" alt="" loading="lazy">
        </div>
        <div class="container schedule-inner">
            <header class="sec-head" data-reveal>
                <div>
                    <p class="kicker">HORARIO &amp; AFORO</p>
                    <h2>Clases con <span class="txt-fire">cupo real.</span></h2>
                </div>
                <p class="sec-desc">El horario de la semana y las horas con más gente en sala.</p>
            </header>

            <!-- Tira fotográfica rápida de las clases activas -->
            <?php $classPhotos = ['prog-mobility', 'plan-1', 'prog-hiit', 'plan-2']; ?>
            <div class="class-visual-strip" data-reveal>
                <?php foreach ($classes as $ci => $c) :
                    $cImg = $photo($classPhotos[$ci % count($classPhotos)]); ?>
                    <a class="cv-card" href="#unete">
                        <?php if ($cImg !== '') : ?><img src="<?= e($cImg) ?>" alt="<?= e($c['name']) ?>" loading="lazy"><?php endif; ?>
                        <div class="cv-scrim"></div>
                        <span class="cv-time mono"><?= e(substr((string) $c['schedule_time'], 0, 5)) ?></span>
                        <div class="cv-info">
                            <strong><?= e($c['name']) ?></strong>
                            <small><?= e($c['instructor']) ?> · <?= e($c['capacity']) ?> cupos</small>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Filtro rápido por día -->
            <div class="day-tabs" role="tablist" aria-label="Filtrar horario por día" data-day-tabs>
                <button type="button" class="dtab is-active" data-day-filter="all" role="tab" aria-selected="true">Toda la semana</button>
                <?php foreach ($dayKeys as $dk => $dName) : ?>
                    <button type="button" class="dtab<?= when($dk === $todayKey, ' is-today-tab') ?>" data-day-filter="<?= e($dk) ?>" role="tab" aria-selected="false">
                        <?= e($dName) ?><?= when($dk === $todayKey, ' · Hoy') ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Matriz semanal interactiva -->
            <div class="schedule-wrap" data-reveal>
                <table class="schedule-table" data-schedule-table>
                    <thead>
                    <tr>
                        <th scope="col" class="th-fire">Día</th>
                        <?php foreach ($classes as $c) : ?>
                            <th scope="col"><?= e($c['name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($dayKeys as $dk => $dName) : ?>
                        <tr data-day-row="<?= e($dk) ?>" class="<?= when($dk === $todayKey, 'is-today-row') ?>">
                            <th scope="row">
                                <span><?= e($dName) ?></span>
                                <?php if ($dk === $todayKey) : ?><span class="today-badge mono">HOY</span><?php endif; ?>
                            </th>
                            <?php foreach ($classes as $c) :
                                $on = $daysOf((string) $c['schedule_days']);
                                $active = in_array($dk, $on, true); ?>
                                <td class="<?= when($active, 'is-slot') ?>">
                                    <?php if ($active) : ?>
                                        <a class="slot-card" href="#unete">
                                            <span class="slot-top">
                                                <span class="slot-time mono"><?= e(substr((string) $c['schedule_time'], 0, 5)) ?></span>
                                                <span class="slot-cap mono"><?= e($c['capacity']) ?> cupos</span>
                                            </span>
                                            <small><?= e($c['instructor']) ?></small>
                                        </a>
                                    <?php else : ?>
                                        <span class="slot-empty">·</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Afluencia en vivo / habitual (siempre con datos reales de PostgreSQL) -->
            <div class="crowd-card" id="aforo" data-reveal>
                <div class="crowd-head">
                    <div>
                        <p class="kicker"><?= e(!empty($hourlyIsTypical) ? 'AFLUENCIA HABITUAL · 30 DÍAS' : 'PULSO EN VIVO DE HOY') ?></p>
                        <h3>¿A qué hora <span class="txt-fire">se llena?</span></h3>
                    </div>
                    <p class="crowd-summary">
                        <?php if ($peak > 0) : ?>
                            <?= e(!empty($hourlyIsTypical) ? 'Según los últimos 30 días, la mayor afluencia ocurre a las' : ($manyPeaks ? 'Hoy las horas pico son' : 'Hoy la hora pico es')) ?>
                            <strong><?= e($peakHours) ?></strong> (<strong class="mono"><?= e($peak) ?></strong> <?= e($peak === 1 ? 'ingreso' : 'ingresos') ?>).
                        <?php else : ?>
                            Aún no hay ingresos registrados. La sala está completamente libre.
                        <?php endif; ?>
                    </p>
                </div>

                <ol class="crowd-chart" aria-label="Afluencia por hora">
                    <?php foreach ($hourly as $h => $c) : ?>
                        <li class="<?= when($c === $peak && $peak > 0, 'is-peak') ?><?= when($h === $nowHour, ' is-now') ?>">
                            <span class="sr-only">A las <?= e($h) ?>:00, <?= e($c) ?> ingresos</span>
                            <span class="crowd-count mono" aria-hidden="true">
                                <?php if ($h === $nowHour) : ?><span class="now-tag">AHORA</span><?php else : ?><?= e($c > 0 ? $c : '') ?><?php endif; ?>
                            </span>
                            <span class="crowd-bar-wrap" aria-hidden="true">
                                <span class="crowd-bar" style="--h: <?= e(max(0.08, round($c / $maxHour, 3))) ?>"></span>
                            </span>
                            <span class="crowd-hour mono" aria-hidden="true"><?= e($h) ?>h</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </section>

    <!-- 06 · PROCESO 01-02-03 + DISCO 3D -->
    <section class="section process-sec">
        <div class="container process-grid">
            <div class="process-art" data-reveal>
                <?php if ($processSrc !== '') : ?>
                    <img src="<?= e($processSrc) ?>" alt="Disco olímpico escultórico FORJA" loading="lazy">
                <?php endif; ?>
            </div>
            <div class="process-copy" data-reveal data-delay="120">
                <p class="kicker">TU RUTA EN FORJA</p>
                <h2>Un proceso simple.<br><span class="txt-fire">Impacto real.</span></h2>
                <ol class="steps-list">
                    <li>
                        <span class="step-num mono">01</span>
                        <div>
                            <h3>Evaluación sin tarjeta</h3>
                            <p>Dejas tu nombre y agendamos tu primera sesión gratuita en piso.</p>
                        </div>
                    </li>
                    <li>
                        <span class="step-num mono">02</span>
                        <div>
                            <h3>Plan a medida de 7 días</h3>
                            <p>Cargamos tu rutina diaria y tu pauta de alimentación según tu objetivo.</p>
                        </div>
                    </li>
                    <li>
                        <span class="step-num mono">03</span>
                        <div>
                            <h3>Progreso que se mide</h3>
                            <p>Ajustamos cargas en barra, asistencia y calorías semana a semana.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    <!-- 07 · PLANES -->
    <section id="planes" class="section plans-sec">
        <div class="container">
            <header class="sec-head" data-reveal>
                <div>
                    <p class="kicker">MEMBRESÍAS</p>
                    <h2>Tarifas <span class="txt-fire">sin letra pequeña.</span></h2>
                </div>
                <p class="sec-desc">Sin matrícula ni contratos amarrados. Cuanto más constante el plan, menos pagas por día.</p>
            </header>

            <div class="plan-grid">
                <?php foreach ($plans as $i => $p) :
                    $perDay = (float) $p['price'] / max(1, (int) $p['duration_days']);
                    $src = $photo('plan-' . ($i + 1));
                    $featured = ($i === 1); ?>
                    <article class="plan-card<?= when($featured, ' is-featured') ?>" data-reveal data-delay="<?= e($i * 110) ?>">
                        <?php if ($src !== '') : ?>
                            <div class="plan-img">
                                <img src="<?= e($src) ?>" alt="" loading="lazy">
                                <?php if ($featured) : ?><span class="plan-badge">Más elegido</span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="plan-body">
                            <div class="plan-head">
                                <h3><?= e($p['name']) ?></h3>
                                <span class="mono plan-days"><?= e($p['duration_days']) ?> días</span>
                            </div>
                            <p class="plan-price mono"><?= e(money($p['price'])) ?></p>
                            <p class="plan-per mono"><?= e(money($perDay)) ?> por día</p>
                            <p class="plan-desc"><?= e($p['description'] ?? 'Acceso completo a zona de fuerza y clases grupales.') ?></p>
                            <a class="pill-btn <?= e($featured ? 'pill-fire' : 'pill-white') ?> pill-full" href="#unete">
                                <span>Empezar <?= e(mb_strtolower((string) $p['name'])) ?></span>
                                <span class="btn-arrow-chip <?= e($featured ? '' : 'chip-fire') ?>" aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 08 · EQUIPO & TIENDA -->
    <section id="equipo" class="section crew-sec">
        <div class="container">
            <header class="sec-head" data-reveal>
                <div>
                    <p class="kicker">COACHES EN PISO</p>
                    <h2>Quien firma <span class="txt-fire">tu pizarra.</span></h2>
                </div>
                <p class="sec-desc">Entrenadores de planta con experiencia comprobada en fuerza, acondicionamiento y técnica.</p>
            </header>

            <ul class="crew-list" data-reveal>
                <?php foreach ($coaches as $i => $c) :
                    $years = max(1, (int) date('Y') - (int) substr((string) $c['hire_date'], 0, 4)); ?>
                    <li>
                        <span class="crew-idx mono"><?= e(sprintf('%02d', $i + 1)) ?></span>
                        <span class="crew-name"><?= e($c['name']) ?></span>
                        <span class="crew-spec"><?= e($c['specialization'] ?? 'Entrenamiento') ?></span>
                        <span class="crew-years mono"><?= e($years) ?> <?= e($years === 1 ? 'año' : 'años') ?> en FORJA</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section id="tienda" class="section shop-sec">
        <div class="container">
            <header class="sec-head" data-reveal>
                <div>
                    <p class="kicker">TIENDA DE SALA</p>
                    <h2>En mostrador, <span class="txt-fire">hoy.</span></h2>
                </div>
                <p class="sec-desc">Precios y disponibilidad al día, directo del mostrador.</p>
            </header>

            <div class="shop-grid">
                <?php foreach ($products as $i => $p) :
                    $cat = (string) $p['category'];
                    $src = $photo('shop-' . mb_strtolower((string) $p['sku']), 'shop-' . $cat);
                    $inStock = (int) $p['stock'] > 0; ?>
                    <article class="shop-card" data-reveal data-delay="<?= e(($i % 3) * 90) ?>">
                        <div class="shop-media">
                            <?php if ($src !== '') : ?>
                                <img src="<?= e($src) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                            <?php else : ?>
                                <?php require __DIR__ . '/art.php'; ?>
                            <?php endif; ?>
                            <span class="shop-stock <?= e($inStock ? 'is-ok' : 'is-out') ?>">
                                <?= e($inStock ? 'Disponible' : 'Agotado') ?>
                            </span>
                        </div>
                        <div class="shop-info">
                            <p class="shop-cat"><?= e($prodLabels[$cat] ?? $cat) ?><?= e($p['brand'] ? ' · ' . $p['brand'] : '') ?></p>
                            <div class="shop-row">
                                <h3><?= e($p['name']) ?></h3>
                                <span class="shop-price mono"><?= e(money($p['price'])) ?></span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 09 · BANNER CTA ÁMBAR-OBSIDIANA + FORMULARIO CLASE GRATIS -->
    <section id="unete" class="section join-sec">
        <div class="container">
            <div class="join-banner" data-reveal>
                <div class="join-copy">
                    <p class="kicker">PRIMERA SESIÓN CORTESÍA</p>
                    <h2>La primera sesión la pone <span class="txt-fire">la casa.</span></h2>
                    <p class="join-lead">Déjanos tus datos y un coach te escribe en menos de 24 horas para agendar tu prueba en sala. Sin tarjeta.</p>
                    <ul class="join-perks">
                        <li>Evaluación técnica inicial incluida</li>
                        <li>Acceso a vestidores y casilleros de cortesía</li>
                        <li>Datos protegidos bajo LOPDP Ecuador</li>
                    </ul>
                </div>

                <form class="join-form" method="POST" action="<?= e(url('home', 'trial')) ?>#unete" novalidate>
                    <?= csrf_field() ?>
                    <?php if ($trialOk) : ?>
                        <p class="ok" role="status">Listo, <?= e($trialOk) ?>. Un coach te contactará en menos de 24 horas.</p>
                    <?php endif; ?>
                    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

                    <div class="field">
                        <label for="f-name">Nombre completo</label>
                        <input id="f-name" name="name" required maxlength="100" autocomplete="name" placeholder="Tu nombre" value="<?= e($old['name'] ?? '') ?>">
                        <?php if (isset($errors['name'])) : ?><p class="err"><?= e($errors['name']) ?></p><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="f-email">Correo electrónico</label>
                        <input id="f-email" type="email" name="email" required maxlength="100" autocomplete="email" placeholder="nombre@correo.com" value="<?= e($old['email'] ?? '') ?>">
                        <?php if (isset($errors['email'])) : ?><p class="err"><?= e($errors['email']) ?></p><?php endif; ?>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="f-phone">Teléfono</label>
                            <input id="f-phone" type="tel" name="phone" maxlength="20" autocomplete="tel" placeholder="099 000 0000" value="<?= e($old['phone'] ?? '') ?>">
                            <?php if (isset($errors['phone'])) : ?><p class="err"><?= e($errors['phone']) ?></p><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="f-interest">¿Qué buscas?</label>
                            <select id="f-interest" name="interest">
                                <?php foreach ($interests as $k => $label) : ?>
                                    <option value="<?= e($k) ?>" <?= when(($old['interest'] ?? 'general') === $k, 'selected') ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <label class="check">
                        <input type="checkbox" name="consent" value="1" <?= when(!empty($old['consent']), 'checked') ?>>
                        <span>Acepto que FORJA use mis datos únicamente para agendar la clase de prueba. <a href="<?= e(url('privacy')) ?>">Política de privacidad</a></span>
                    </label>
                    <?php if (isset($errors['consent'])) : ?><p class="err"><?= e($errors['consent']) ?></p><?php endif; ?>

                    <button type="submit" class="pill-btn pill-fire pill-lg pill-full">
                        <span>Reservar clase gratis</span>
                        <span class="btn-arrow-chip" aria-hidden="true">↗</span>
                    </button>
                </form>
            </div>
        </div>
    </section>
</main>

<!-- FOOTER -->
<footer class="foot">
    <p class="fx-wordmark" aria-hidden="true">FORJA</p>
    <div class="container">
        <div class="foot-top">
            <div class="foot-brand">
                <a class="brand" href="<?= e(url('home')) ?>">
                    <?php require __DIR__ . '/../partials/logo.php'; ?>
                    <span class="brand-name">FORJA</span>
                </a>
                <p>Centro de entrenamiento de fuerza, clases grupales y nutrición deportiva.</p>
            </div>
            <div class="foot-col">
                <h3>Horario</h3>
                <p>Lunes a viernes · 06:00 – 22:00<br>Sábado · 07:00 – 14:00</p>
            </div>
            <div class="foot-col">
                <h3>Explora</h3>
                <ul>
                    <li><a href="#programas">Programas</a></li>
                    <li><a href="#servicios">Servicios</a></li>
                    <li><a href="#horario">Horario</a></li>
                    <li><a href="#planes">Planes</a></li>
                </ul>
            </div>
            <div class="foot-col">
                <h3>Sistema y legal</h3>
                <ul>
                    <li><a href="<?= e(url('auth')) ?>">Acceso del personal</a></li>
                    <li><a href="<?= e(url('privacy')) ?>">Política de privacidad (LOPDP)</a></li>
                </ul>
            </div>
        </div>

        <div class="foot-bottom">
            <p>© <?= e(date('Y')) ?> FORJA Centro de Entrenamiento. Todos los derechos reservados.</p>
            <p class="foot-node">Diseñado y desarrollado por <strong>Diego Nicolay Jiménez</strong></p>
        </div>
    </div>
</footer>

<script src="<?= e(asset('/assets/js/site.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/site-fx.js')) ?>"></script>
</body>
</html>
