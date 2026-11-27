<?php

declare(strict_types=1);

$mode = ($data['mode'] ?? 'spacer') === 'divider' ? 'divider' : 'spacer';
$height = (string)($data['height'] ?? '24px');
$lineColor = (string)($data['line_color'] ?? '#dee2e6');
$lineStyle = (string)($data['line_style'] ?? 'solid');
$safeNodeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?? '';
?>
<div <?= $wrapperAttributes ?>>
<?php if ($safeNodeId !== '') { ?>
    <style>
        [data-npb-id="<?= zen_output_string_protected($safeNodeId) ?>"] .npb-spacer-box { height: <?= zen_output_string_protected($height) ?>; }
        [data-npb-id="<?= zen_output_string_protected($safeNodeId) ?>"] .npb-divider-line { margin-block: <?= zen_output_string_protected($height) ?>; border: 0; border-top: 1px <?= zen_output_string_protected($lineStyle) ?> <?= zen_output_string_protected($lineColor) ?>; }
    </style>
<?php } ?>
<?php if ($mode === 'divider') { ?>
    <hr class="npb-divider-line">
<?php } else { ?>
    <div class="npb-spacer-box" aria-hidden="true"></div>
<?php } ?>
</div>
