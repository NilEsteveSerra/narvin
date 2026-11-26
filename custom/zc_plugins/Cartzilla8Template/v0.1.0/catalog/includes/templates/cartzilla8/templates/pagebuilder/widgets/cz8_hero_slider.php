<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Custom Widget View - cz8_hero_slider.php
 *
 * Enforces optimize-image-priority:
 * - Slide 0 when $is_lcp is true: fetchpriority="high" (NO loading="lazy")
 * - Slide > 0: fetchpriority="low" loading="lazy"
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$slides = isset($data['slides']) && is_array($data['slides']) ? $data['slides'] : [];
$isLcp = !empty($data['is_lcp']);
$autoplay = !empty($data['autoplay']);
$intervalMs = max(2000, min(15000, (int)($data['interval_ms'] ?? 5500)));
$showArrows = !empty($data['show_arrows']);
$showDots = !empty($data['show_dots']);
$bgStyle = (string)($data['bg_style'] ?? 'gradient_blue');
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8hero';

$backdropClass = match ($bgStyle) {
    'dark' => 'bg-dark text-white',
    'light' => 'bg-body-tertiary',
    'primary_subtle' => 'bg-primary-subtle',
    default => 'cz8-hero-gradient',
};
$isDarkBg = ($bgStyle === 'dark');

$swiperConfig = [
    'slidesPerView' => 1,
    'spaceBetween' => 0,
    'loop' => count($slides) > 1,
];
if ($autoplay && count($slides) > 1) {
    $swiperConfig['autoplay'] = ['delay' => $intervalMs, 'disableOnInteraction' => false];
}
if ($showArrows && count($slides) > 1) {
    $swiperConfig['navigation'] = [
        'prevEl' => '#cz8-hero-prev-' . $safeId,
        'nextEl' => '#cz8-hero-next-' . $safeId,
    ];
}
if ($showDots && count($slides) > 1) {
    $swiperConfig['pagination'] = [
        'el' => '#cz8-hero-dots-' . $safeId,
        'clickable' => true,
    ];
}
?>
<div <?= $wrapperAttributes ?>>
<?php if ($slides !== []) { ?>
    <section class="position-relative rounded-5 overflow-hidden <?= $esc($backdropClass) ?>">
        <div class="swiper" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
            <div class="swiper-wrapper">
<?php foreach ($slides as $idx => $slide) {
    $desktopImg = (string)($slide['image'] ?? '');
    $mobileImg = (string)($slide['mobile_image'] ?? '');
    $imgSrc = $desktopImg !== '' ? $desktopImg : $mobileImg;

    $priorityAttr = '';
    if ($idx === 0 && $isLcp) {
        $priorityAttr = ' fetchpriority="high"';
    } elseif ($idx > 0) {
        $priorityAttr = ' fetchpriority="low" loading="lazy"';
    }
    $headingTag = ($idx === 0 && $isLcp) ? 'h1' : 'h2';
    ?>
                <div class="swiper-slide">
                    <div class="row align-items-center g-4 py-5 px-4 px-sm-5">
                        <div class="col-lg-6 text-center text-lg-start">
<?php if (!empty($slide['eyebrow'])) { ?>
                            <p class="fs-sm fw-medium mb-2 <?= $isDarkBg ? 'text-white opacity-75' : 'text-body-secondary' ?>"><?= $esc((string)$slide['eyebrow']) ?></p>
<?php } ?>
<?php if (!empty($slide['title'])) { ?>
                            <<?= $headingTag ?> class="display-4 fw-bold mb-3 <?= $isDarkBg ? 'text-white' : '' ?>"><?= $esc((string)$slide['title']) ?></<?= $headingTag ?>>
<?php } ?>
<?php if (!empty($slide['subtitle'])) { ?>
                            <p class="fs-base mb-4 <?= $isDarkBg ? 'text-white opacity-75' : 'text-body-secondary' ?>"><?= $esc((string)$slide['subtitle']) ?></p>
<?php } ?>
                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-lg-start gap-3">
<?php if (!empty($slide['cta_label']) && !empty($slide['cta_url'])) { ?>
                                <a href="<?= $esc((string)$slide['cta_url']) ?>" class="btn btn-lg btn-primary rounded-pill animate-slide-end">
                                    <?= $esc((string)$slide['cta_label']) ?>
                                    <i class="ci-arrow-right fs-base ms-2 animate-target" aria-hidden="true"></i>
                                </a>
<?php } ?>
<?php if (!empty($slide['price_label'])) { ?>
                                <span class="fs-5 fw-semibold <?= $isDarkBg ? 'text-white' : 'text-body-emphasis' ?>"><?= $esc((string)$slide['price_label']) ?></span>
<?php } ?>
                            </div>
                        </div>
                        <div class="col-lg-6 text-center">
<?php if ($imgSrc !== '') { ?>
                            <picture>
<?php if ($mobileImg !== '' && $desktopImg !== '' && $mobileImg !== $desktopImg) { ?>
                                <source media="(max-width: 767.98px)" srcset="<?= $esc($mobileImg) ?>">
<?php } ?>
                                <img src="<?= $esc($imgSrc) ?>"
                                     alt="<?= $esc((string)($slide['alt'] ?? '')) ?>"
                                     class="img-fluid cz8-hero-media mx-auto"<?= $priorityAttr ?>>
                            </picture>
<?php } else { ?>
                            <div class="d-inline-flex align-items-center justify-content-center rounded-4 p-4 bg-body bg-opacity-50 text-primary" aria-hidden="true">
                                <svg width="240" height="180" viewBox="0 0 240 180" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true">
                                    <rect x="20" y="20" width="200" height="140" rx="20" fill="currentColor" fill-opacity="0.10"/>
                                    <circle cx="120" cy="90" r="46" stroke="currentColor" stroke-width="6" stroke-opacity="0.45"/>
                                    <circle cx="120" cy="90" r="20" fill="currentColor" fill-opacity="0.35"/>
                                </svg>
                            </div>
<?php } ?>
                        </div>
                    </div>
                </div>
<?php } ?>
            </div>
<?php if ($showDots && count($slides) > 1) { ?>
            <div id="cz8-hero-dots-<?= $esc($safeId) ?>" class="swiper-pagination pb-3"></div>
<?php } ?>
        </div>
<?php if ($showArrows && count($slides) > 1) { ?>
        <button type="button" id="cz8-hero-prev-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 start-0 translate-middle-y ms-3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide') ?>">
            <i class="ci-chevron-left fs-lg" aria-hidden="true"></i>
        </button>
        <button type="button" id="cz8-hero-next-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 end-0 translate-middle-y me-3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide') ?>">
            <i class="ci-chevron-right fs-lg" aria-hidden="true"></i>
        </button>
<?php } ?>
    </section>
<?php } ?>
</div>
