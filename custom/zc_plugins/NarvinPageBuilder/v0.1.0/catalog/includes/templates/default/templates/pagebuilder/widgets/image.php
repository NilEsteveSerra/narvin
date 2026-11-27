<?php

declare(strict_types=1);

$src = (string)($data['src'] ?? '');
$alt = (string)($data['alt'] ?? '');
$caption = (string)($data['caption'] ?? '');
$linkUrl = (string)($data['link_url'] ?? '');
$linkTarget = ($data['link_target'] ?? '_self') === '_blank' ? '_blank' : '_self';
$ratio = (string)($data['aspect_ratio'] ?? 'auto');
$fit = ($data['object_fit'] ?? 'cover') === 'contain' ? 'npb-fit-contain' : 'npb-fit-cover';
$priority = (string)($data['loading_priority'] ?? 'normal');

$frameClasses = ['npb-image-frame', $fit];
if ($ratio !== 'auto') {
    $frameClasses[] = 'npb-ratio-' . $ratio;
}

$imgAttr = 'src="' . zen_output_string_protected($src) . '" alt="' . zen_output_string_protected($alt) . '" class="img-fluid"';
if ($priority === 'high') {
    $imgAttr .= ' fetchpriority="high"';
} elseif ($priority === 'lazy') {
    $imgAttr .= ' loading="lazy"';
}
?>
<figure <?= $wrapperAttributes ?>>
<?php if ($src !== '') { ?>
<?php if ($linkUrl !== '') { ?>
    <a href="<?= zen_output_string_protected($linkUrl) ?>" class="<?= zen_output_string_protected(implode(' ', $frameClasses)) ?>"<?= $linkTarget === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
        <img <?= $imgAttr ?>>
    </a>
<?php } else { ?>
    <div class="<?= zen_output_string_protected(implode(' ', $frameClasses)) ?>">
        <img <?= $imgAttr ?>>
    </div>
<?php } ?>
<?php if ($caption !== '') { ?>
    <figcaption class="npb-image-caption"><?= zen_output_string_protected($caption) ?></figcaption>
<?php } ?>
<?php } ?>
</figure>
