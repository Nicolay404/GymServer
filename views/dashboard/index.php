<?php
/**
 * Dashboard (CLIENTE): panel claro y editorial con datos reales del SERVIDOR.
 * El naranja se usa solo como acento; no hay bloques de fondo oscuro.
 */

$pageTitle = 'Dashboard';
$pageNumber = '01';
require __DIR__ . '/../layouts/header.php';

$hour = (int) date('G');
$greeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
$days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$months = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$todayLabel = $days[(int) date('w')] . ' ' . date('j') . ' ' . $months[(int) date('n')];

$revMonth = (float) ($kpi['revenue_month'] ?? 0);
$revPrev = (float) ($kpi['revenue_prev'] ?? 0);
$delta = $revPrev > 0 ? round(($revMonth - $revPrev) * 100 / $revPrev) : null;
$revSlice = array_slice($revenue ?: [0, 0, 0, 0, 0, 0, 0], -7);
$maxRevBar = max($revSlice ?: [1]) ?: 1;

$maxHour = max($hourly ?: [0]) ?: 1;
$peakHour = array_search(max($hourly ?: [0]), $hourly, true);

$lockTotal = count($lockers);
$lockOcc = count(array_filter($lockers, fn ($l) => $l['status'] === 'occupied'));
$lockPct = $lockTotal ? round($lockOcc * 100 / $lockTotal) : 0;
$maxTop = 0.0;
foreach ($top as $t) {
    $maxTop = max($maxTop, (float) $t['total']);
}
$methods = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'];
$insideNow = (int) ($kpi['inside_now'] ?? 0);
$isPeakNow = $insideNow >= 15;
$staffName = ucfirst((string) ($_SESSION['user']['username'] ?? 'Admin'));
$activeMembers = (int) ($kpi['active_members'] ?? 0);
?>

<section class="hero">
    <div class="hero-title-wrap">
        <span class="title-orb mono">01</span>
        <div>
            <h1><?= e($greeting) ?>, <?= e($staffName) ?></h1>
            <p class="subtitle">
                <?= e(ucfirst($todayLabel)) ?> · Hay <strong class="mono"><?= e($insideNow) ?></strong> personas en sala ahora.
                <span class="live-pill <?= e($isPeakNow ? 'is-peak' : 'is-fluid') ?>"><?= e($isPeakNow ? 'Hora pico' : 'Aforo fluido') ?></span>
            </p>
        </div>
    </div>
    <div class="quick">
        <a class="btn btn-secondary" href="<?= e(url('member', 'create')) ?>">Nuevo miembro</a>
        <a class="btn btn-secondary" href="<?= e(url('payment', 'create')) ?>">Cobrar pago</a>
        <a class="btn btn-primary" href="<?= e(url('access', 'create')) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Registrar acceso
        </a>
    </div>
</section>

<!-- INDICADORES: una sola banda continua, separada por líneas finas -->
<div class="stat-band">
    <article class="band-item">
        <span class="kpi-label">Miembros activos</span>
        <span class="kpi-value mono"><?= e($activeMembers) ?></span>
        <span class="kpi-delta up">+<?= e($kpi['new_members'] ?? 0) ?> nuevos este mes</span>
        <div class="dot-field" aria-hidden="true">
            <?php for ($i = 0; $i < min($activeMembers, 36); $i++) : ?><i></i><?php endfor; ?>
        </div>
    </article>

    <article class="band-item">
        <span class="kpi-label">Ingresos del mes</span>
        <span class="kpi-value mono"><?= e(money($revMonth)) ?></span>
        <?php if ($delta !== null) : ?>
            <span class="kpi-delta <?= e($delta >= 0 ? 'up' : 'down') ?>"><?= e($delta >= 0 ? '▲' : '▼') ?> <?= e(abs($delta)) ?>% vs mes anterior</span>
        <?php else : ?>
            <span class="kpi-delta">+ <?= e(money($kpi['sales_month'] ?? 0)) ?> en tienda</span>
        <?php endif; ?>
        <div class="mini-bars" role="img" aria-label="Ingresos de los últimos 7 días">
            <?php foreach ($revSlice as $idx => $rv) : ?>
                <i class="<?= when($idx === count($revSlice) - 1, 'is-hot') ?>" style="--bh: <?= e(max(8, round(((float) $rv / $maxRevBar) * 100))) ?>%" title="<?= e(money($rv)) ?>"></i>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="band-item">
        <span class="kpi-label">Accesos de hoy</span>
        <span class="kpi-value mono"><?= e($kpi['access_today'] ?? 0) ?></span>
        <span class="kpi-delta <?= when(($kpi['denied_today'] ?? 0) > 0, 'down') ?>"><?= e($kpi['denied_today'] ?? 0) ?> denegados</span>
        <div class="mini-bars is-hours" aria-hidden="true">
            <?php foreach ($hourly as $h => $count) : ?>
                <i class="<?= when($h === $peakHour && $count > 0, 'is-hot') ?>" style="--bh: <?= e(max(8, round($count / $maxHour * 100))) ?>%"></i>
            <?php endforeach; ?>
        </div>
    </article>

    <a class="band-item band-link" href="<?= e(url('member')) ?>">
        <span class="kpi-label">Por vencer en 7 días</span>
        <span class="kpi-value mono"><?= e(count($expiring)) ?></span>
        <span class="kpi-delta">Ver miembros →</span>
    </a>
</div>

