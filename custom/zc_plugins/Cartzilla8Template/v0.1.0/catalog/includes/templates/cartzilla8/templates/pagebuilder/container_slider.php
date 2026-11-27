<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/container_slider.php
 *
 * Renders any NarvinPageBuilder container configured with layout.mode === 'slider'
 * as a responsive Swiper carousel where each direct child node is a slide.
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$slidesDesktop = max(1, min(6, (int)($sliderConfig['slides_desktop'] ?? 1)));
$slidesTablet = max(1, min(4, (int)($sliderConfig['slides_tablet'] ?? 1)));
$slidesMobile = max(1, min(3, (int)($sliderConfig['slides_mobile'] ?? 1)));
$isGroup = (($sliderConfig['step_mode'] ?? 'one') === 'group');
$gap = max(0, min(64, (int)($sliderConfig['space_between'] ?? 16)));
$autoplay = !empty($sliderConfig['autoplay']);
$intervalMs = max(2000, min(15000, (int)($sliderConfig['interval_ms'] ?? 5000)));
$loopRequested = !empty($sliderConfig['loop']);
$showArrows = !empty($sliderConfig['show_arrows']);
$showDots = !empty($sliderConfig['show_dots']);

$slideCount = count($slideHtmlItems);
$maxPerView = max($slidesDesktop, $slidesTablet, $slidesMobile);
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8cs';

$swiperConfig = [
    'slidesPerView' => $slidesMobile,
    'slidesPerGroup' => $isGroup ? $slidesMobile : 1,
    'spaceBetween' => $slidesMobile > 1 ? $gap : 0,
    'loop' => $loopRequested && $slideCount > $maxPerView,
    'breakpoints' => [
        768 => [
            'slidesPerView' => $slidesTablet,
            'slidesPerGroup' => $isGroup ? $slidesTablet : 1,
            'spaceBetween' => $slidesTablet > 1 ? $gap : 0,
        ],
        992 => [
            'slidesPerView' => $slidesDesktop,
            'slidesPerGroup' => $isGroup ? $slidesDesktop : 1,
            'spaceBetween' => $slidesDesktop > 1 ? $gap : 0,
        ],
    ],
];

if ($autoplay && $slideCount > 1) {
    $swiperConfig['autoplay'] = ['delay' => $intervalMs, 'disableOnInteraction' => false];
}
if ($showArrows && $slideCount > 1) {
    $swiperConfig['navigation'] = [
        'prevEl' => '#cz8-cs-prev-' . $safeId,
        'nextEl' => '#cz8-cs-next-' . $safeId,
    ];
}
if ($showDots && $slideCount > 1) {
    $swiperConfig['pagination'] = [
        'el' => '#cz8-cs-dots-' . $safeId,
        'clickable' => true,
    ];
}
?>
<div class="position-relative cz8-container-slider">
    <div class="swiper" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
        <div class="swiper-wrapper">
<?php foreach ($slideHtmlItems as $slideHtml) { ?>
            <div class="swiper-slide h-auto cz8-container-slide"><?= $slideHtml ?></div>
<?php } ?>
        </div>
<?php if ($showDots && $slideCount > 1) { ?>
        <div id="cz8-cs-dots-<?= $esc($safeId) ?>" class="swiper-pagination position-relative mt-3"></div>
<?php } ?>
    </div>
<?php if ($showArrows && $slideCount > 1) { ?>
    <button type="button" id="cz8-cs-prev-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 start-0 translate-middle-y ms-2 z-2" aria-label="<?= $esc(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide') ?>">
        <i class="ci-chevron-left fs-lg" aria-hidden="true"></i>
    </button>
    <button type="button" id="cz8-cs-next-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 end-0 translate-middle-y me-2 z-2" aria-label="<?= $esc(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide') ?>">
        <i class="ci-chevron-right fs-lg" aria-hidden="true"></i>
    </button>
<?php } ?>
</div>
