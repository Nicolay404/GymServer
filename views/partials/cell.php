<?php
/**
 * Parcial: celda formateada según el campo ($f) y la fila ($row).
 * Todo valor dinámico pasa por e() (htmlspecialchars).
 */

$col = $f['list_key'] ?? $f['name'];
$val = $row[$col] ?? null;
$fmt = $f['format'] ?? 'text';

if ($fmt === 'badge') :
    [$lbl, $tone] = status_meta((string) $val); ?>
    <span class="badge badge-<?= e($tone) ?>"><i></i><?= e($lbl) ?></span>
<?php elseif ($fmt === 'money') : ?>
    <span class="mono num"><?= e(money($val)) ?></span>
<?php elseif ($fmt === 'date') : ?>
    <span class="mono"><?= e(fmt_date($val)) ?></span>
<?php elseif ($fmt === 'datetime') : ?>
    <span class="mono"><?= e(fmt_datetime($val)) ?></span>
<?php elseif ($fmt === 'time') : ?>
    <span class="mono"><?= e(substr((string) $val, 0, 5)) ?></span>
<?php elseif ($fmt === 'mono') : ?>
    <span class="mono"><?= e($val ?? '—') ?></span>
<?php elseif ($fmt === 'option') : ?>
    <?= e($f['options'][(string) $val] ?? $val) ?>
<?php elseif ($fmt === 'count') : ?>
    <?php if ((int) $val === 0) : ?>
        <span class="badge badge-warn"><i></i>Sin cargar</span>
    <?php else : ?>
        <span class="mono"><?= e((int) $val) ?></span>
    <?php endif; ?>
<?php elseif ($fmt === 'alert') : ?>
    <?php if (!empty($val)) : ?>
        <span class="badge badge-<?= e(in_array($val, ['Vencido', 'Agotado'], true) ? 'bad' : 'warn') ?>"><i></i><?= e($val) ?></span>
    <?php else : ?>
        <span class="muted">—</span>
    <?php endif; ?>
<?php elseif ($fmt === 'validity') : ?>
    <?php if (empty($val)) : ?>
        <span class="badge badge-muted"><i></i>Sin pago</span>
    <?php elseif ($val < date('Y-m-d')) : ?>
        <span class="badge badge-bad"><i></i>Vencida <?= e(fmt_date($val)) ?></span>
    <?php elseif ($val <= date('Y-m-d', strtotime('+7 days'))) : ?>
        <span class="badge badge-warn"><i></i>Vence <?= e(fmt_date($val)) ?></span>
    <?php else : ?>
        <span class="badge badge-ok"><i></i><?= e(fmt_date($val)) ?></span>
    <?php endif; ?>
<?php else : ?>
    <?= e(($val === null || $val === '') ? '—' : $val) ?>
<?php endif; ?>
