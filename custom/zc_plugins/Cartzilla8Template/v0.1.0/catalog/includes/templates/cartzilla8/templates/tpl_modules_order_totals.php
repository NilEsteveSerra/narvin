<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_order_totals.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$otCode = (string)($GLOBALS[$class]->code ?? '');
$otId = str_replace('_', '', $otCode);
$isTotal = ($otCode === 'ot_total');

for ($i = 0; $i < $size; $i++) {
?>
<div id="<?= zen_output_string_protected($otId) ?>" class="d-flex align-items-center justify-content-between py-2<?= $isTotal ? ' border-top mt-2 pt-3 fs-base fw-semibold text-body-emphasis' : ' fs-sm' ?>">
    <div class="lineTitle text-body-secondary<?= $isTotal ? ' text-body-emphasis' : '' ?>"><?= $GLOBALS[$class]->output[$i]['title'] ?></div>
    <div class="totalBox fw-medium text-body-emphasis text-end"><?= $GLOBALS[$class]->output[$i]['text'] ?></div>
</div>
<?php } ?>
