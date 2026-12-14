<?php
/**
 * Detalle de rutina (CLIENTE): ejercicios por día + formulario para agregar.
 */

$pageTitle = 'Rutinas';
$pageNumber = '10';
require __DIR__ . '/../layouts/header.php';

$byDay = [];
foreach ($exercises as $ex) {
    $byDay[(int) $ex['day_of_week']][] = $ex;
}
$goals = RoutineController::goals();
$levels = RoutineController::levels();
[$stLabel, $stTone] = status_meta((string) $routine['status']);
$todayNum = (int) date('N');
?>
<section class="page-head">
    <div>
        <p class="eyebrow mono">10 / RUTINA</p>
        <h1><?= e($routine['name']) ?></h1>
        <p class="subtitle">
            <?= e($routine['member_name']) ?> · <?= e($goals[$routine['goal']] ?? $routine['goal']) ?> ·
            <?= e($levels[$routine['level']] ?? $routine['level']) ?> ·
            Instructor: <?= e($routine['instructor_name'] ?? 'sin asignar') ?>
        </p>
    </div>
    <div class="quick">
        <span class="badge badge-<?= e($stTone) ?>"><i></i><?= e($stLabel) ?></span>
        <a href="<?= e(url('routine', 'edit', ['id' => $routine['id']])) ?>" class="btn btn-secondary">Editar datos</a>
        <a href="<?= e(url('routine')) ?>" class="btn btn-ghost">Volver</a>
    </div>
</section>
<div class="tape" aria-hidden="true"></div>

<?php if (!$exercises) : ?>
    <div class="alert alert-warn" role="status"><span>Esta rutina aún no tiene ejercicios. Agrega al menos uno para que el miembro pueda seguirla.</span></div>
<?php endif; ?>

<div class="week-grid">
    <?php foreach (week_days() as $num => $dayName) :
        $dayEx = $byDay[$num] ?? [];
        $daySets = array_sum(array_map(fn ($e) => (int) ($e['sets'] ?? 0), $dayEx)); ?>
        <section class="day<?= when(empty($dayEx), ' is-rest') ?><?= when($num === $todayNum, ' is-today') ?>">
            <div class="day-head">
                <h2><span class="mono"><?= e(sprintf('%02d', $num)) ?></span> <?= e($dayName) ?></h2>
                <?php if ($daySets > 0) : ?>
                    <span class="day-sets mono"><?= e($daySets) ?> ser.</span>
                <?php endif; ?>
            </div>
            <?php if (empty($dayEx)) : ?>
                <p class="muted">Descanso</p>
            <?php else : ?>
                <?php foreach ($dayEx as $ex) : ?>
                    <article class="ex">
                        <strong><?= e($ex['exercise_name']) ?></strong>
                        <span class="mono"><?= e($ex['sets']) ?>×<?= e($ex['reps']) ?><?= when($ex['weight_kg'] !== null && (float) $ex['weight_kg'] > 0, ' · ' . e((float) $ex['weight_kg']) . ' kg') ?> · <?= e($ex['rest_seconds']) ?>s</span>
                        <?php if (!empty($ex['notes'])) : ?><small><?= e($ex['notes']) ?></small><?php endif; ?>
                        <form method="POST" action="<?= e(url('routine', 'deleteItem')) ?>" data-confirm="¿Quitar este ejercicio?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($routine['id']) ?>">
                            <input type="hidden" name="item_id" value="<?= e($ex['id']) ?>">
                            <button class="x-btn" type="submit" aria-label="Quitar ejercicio">&times;</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<form method="POST" action="<?= e(url('routine', 'addItem')) ?>" class="card form inline-add">
    <h2>Agregar ejercicio</h2>
    <?php foreach ($errors as $err) : ?>
        <p class="error-message"><?= e($err) ?></p>
    <?php endforeach; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e($routine['id']) ?>">
    <div class="form-grid cols-6">
        <div class="form-group"><label for="day_of_week">Día</label>
            <select id="day_of_week" name="day_of_week" required>
                <?php foreach (week_days() as $num => $dayName) : ?>
                    <option value="<?= e($num) ?>"><?= e($dayName) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-group span-2"><label for="exercise_name">Ejercicio</label>
            <input id="exercise_name" name="exercise_name" maxlength="100" required placeholder="Ej: Sentadilla búlgara"></div>
        <div class="form-group"><label for="sets">Series</label><input id="sets" type="number" name="sets" min="1" max="10" value="4" required></div>
        <div class="form-group"><label for="reps">Reps</label><input id="reps" type="number" name="reps" min="1" max="100" value="10" required></div>
        <div class="form-group"><label for="weight_kg">Peso (kg)</label><input id="weight_kg" type="number" name="weight_kg" min="0" max="999" step="0.5"></div>
        <div class="form-group"><label for="rest_seconds">Descanso (s)</label><input id="rest_seconds" type="number" name="rest_seconds" min="0" max="600" value="60"></div>
        <div class="form-group span-4"><label for="notes">Notas técnicas</label><input id="notes" name="notes" maxlength="200" placeholder="Ej: RPE 8, tempo 3-1-1, pausa 1s"></div>
        <div class="form-group align-end"><button type="submit" class="btn btn-primary">Agregar</button></div>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
