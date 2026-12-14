<?php
/**
 * Vista genérica de listado (CLIENTE)
 * Recibe del SERVIDOR: $meta, $fields, $rows, $summary, $rowActions.
 */

require __DIR__ . '/../layouts/header.php';
$key = $meta['key'];
$highlight = (int) ($_GET['hl'] ?? 0);
?>
<section class="page-head">
    <div class="hero-title-wrap">
        <span class="title-orb mono"><?= e($meta['number']) ?></span>
        <div>
            <h1><?= e($meta['title']) ?></h1>
            <p class="subtitle"><?= e($meta['subtitle']) ?></p>
        </div>
    </div>
    <a href="<?= e(url($key, 'create')) ?>" class="btn btn-primary">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        <?= e($meta['createLabel'] ?? ('Nuevo ' . mb_strtolower($meta['singular']))) ?>
    </a>
</section>

<?php if (!empty($summary)) : ?>
    <div class="stat-row">
        <?php foreach ($summary as $s) : ?>
            <div class="stat <?= e($s['tone'] !== '' ? 'stat-' . $s['tone'] : '') ?>">
                <span class="stat-label"><?= e($s['label']) ?></span>
                <span class="stat-value mono"><?= e($s['value']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (empty($rows)) : ?>
    <div class="empty">
        <svg viewBox="0 0 64 64" aria-hidden="true"><path d="M8 26v12M14 20v24M50 20v24M56 26v12M14 32h36"/></svg>
        <h2>Aún no hay registros</h2>
        <p>Cuando registres el primer <?= e(mb_strtolower($meta['singular'])) ?> aparecerá aquí.</p>
        <a href="<?= e(url($key, 'create')) ?>" class="btn btn-primary"><?= e($meta['createLabel'] ?? 'Crear el primero') ?></a>
    </div>
<?php else : ?>
    <div class="table-shell">
        <div class="table-tools">
            <label class="search">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM21 21l-4.3-4.3"/></svg>
                <input type="search" placeholder="Filtrar en esta tabla…" data-filter="#tbl-<?= e($key) ?>" aria-label="Filtrar tabla">
            </label>
            <span class="muted mono"><?= e(count($rows)) ?> registros</span>
        </div>
        <div class="table-wrap in-shell">
        <table class="table" id="tbl-<?= e($key) ?>">
            <thead>
            <tr>
                <?php foreach ($fields as $f) : ?>
                    <th scope="col"><?= e($f['label']) ?></th>
                <?php endforeach; ?>
                <th scope="col" class="th-actions">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row) : ?>
                <tr class="<?= when((int) $row['id'] === $highlight, 'is-new') ?>">
                    <?php foreach ($fields as $i => $f) : ?>
                        <td class="<?= when($i === 0, 'cell-main') ?>"><?php require __DIR__ . '/../partials/cell.php'; ?></td>
                    <?php endforeach; ?>
                    <td class="actions-cell">
                        <?php foreach ($rowActions($row) as $act) : ?>
                            <?php if (isset($act['url'])) : ?>
                                <a href="<?= e($act['url']) ?>" class="btn btn-sm btn-ghost"><?= e($act['label']) ?></a>
                            <?php else : ?>
                                <form method="POST" action="<?= e(url($key, $act['post'])) ?>" class="inline-form"
                                      <?= when(isset($act['confirm']), 'data-confirm="' . e($act['confirm'] ?? '') . '"') ?>>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                                    <?php if (isset($act['qty'])) : ?>
                                        <input type="number" name="quantity" value="1" min="1" max="<?= e($act['qty']) ?>"
                                               class="qty" aria-label="Cantidad">
                                    <?php endif; ?>
                                    <button type="submit" class="btn btn-sm btn-<?= e($act['tone'] ?? 'secondary') ?>"><?= e($act['label']) ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($meta['canEdit']) : ?>
                            <a href="<?= e(url($key, 'edit', ['id' => $row['id']])) ?>" class="btn btn-sm btn-ghost">Editar</a>
                        <?php endif; ?>
                        <?php if (can_access($key, 'delete')) : ?>
                        <!-- CLIENTE: eliminar es una petición POST con token CSRF (nunca GET) -->
                        <form method="POST" action="<?= e(url($key, 'delete')) ?>" class="inline-form"
                              data-confirm="¿Eliminar este registro? Esta acción no se puede deshacer.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                            <button type="submit" class="btn btn-sm btn-danger-ghost" aria-label="Eliminar">Eliminar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
