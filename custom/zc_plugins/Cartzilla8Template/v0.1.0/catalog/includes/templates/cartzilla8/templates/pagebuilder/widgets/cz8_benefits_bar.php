<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Custom Widget View - cz8_benefits_bar.php
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
$cols = (int)($data['columns_desktop'] ?? 4);
$isBordered = ($variant === 'bordered');

$rowColsClass = match ($cols) {
    2 => 'row-cols-1 row-cols-sm-2',
    3 => 'row-cols-1 row-cols-md-3',
    default => 'row-cols-2 row-cols-md-4',
};
?>
<div <?= $wrapperAttributes ?>>
<?php if ($items !== []) { ?>
    <div class="row <?= $esc($rowColsClass) ?> g-4 py-2">
<?php foreach ($items as $item) {
    $icon = (string)($item['icon'] ?? 'ci-delivery');
    $title = (string)($item['title'] ?? '');
    $desc = (string)($item['description'] ?? '');
    ?>
        <div class="col">
            <div class="d-flex flex-column flex-xxl-row align-items-center text-center text-xxl-start gap-3 h-100 <?= $isBordered ? 'border rounded-4 p-3 p-sm-4 bg-body' : '' ?>">
                <div class="d-flex align-items-center justify-content-center bg-body-tertiary text-dark-emphasis rounded-circle flex-shrink-0" style="width: 64px; height: 64px;">
                    <i class="<?= $esc($icon) ?> fs-3" aria-hidden="true"></i>
                </div>
                <div>
<?php if ($title !== '') { ?>
                    <h3 class="fs-base fw-semibold mb-1"><?= $esc($title) ?></h3>
<?php } ?>
<?php if ($desc !== '') { ?>
                    <p class="fs-sm text-body-secondary mb-0"><?= $esc($desc) ?></p>
<?php } ?>
                </div>
            </div>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
