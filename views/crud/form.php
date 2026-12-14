<?php
/**
 * Formulario genérico de creación/edición (CLIENTE)
 * Recibe del SERVIDOR: $meta, $fields, $values, $errors, $id.
 * Envía los datos al SERVIDOR por POST con token CSRF.
 */

require __DIR__ . '/../layouts/header.php';
$key = $meta['key'];
$isEdit = $id !== null;
?>
<section class="page-head">
    <div class="hero-title-wrap">
        <span class="title-orb mono"><?= e($meta['number']) ?></span>
        <div>
            <h1><?= e($isEdit ? 'Editar ' . mb_strtolower($meta['singular']) : ($meta['createLabel'] ?? 'Nuevo ' . mb_strtolower($meta['singular']))) ?></h1>
            <p class="subtitle"><?= e($meta['subtitle']) ?></p>
        </div>
    </div>
    <a href="<?= e(url($key)) ?>" class="btn btn-secondary">← Volver al listado</a>
</section>

<form method="POST" action="<?= e(url($key, $isEdit ? 'update' : 'store')) ?>" class="form card" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit) : ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
    <?php endif; ?>

    <?php if (!empty($errors['_form'])) : ?>
        <div class="alert alert-error" role="alert"><span><?= e($errors['_form']) ?></span></div>
    <?php elseif (!empty($errors)) : ?>
        <div class="alert alert-error" role="alert"><span>Revisa los campos marcados.</span></div>
    <?php endif; ?>

    <?php if (!empty($meta['purpose'])) : ?>
        <p class="purpose">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span><strong>Finalidad del tratamiento:</strong> <?= e($meta['purpose']) ?></span>
        </p>
    <?php endif; ?>

    <div class="form-grid">
        <?php foreach ($fields as $f) :
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            $val = $values[$name] ?? '';
            if (is_bool($val)) {
                $val = $val ? '1' : '';
            }
            $err = $errors[$name] ?? null;
            $wide = in_array($type, ['textarea', 'checkbox'], true);
            $describedBy = trim(($err ? "err-{$name} " : '') . (!empty($f['help']) ? "help-{$name}" : ''));
            ?>
            <div class="form-group<?= when($wide, ' span-2') ?><?= when((bool) $err, ' has-error') ?>">
                <?php if ($type === 'checkbox') : ?>
                    <label class="check">
                        <input type="checkbox" id="<?= e($name) ?>" name="<?= e($name) ?>" value="1"
                            <?= when(in_array($val, ['1', 't', 'true', 1], true), 'checked') ?>
                            <?= when($describedBy !== '', 'aria-describedby="' . e($describedBy) . '"') ?>>
                        <span><?= e($f['label']) ?><?= when(!empty($f['required']), ' *') ?>
                            <?php if (!empty($f['link'])) : ?>
                                <a href="<?= e($f['link']) ?>" target="_blank" rel="noopener">Leer política</a>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php else : ?>
                    <label for="<?= e($name) ?>"><?= e($f['label']) ?><?= when(!empty($f['required']), ' <span class="req">*</span>') ?></label>
                    <?php if ($type === 'select') : ?>
                        <select id="<?= e($name) ?>" name="<?= e($name) ?>" <?= when(!empty($f['required']), 'required') ?>
                            <?= when($describedBy !== '', 'aria-describedby="' . e($describedBy) . '"') ?>>
                            <option value="">— Seleccione —</option>
                            <?php foreach (($f['options'] ?? []) as $optVal => $optLabel) : ?>
                                <option value="<?= e($optVal) ?>"
                                    <?= when(isset($f['option_data'][$optVal]), 'data-price="' . e($f['option_data'][$optVal] ?? '') . '"') ?>
                                    <?= when((string) $val === (string) $optVal, 'selected') ?>><?= e($optLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'textarea') : ?>
                        <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" rows="3"
                            <?= when(isset($f['maxlength']), 'maxlength="' . e($f['maxlength'] ?? '') . '"') ?>><?= e($val) ?></textarea>
                    <?php else :
                        $htmlType = ['money' => 'number', 'number' => 'number', 'date' => 'date', 'time' => 'time',
                            'email' => 'email', 'tel' => 'tel'][$type] ?? 'text';
                        if ($type === 'time') {
                            $val = substr((string) $val, 0, 5);
                        }
                        ?>
                        <input type="<?= e($htmlType) ?>" id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($val) ?>"
                            <?= when(!empty($f['required']), 'required') ?>
                            <?= when(isset($f['min']), 'min="' . e($f['min'] ?? '') . '"') ?>
                            <?= when(isset($f['max']), 'max="' . e($f['max'] ?? '') . '"') ?>
                            <?= when(isset($f['maxlength']), 'maxlength="' . e($f['maxlength'] ?? '') . '"') ?>
                            <?= when($type === 'money', 'step="0.01" inputmode="decimal"') ?>
                            <?= when($describedBy !== '', 'aria-describedby="' . e($describedBy) . '"') ?>>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($f['help'])) : ?>
                    <small class="help" id="help-<?= e($name) ?>"><?= e($f['help']) ?></small>
                <?php endif; ?>
                <?php if ($err) : ?>
                    <small class="error-message" id="err-<?= e($name) ?>"><?= e($err) ?></small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="form-actions">
        <a href="<?= e(url($key)) ?>" class="btn btn-ghost">Cancelar</a>
        <button type="submit" class="btn btn-primary"><?= e($isEdit ? 'Guardar cambios' : 'Guardar') ?></button>
    </div>
</form>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
