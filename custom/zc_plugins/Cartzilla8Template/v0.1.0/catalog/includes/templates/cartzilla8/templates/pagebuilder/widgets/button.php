<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/button.php
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$label = (string)($data['label'] ?? 'Shop Now');
$url = (string)($data['url'] ?? '#');
$target = ($data['target'] ?? '_self') === '_blank' ? '_blank' : '_self';
$btnStyle = (string)($data['style'] ?? 'primary');
$size = (string)($data['size'] ?? 'md');
$iconClass = (string)($data['icon_class'] ?? '');
$fullWidth = !empty($data['full_width']);

$classes = ['btn', 'btn-' . $btnStyle];
if ($variant === 'pill') {
    $classes[] = 'rounded-pill';
}
if ($size !== 'md') {
    $classes[] = 'btn-' . $size;
}
if ($fullWidth) {
    $classes[] = 'w-100';
}
?>
<div <?= $wrapperAttributes ?>>
    <a href="<?= $esc($url !== '' ? $url : '#') ?>"
       class="<?= $esc(implode(' ', $classes)) ?>"<?= $target === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
<?php if ($iconClass !== '') { ?>
        <i class="<?= $esc($iconClass) ?> me-2" aria-hidden="true"></i>
<?php } ?>
        <span><?= $esc($label) ?></span>
    </a>
</div>
