<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/slider.php
 *
 * Strictly enforces LCP priority on slide 0 when $is_lcp is true and
 * fetchpriority="low" loading="lazy" on hidden slides ($idx > 0).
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
$intervalMs = max(2000, min(15000, (int)($data['interval_ms'] ?? 5000)));
$showArrows = !empty($data['show_arrows']);
$showDots = !empty($data['show_dots']);
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8slider';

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
        'prevEl' => '#cz8-prev-' . $safeId,
        'nextEl' => '#cz8-next-' . $safeId,
    ];
}
if ($showDots && count($slides) > 1) {
    $swiperConfig['pagination'] = [
        'el' => '#cz8-dots-' . $safeId,
        'clickable' => true,
    ];
}
?>
<div <?= $wrapperAttributes ?>>
<?php if ($slides !== []) { ?>
    <div class="position-relative rounded-4 overflow-hidden bg-body-tertiary">
        <div class="swiper" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
            <div class="swiper-wrapper">
<?php foreach ($slides as $idx => $slide) {
    $align = (string)($slide['text_align'] ?? 'start');
    $justifyClass = match ($align) {
        'center' => 'justify-content-center text-center',
        'end' => 'justify-content-end text-end',
        default => 'justify-content-start text-start',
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
    $headingTag = ($idx === 0 && $isLcp) ? 'h1' : 'h2';
    ?>
                <div class="swiper-slide position-relative">
                    <div class="position-relative d-flex align-items-center <?= $justifyClass ?> min-vh-25 py-5 px-4 px-md-5 cz8-hero-slide">
<?php if ($imgSrc !== '') { ?>
                        <picture class="position-absolute top-0 start-0 w-100 h-100">
<?php if ($mobileImg !== '' && $desktopImg !== '' && $mobileImg !== $desktopImg) { ?>
                            <source media="(max-width: 767.98px)" srcset="<?= $esc($mobileImg) ?>">
<?php } ?>
                            <img src="<?= $esc($imgSrc) ?>"
                                 alt="<?= $esc((string)($slide['alt'] ?? '')) ?>"
                                 class="w-100 h-100 object-fit-cover"<?= $priorityAttr ?>>
                        </picture>
                        <span class="position-absolute top-0 start-0 w-100 h-100 bg-dark" style="opacity: <?= $esc((string)($slide['overlay_opacity'] ?? '0.35')) ?>" aria-hidden="true"></span>
<?php } else { ?>
                        <span class="position-absolute top-0 start-0 w-100 h-100 cz8-hero-gradient" aria-hidden="true"></span>
<?php } ?>
                        <div class="position-relative z-2 py-4 <?= $imgSrc !== '' ? 'text-white' : '' ?>" style="max-width: 36rem;">
<?php if (!empty($slide['badge'])) { ?>
                            <span class="badge text-bg-primary rounded-pill mb-3"><?= $esc((string)$slide['badge']) ?></span>
<?php } ?>
<?php if (!empty($slide['title'])) { ?>
                            <<?= $headingTag ?> class="display-5 fw-bold mb-3 <?= $imgSrc !== '' ? 'text-white' : '' ?>"><?= $esc((string)$slide['title']) ?></<?= $headingTag ?>>
<?php } ?>
<?php if (!empty($slide['subtitle'])) { ?>
                            <p class="fs-lg mb-4 <?= $imgSrc !== '' ? 'text-white opacity-75' : 'text-body-secondary' ?>"><?= $esc((string)$slide['subtitle']) ?></p>
<?php } ?>
<?php if (!empty($slide['cta_label']) && !empty($slide['cta_url'])) { ?>
                            <a href="<?= $esc((string)$slide['cta_url']) ?>" class="btn btn-lg btn-primary rounded-pill animate-slide-end">
                                <?= $esc((string)$slide['cta_label']) ?>
                                <i class="ci-arrow-right fs-base ms-2 animate-target" aria-hidden="true"></i>
                            </a>
<?php } ?>
                        </div>
                    </div>
                </div>
<?php } ?>
            </div>
<?php if ($showDots && count($slides) > 1) { ?>
            <div id="cz8-dots-<?= $esc($safeId) ?>" class="swiper-pagination pb-3"></div>
<?php } ?>
        </div>
<?php if ($showArrows && count($slides) > 1) { ?>
        <button type="button" id="cz8-prev-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 start-0 translate-middle-y ms-3 z-2" aria-label="<?= $esc(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide') ?>">
            <i class="ci-chevron-left fs-lg" aria-hidden="true"></i>
        </button>
        <button type="button" id="cz8-next-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 end-0 translate-middle-y me-3 z-2" aria-label="<?= $esc(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide') ?>">
            <i class="ci-chevron-right fs-lg" aria-hidden="true"></i>
        </button>
<?php } ?>
    </div>
<?php } ?>
</div>
