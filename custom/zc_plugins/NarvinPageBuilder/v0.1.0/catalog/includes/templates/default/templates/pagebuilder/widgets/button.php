<?php

declare(strict_types=1);

$label = (string)($data['label'] ?? 'Shop Now');
$url = (string)($data['url'] ?? '#');
$target = ($data['target'] ?? '_self') === '_blank' ? '_blank' : '_self';
$btnStyle = (string)($data['style'] ?? 'primary');
$size = (string)($data['size'] ?? 'md');
$iconClass = (string)($data['icon_class'] ?? '');
$fullWidth = !empty($data['full_width']);

$classes = ['npb-btn', 'npb-btn-' . $btnStyle, 'btn', 'btn-' . $btnStyle];
if ($size !== 'md') {
    $classes[] = 'npb-btn-' . $size;
    $classes[] = 'btn-' . $size;
}
if ($fullWidth) {
    $classes[] = 'npb-btn-block';
    $classes[] = 'w-100';
}
?>
<div <?= $wrapperAttributes ?>>
    <a href="<?= zen_output_string_protected($url !== '' ? $url : '#') ?>" class="<?= zen_output_string_protected(implode(' ', $classes)) ?>"<?= $target === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
<?php if ($iconClass !== '') { ?>
        <i class="<?= zen_output_string_protected($iconClass) ?>" aria-hidden="true"></i>
<?php } ?>
        <span><?= zen_output_string_protected($label) ?></span>
    </a>
</div>
