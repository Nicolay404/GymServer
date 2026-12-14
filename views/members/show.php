<?php
/**
 * Ficha del miembro (CLIENTE) - derecho de acceso y portabilidad (LOPDP).
 */

$pageTitle = 'Miembros';
$pageNumber = '04';
require __DIR__ . '/../layouts/header.php';

$m = $profile['member'];
[$stLabel, $stTone] = status_meta((string) $m['status']);
$methods = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'];
?>
<section class="page-head">
    <div class="member-hero-id">
        <span class="member-mono-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $m['name'], 0, 2))) ?></span>
        <div>
            <p class="eyebrow mono">04 / FICHA DEL MIEMBRO</p>
            <h1><?= e($m['name']) ?></h1>
            <p class="subtitle"><?= e($m['email']) ?> · <?= e($m['phone'] ?? 'sin teléfono') ?> · Inscrito el <span class="mono"><?= e(fmt_date($m['registration_date'])) ?></span></p>
        </div>
    </div>
    <div class="quick">
        <span class="badge badge-<?= e($stTone) ?>"><i></i><?= e($stLabel) ?></span>
        <?php if (can_access('member', 'export')) : ?>
        <a class="btn btn-secondary" href="<?= e(url('member', 'export', ['id' => $id])) ?>">Exportar datos (JSON)</a>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(url('member', 'edit', ['id' => $id])) ?>">Rectificar</a>
        <a class="btn btn-ghost" href="<?= e(url('member')) ?>">Volver</a>
    </div>
</section>
<div class="tape" aria-hidden="true"></div>

<p class="purpose">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    <span>Consentimiento de datos:
        <strong><?= e(!empty($m['privacy_consent']) ? 'otorgado el ' . fmt_datetime($m['consent_date']) : 'no registrado') ?></strong>.
        Esta ficha reúne todos los datos personales que el gimnasio guarda del miembro (derecho de acceso). La exportación JSON cubre la portabilidad.</span>
</p>

<div class="dash-grid">
    <section class="panel span-6">
        <header class="panel-head"><h2>Pagos</h2></header>
        <?php if (!$profile['payments']) : ?><p class="muted">Sin pagos.</p><?php endif; ?>
        <ul class="list">
            <?php foreach ($profile['payments'] as $p) : ?>
                <li><span class="mono time"><?= e(fmt_date($p['payment_date'])) ?></span>
                    <span class="grow"><?= e($p['membership']) ?><small><?= e($methods[$p['payment_method']] ?? $p['payment_method']) ?></small></span>
                    <span class="mono"><?= e(money($p['amount'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="panel span-6">
        <header class="panel-head"><h2>Últimos accesos</h2></header>
        <?php if (!$profile['accesses']) : ?><p class="muted">Sin accesos registrados.</p><?php endif; ?>
        <ul class="list">
            <?php foreach (array_slice($profile['accesses'], 0, 6) as $a) : ?>
                <li><span class="mono time"><?= e(fmt_datetime($a['check_in'])) ?></span>
                    <span class="grow"><?= e($a['access_granted'] ? 'Permitido' : 'Denegado: ' . $a['denial_reason']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="panel span-4">
        <header class="panel-head"><h2>Casillero</h2></header>
        <?php if (!$profile['lockers']) : ?><p class="muted">Sin casillero.</p><?php endif; ?>
        <?php foreach ($profile['lockers'] as $l) : ?>
            <p><strong class="mono"><?= e($l['code']) ?></strong> · hasta <span class="mono"><?= e(fmt_date($l['end_date'])) ?></span></p>
        <?php endforeach; ?>
    </section>
    <section class="panel span-4">
        <header class="panel-head"><h2>Rutinas</h2></header>
        <?php if (!$profile['routines']) : ?><p class="muted">Sin rutinas.</p><?php endif; ?>
        <?php foreach ($profile['routines'] as $r) : ?>
            <p><?= e($r['name']) ?> <span class="badge badge-<?= e(status_meta($r['status'])[1]) ?>"><i></i><?= e(status_meta($r['status'])[0]) ?></span></p>
        <?php endforeach; ?>
    </section>
    <section class="panel span-4">
        <header class="panel-head"><h2>Planes de alimentación</h2></header>
        <?php if (!$profile['diets']) : ?><p class="muted">Sin planes.</p><?php endif; ?>
        <?php foreach ($profile['diets'] as $d) : ?>
            <p><?= e($d['name']) ?> · <span class="mono"><?= e($d['daily_calories']) ?> kcal</span></p>
        <?php endforeach; ?>
    </section>
</div>

<?php if (can_access('member', 'delete')) : ?>
<form method="POST" action="<?= e(url('member', 'delete')) ?>" class="danger-zone"
      data-confirm="Se eliminarán el miembro y TODOS sus datos (pagos, rutinas, dietas, accesos). ¿Continuar?">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($id) ?>">
    <div><strong>Derecho de eliminación</strong><p class="muted">Borra al miembro y todos sus datos asociados de forma definitiva.</p></div>
    <button type="submit" class="btn btn-danger">Eliminar todos los datos</button>
</form>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