<div class="dash-grid">
    <section class="panel span-7">
        <header class="panel-head"><h2>Pagos recientes</h2><a href="<?= e(url('payment')) ?>" class="link">Ver todos ↗</a></header>
        <ul class="pay-list">
            <?php foreach (array_slice($payments, 0, 5) as $p) : ?>
                <li>
                    <span class="pay-avatar"><?= e(mb_strtoupper(mb_substr((string) $p['member_name'], 0, 2))) ?></span>
                    <span class="pay-who">
                        <strong><?= e($p['member_name']) ?></strong>
                        <small><?= e($p['plan']) ?> · <?= e(fmt_date($p['payment_date'])) ?></small>
                    </span>
                    <span class="pay-method"><?= e($methods[$p['payment_method']] ?? $p['payment_method']) ?></span>
                    <span class="pay-amt mono"><?= e(money($p['amount'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel span-5">
        <header class="panel-head"><h2>Próximas clases</h2><a href="<?= e(url('class')) ?>" class="link">Horario ↗</a></header>
        <ol class="timeline">
            <?php foreach ($classes as $c) : ?>
                <li>
                    <span class="tl-time mono"><?= e(substr((string) $c['schedule_time'], 0, 5)) ?></span>
                    <span class="tl-body">
                        <strong><?= e($c['name']) ?></strong>
                        <small><?= e($c['instructor']) ?> · <?= e($c['schedule_days']) ?></small>
                    </span>
                    <span class="tl-cap mono"><?= e($c['capacity']) ?> cupos</span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="panel span-8">
        <header class="panel-head">
            <h2><?= e(!empty($hourlyIsTypical) ? 'Afluencia habitual (30 días)' : 'Afluencia de hoy') ?></h2>
            <span class="muted mono">Pico: <?= e(sprintf('%02d:00', (int) $peakHour)) ?></span>
        </header>
        <div class="bars" role="img" aria-label="Accesos por hora">
            <?php foreach ($hourly as $h => $count) : ?>
                <div class="bar-col">
                    <span class="bar<?= when($h === $peakHour && $count > 0, ' is-peak') ?>"
                          style="--h: <?= e(max(6, round($count / $maxHour * 100))) ?>%"
                          title="<?= e($count) ?> accesos a las <?= e($h) ?>:00"></span>
                    <span class="bar-label mono"><?= e($h) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($hourlyIsTypical)) : ?>
            <p class="chart-empty-hint">Hoy aún no hay ingresos. Se muestra el patrón de los últimos 30 días.</p>
        <?php endif; ?>
    </section>

    <section class="panel span-4">
        <header class="panel-head"><h2>Casilleros</h2><span class="mono accent"><?= e($lockPct) ?>% ocupados</span></header>
        <div class="locker-map">
            <?php foreach ($lockers as $l) : ?>
                <span class="lk lk-<?= e($l['status']) ?>" title="<?= e($l['code']) ?> · <?= e(status_meta($l['status'])[0]) ?>"><?= e($l['code']) ?></span>
            <?php endforeach; ?>
        </div>
        <p class="lk-legend"><i class="lk-occupied"></i>Ocupado <i class="lk-available"></i>Libre <i class="lk-maintenance"></i>Mantenimiento</p>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('locker')) ?>">Gestionar casilleros</a>
    </section>

    <section class="panel span-4">
        <header class="panel-head"><h2>Top tienda</h2><a href="<?= e(url('product')) ?>" class="link">Productos ↗</a></header>
        <ul class="rank">
            <?php foreach ($top as $t) : ?>
                <li>
                    <span class="rank-name"><?= e($t['name']) ?></span>
                    <span class="rank-bar"><i style="width: <?= e($maxTop > 0 ? round((float) $t['total'] / $maxTop * 100) : 0) ?>%"></i></span>
                    <span class="mono rank-val"><?= e(money($t['total'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel span-8 alerts-panel">
        <header class="panel-head"><h2>Alertas operativas</h2></header>
        <div class="alert-cols">
            <div>
                <h3>Membresías por vencer</h3>
                <?php if (!$expiring) : ?><p class="muted">Sin vencimientos esta semana.</p><?php endif; ?>
                <?php foreach ($expiring as $x) :
                    $daysLeft = (int) floor((strtotime((string) $x['valid_until']) - strtotime(date('Y-m-d'))) / 86400);
                    $dueTag = $daysLeft <= 0 ? 'Vence hoy' : 'En ' . $daysLeft . 'd'; ?>
                    <p class="alert-line warn">
                        <a href="<?= e(url('member', 'show', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a>
                        <span class="mono"><?= e($dueTag) ?> · <a href="<?= e(url('payment', 'create')) ?>">Cobrar</a></span>
                    </p>
                <?php endforeach; ?>
            </div>
            <div>
                <h3>Accesos denegados hoy</h3>
                <?php if (!$denied) : ?><p class="muted">Ningún acceso denegado.</p><?php endif; ?>
                <?php foreach ($denied as $x) : ?>
                    <p class="alert-line bad"><?= e($x['name']) ?> · <?= e($x['denial_reason']) ?> <span class="mono"><?= e(substr((string) $x['check_in'], 11, 5)) ?></span></p>
                <?php endforeach; ?>
            </div>
            <div>
                <h3>Stock bajo</h3>
                <?php if (!$lowStock) : ?><p class="muted">Inventario en orden.</p><?php endif; ?>
                <?php foreach ($lowStock as $x) : ?>
                    <p class="alert-line warn"><a href="<?= e(url('product', 'edit', ['id' => $x['id']])) ?>"><?= e($x['name']) ?></a> <span class="mono"><?= e($x['stock']) ?>/<?= e($x['min_stock']) ?></span></p>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
