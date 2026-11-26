<?php

declare(strict_types=1);

$slides = isset($data['slides']) && is_array($data['slides']) ? $data['slides'] : [];
$isLcp = !empty($data['is_lcp']);
$autoplay = !empty($data['autoplay']) ? '1' : '0';
$intervalMs = (int)($data['interval_ms'] ?? 5000);
$showArrows = !empty($data['show_arrows']);
$showDots = !empty($data['show_dots']);
$safeNodeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?? '';
?>
<div <?= $wrapperAttributes ?>>
<?php if ($slides !== []) { ?>
    <?php if ($safeNodeId !== '') { ?>
    <style>
    <?php foreach ($slides as $idx => $slide) { ?>
        [data-npb-id="<?= zen_output_string_protected($safeNodeId) ?>"] .npb-slide-<?= (int)$idx ?> .npb-slide-scrim { opacity: <?= zen_output_string_protected((string)($slide['overlay_opacity'] ?? '0.35')) ?>; }
    <?php } ?>
    </style>
    <?php } ?>
    <div class="npb-slider" data-npb-slider data-autoplay="<?= $autoplay ?>" data-interval="<?= $intervalMs ?>" role="region" aria-roledescription="carousel" aria-label="Slider">
        <div class="npb-slider-track">
<?php foreach ($slides as $idx => $slide) {
    $alignClass = match ($slide['text_align'] ?? 'start') {
        'center' => 'npb-slide-align-center',
        'end' => 'npb-slide-align-end',
        default => 'npb-slide-align-start',
    };
    $desktopImg = (string)($slide['image'] ?? '');
    $mobileImg = (string)($slide['mobile_image'] ?? '');
    $imgSrc = $desktopImg !== '' ? $desktopImg : $mobileImg;
    $priorityAttr = '';
    if ($idx === 0 && $isLcp) {
        $priorityAttr = ' fetchpriority="high"';
    } elseif ($idx > 0) {
        $priorityAttr = ' fetchpriority="low" loading="lazy"';
    }
    ?>
            <div class="npb-slide npb-slide-<?= (int)$idx ?> <?= $alignClass ?>">
<?php if ($imgSrc !== '') { ?>
                <picture>
<?php if ($mobileImg !== '' && $desktopImg !== '' && $mobileImg !== $desktopImg) { ?>
                    <source media="(max-width: 767.98px)" srcset="<?= zen_output_string_protected($mobileImg) ?>">
<?php } ?>
                    <img src="<?= zen_output_string_protected($imgSrc) ?>" alt="<?= zen_output_string_protected((string)($slide['alt'] ?? '')) ?>" class="npb-slide-media"<?= $priorityAttr ?>>
                </picture>
<?php } ?>
                <div class="npb-slide-scrim" aria-hidden="true"></div>
                <div class="npb-slide-content">
<?php if (!empty($slide['badge'])) { ?>
                    <span class="npb-slide-badge"><?= zen_output_string_protected((string)$slide['badge']) ?></span>
<?php } ?>
<?php if (!empty($slide['title'])) { ?>
                    <h2 class="npb-slide-title"><?= zen_output_string_protected((string)$slide['title']) ?></h2>
<?php } ?>
<?php if (!empty($slide['subtitle'])) { ?>
                    <p class="npb-slide-subtitle"><?= zen_output_string_protected((string)$slide['subtitle']) ?></p>
<?php } ?>
<?php if (!empty($slide['cta_label']) && !empty($slide['cta_url'])) { ?>
                    <a href="<?= zen_output_string_protected((string)$slide['cta_url']) ?>" class="npb-btn npb-btn-primary btn btn-primary">
                        <?= zen_output_string_protected((string)$slide['cta_label']) ?>
                    </a>
<?php } ?>
                </div>
            </div>
<?php } ?>
        </div>
<?php if ($showArrows && count($slides) > 1) { ?>
        <button type="button" class="npb-slider-btn npb-slider-prev" aria-label="<?= zen_output_string_protected(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide') ?>">&lsaquo;</button>
        <button type="button" class="npb-slider-btn npb-slider-next" aria-label="<?= zen_output_string_protected(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide') ?>">&rsaquo;</button>
<?php } ?>
<?php if ($showDots && count($slides) > 1) { ?>
        <div class="npb-slider-dots">
<?php foreach ($slides as $idx => $slide) { ?>
            <button type="button" class="npb-slider-dot" aria-label="<?= zen_output_string_protected((defined('TEXT_NPB_GO_TO_SLIDE') ? TEXT_NPB_GO_TO_SLIDE : 'Go to slide') . ' ' . ((int)$idx + 1)) ?>" aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"></button>
<?php } ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
