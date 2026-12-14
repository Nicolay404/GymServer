<?php
/**
 * Plan de alimentación semanal (CLIENTE): cuadrícula día × comida.
 * Datos de salud: solo visibles en la ficha, nunca en listados.
 */

$pageTitle = 'Dieta semanal';
$pageNumber = '11';
require __DIR__ . '/../layouts/header.php';

$types = DietController::mealTypes();
$grid = [];
$dayTotals = array_fill(1, 7, 0);
$dayProtein = array_fill(1, 7, 0.0);
foreach ($meals as $m) {
    $grid[(int) $m['day_of_week']][$m['meal_type']] = $m;
    $dayTotals[(int) $m['day_of_week']] += (int) $m['calories'];
    $dayProtein[(int) $m['day_of_week']] += (float) $m['protein_g'];
}
$target = (int) $plan['daily_calories'];
$goals = DietController::goals();
$weekEnd = date('Y-m-d', strtotime($plan['week_start'] . ' +6 days'));
$todayNum = (int) date('N');
?>
<section class="page-head">
    <div>
        <p class="eyebrow mono">11 / PLAN NUTRICIONAL</p>
        <h1><?= e($plan['name']) ?></h1>
        <p class="subtitle">
            <?= e($plan['member_name']) ?> · <?= e($goals[$plan['goal']] ?? $plan['goal']) ?> ·
            Semana <span class="mono"><?= e(fmt_date($plan['week_start'])) ?> – <?= e(fmt_date($weekEnd)) ?></span> ·
            Objetivo <span class="mono"><?= e($target) ?> kcal/día</span>
        </p>
    </div>
    <div class="quick">
        <a href="<?= e(url('diet', 'edit', ['id' => $plan['id']])) ?>" class="btn btn-secondary">Editar plan</a>
        <a href="<?= e(url('diet')) ?>" class="btn btn-ghost">Volver</a>
    </div>
</section>
<div class="tape" aria-hidden="true"></div>

<p class="purpose">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    <span>Dato sensible de salud · Consentimiento explícito registrado el
        <strong class="mono"><?= e(fmt_datetime($plan['health_consent_date'])) ?></strong> (LOPDP art. 26).</span>
</p>

<div class="table-wrap">
    <table class="table diet-table">
        <thead>
        <tr>
            <th scope="col">Comida</th>
            <?php foreach (week_days() as $num => $d) : ?>
                <th scope="col" class="<?= when($num === $todayNum, 'is-today') ?>"><?= e(mb_substr($d, 0, 3)) ?><?= when($num === $todayNum, ' · Hoy') ?></th>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($types as $tKey => $tLabel) : ?>
            <tr>
                <th scope="row"><?= e($tLabel) ?></th>
                <?php foreach (week_days() as $num => $d) : ?>
                    <td class="<?= when($num === $todayNum, 'is-today') ?>">
                        <?php if (isset($grid[$num][$tKey])) :
                            $m = $grid[$num][$tKey]; ?>
                            <div class="meal">
                                <span><?= e($m['description']) ?></span>
                                <small class="mono"><?= e($m['calories'] ?? '—') ?> kcal · <?= e($m['protein_g'] ?? '—') ?> g prot.</small>
                                <form method="POST" action="<?= e(url('diet', 'deleteItem')) ?>" data-confirm="¿Quitar esta comida?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
                                    <input type="hidden" name="item_id" value="<?= e($m['id']) ?>">
                                    <button type="submit" class="x-btn" aria-label="Quitar comida">&times;</button>
                                </form>
                            </div>
                        <?php else : ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <tr class="totals">
            <th scope="row">Total del día</th>
            <?php foreach (week_days() as $num => $d) :
                $tot = $dayTotals[$num];
                $diff = $tot - $target;
                $tone = $tot === 0 ? 'muted' : (abs($diff) <= $target * 0.10 ? 'ok' : 'warn');
                $diffLbl = $tot === 0 ? 'Sin cargar' : ($diff === 0 ? 'En meta' : (($diff > 0 ? '+' : '') . $diff . ' kcal')); ?>
                <td class="<?= when($num === $todayNum, 'is-today') ?>">
                    <span class="badge badge-<?= e($tone) ?>"><i></i><?= e($tot) ?> kcal</span>
                    <small class="kcal-delta mono"><?= e($diffLbl) ?> · <?= e(round($dayProtein[$num])) ?> g prot.</small>
                </td>
            <?php endforeach; ?>
        </tr>
        </tbody>
    </table>
</div>
<p class="muted small">Verde: dentro de ±10% del objetivo calórico. Ámbar: fuera de rango (aviso, no bloquea).</p>

<form method="POST" action="<?= e(url('diet', 'addItem')) ?>" class="card form inline-add">
    <h2>Agregar o reemplazar comida</h2>
    <?php foreach ($errors as $err) : ?>
        <p class="error-message"><?= e($err) ?></p>
    <?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
    <div class="form-grid cols-6">
        <div class="form-group"><label for="day_of_week">Día</label>
            <select id="day_of_week" name="day_of_week" required>
                <?php foreach (week_days() as $num => $dayName) : ?>
                    <option value="<?= e($num) ?>"><?= e($dayName) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group"><label for="meal_type">Comida</label>
            <select id="meal_type" name="meal_type" required>
                <?php foreach ($types as $tKey => $tLabel) : ?>
                    <option value="<?= e($tKey) ?>"><?= e($tLabel) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group span-2"><label for="description">Descripción</label>
            <input id="description" name="description" maxlength="500" required placeholder="Ej: Encebollado de pescado sin chifles"></div>
        <div class="form-group"><label for="calories">Kcal</label><input id="calories" type="number" name="calories" min="0" max="3000"></div>
        <div class="form-group"><label for="protein_g">Proteína (g)</label><input id="protein_g" type="number" name="protein_g" min="0" max="300" step="0.5"></div>
        <div class="form-group align-end"><button type="submit" class="btn btn-primary">Guardar comida</button></div>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
