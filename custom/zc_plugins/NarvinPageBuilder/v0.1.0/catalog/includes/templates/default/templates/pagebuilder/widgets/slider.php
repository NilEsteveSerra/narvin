<?php

declare(strict_types=1);

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$sanitizeHeight = static function (mixed $v): string {
    if (!is_scalar($v)) {
        return '';
    }
    $s = trim((string)$v);
    return preg_match('/^(auto|0|\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh))$/', $s) === 1 ? $s : '';
};

$slides = isset($data['slides']) && is_array($data['slides']) ? $data['slides'] : [];
$isLcp = !empty($data['is_lcp']);
$slidesDesktop = max(1, min(6, (int)($data['slides_desktop'] ?? 1)));
$slidesTablet = max(1, min(4, (int)($data['slides_tablet'] ?? 1)));
$slidesMobile = max(1, min(3, (int)($data['slides_mobile'] ?? 1)));
$stepMode = (($data['step_mode'] ?? 'one') === 'group') ? 'group' : 'one';
$gap = max(0, min(64, (int)($data['space_between'] ?? 16)));
$autoplay = !empty($data['autoplay']) ? '1' : '0';
$intervalMs = max(2000, min(15000, (int)($data['interval_ms'] ?? 5000)));
$loop = array_key_exists('loop', $data) ? (!empty($data['loop']) ? '1' : '0') : '1';
$showArrows = !empty($data['show_arrows']);
$showDots = !empty($data['show_dots']);
$heightDesktop = $sanitizeHeight($data['height_desktop'] ?? '');
$heightTablet = $sanitizeHeight($data['height_tablet'] ?? '');
$heightMobile = $sanitizeHeight($data['height_mobile'] ?? '');
$hasExplicitHeight = ($heightDesktop !== '' || $heightTablet !== '' || $heightMobile !== '');
$safeNodeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'npbslider';
$dotLabel = defined('TEXT_NPB_GO_TO_SLIDE') ? TEXT_NPB_GO_TO_SLIDE : 'Go to slide';
$prevLabel = defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide';
$nextLabel = defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide';
?>
<div <?= $wrapperAttributes ?>>
<?php if ($slides !== []) { ?>
    <style>
<?php if ($heightDesktop !== '') { ?>
        [data-npb-id="<?= $esc($safeNodeId) ?>"] { --npb-slide-height: <?= $esc($heightDesktop) ?>; }
<?php } ?>
<?php if ($heightTablet !== '') { ?>
        @media (max-width: 991.98px) { [data-npb-id="<?= $esc($safeNodeId) ?>"] { --npb-slide-height: <?= $esc($heightTablet) ?>; } }
<?php } ?>
<?php if ($heightMobile !== '') { ?>
        @media (max-width: 767.98px) { [data-npb-id="<?= $esc($safeNodeId) ?>"] { --npb-slide-height: <?= $esc($heightMobile) ?>; } }
<?php } ?>
<?php foreach ($slides as $idx => $slide) { ?>
        [data-npb-id="<?= $esc($safeNodeId) ?>"] .npb-slide-<?= (int)$idx ?> .npb-slide-scrim { opacity: <?= $esc((string)($slide['overlay_opacity'] ?? '0.35')) ?>; }
<?php } ?>
    </style>
    <div class="npb-slider<?= $hasExplicitHeight ? ' npb-has-slide-height' : '' ?>"
         data-npb-slider
         data-slides-desktop="<?= $slidesDesktop ?>"
         data-slides-tablet="<?= $slidesTablet ?>"
         data-slides-mobile="<?= $slidesMobile ?>"
         data-step-mode="<?= $esc($stepMode) ?>"
         data-gap="<?= $gap ?>"
         data-autoplay="<?= $autoplay ?>"
         data-interval="<?= $intervalMs ?>"
         data-loop="<?= $loop ?>"
         role="region"
         aria-roledescription="carousel"
         aria-label="Slider">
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
    $hasText = !empty($slide['badge']) || !empty($slide['title']) || !empty($slide['subtitle']) || (!empty($slide['cta_label']) && !empty($slide['cta_url']));
    $isAutoImageOnly = (!$hasText && $imgSrc !== '' && $heightDesktop === 'auto' && $heightTablet === '' && $heightMobile === '');
    $overlayOpacity = isset($slide['overlay_opacity']) ? (float)$slide['overlay_opacity'] : 0.35;

    $priorityAttr = '';
    if ($idx === 0 && $isLcp) {
        $priorityAttr = ' fetchpriority="high"';
    } elseif ($idx >= $slidesDesktop) {
        $priorityAttr = ' fetchpriority="low" loading="lazy"';
    }

    $pictureHtml = '';
    if ($imgSrc !== '') {
        $pictureHtml = '<picture>';
        if ($mobileImg !== '' && $desktopImg !== '' && $mobileImg !== $desktopImg) {
            $pictureHtml .= '<source media="(max-width: 767.98px)" srcset="' . $esc($mobileImg) . '">';
        }
        $pictureHtml .= '<img src="' . $esc($imgSrc) . '" alt="' . $esc((string)($slide['alt'] ?? '')) . '" class="npb-slide-media"' . $priorityAttr . '>';
        $pictureHtml .= '</picture>';
    }
    ?>
            <div class="npb-slide npb-slide-<?= (int)$idx ?> <?= $esc($alignClass) ?><?= $isAutoImageOnly ? ' npb-slide-auto-height' : '' ?>">
<?php if (!$hasText && $imgSrc !== '') { ?>
    <?php if (!empty($slide['cta_url'])) { ?>
                <a class="npb-slide-link" href="<?= $esc((string)$slide['cta_url']) ?>"><?= $pictureHtml ?></a>
    <?php } else { ?>
                <?= $pictureHtml ?>
    <?php } ?>
    <?php if ($overlayOpacity > 0.0) { ?>
                <div class="npb-slide-scrim" aria-hidden="true"></div>
    <?php } ?>
<?php } else { ?>
    <?php if ($pictureHtml !== '') { ?>
                <?= $pictureHtml ?>
    <?php } ?>
                <div class="npb-slide-scrim" aria-hidden="true"></div>
                <div class="npb-slide-content">
    <?php if (!empty($slide['badge'])) { ?>
                    <span class="npb-slide-badge"><?= $esc((string)$slide['badge']) ?></span>
    <?php } ?>
    <?php if (!empty($slide['title'])) { ?>
                    <h2 class="npb-slide-title"><?= $esc((string)$slide['title']) ?></h2>
    <?php } ?>
    <?php if (!empty($slide['subtitle'])) { ?>
                    <p class="npb-slide-subtitle"><?= $esc((string)$slide['subtitle']) ?></p>
    <?php } ?>
    <?php if (!empty($slide['cta_label']) && !empty($slide['cta_url'])) { ?>
                    <a href="<?= $esc((string)$slide['cta_url']) ?>" class="npb-btn npb-btn-primary">
                        <?= $esc((string)$slide['cta_label']) ?>
                    </a>
    <?php } ?>
                </div>
<?php } ?>
            </div>
<?php } ?>
        </div>
<?php if ($showArrows && count($slides) > 1) { ?>
        <button type="button" class="npb-slider-btn npb-slider-prev" aria-label="<?= $esc($prevLabel) ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3L5 8l5 5"/></svg>
        </button>
        <button type="button" class="npb-slider-btn npb-slider-next" aria-label="<?= $esc($nextLabel) ?>">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3l5 5-5 5"/></svg>
        </button>
<?php } ?>
<?php if ($showDots && count($slides) > 1) { ?>
        <div class="npb-slider-dots" data-npb-dots data-dot-label="<?= $esc($dotLabel) ?>">
<?php foreach ($slides as $idx => $slide) { ?>
            <button type="button" class="npb-slider-dot" aria-label="<?= $esc($dotLabel . ' ' . ((int)$idx + 1)) ?>" aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"></button>
<?php } ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
