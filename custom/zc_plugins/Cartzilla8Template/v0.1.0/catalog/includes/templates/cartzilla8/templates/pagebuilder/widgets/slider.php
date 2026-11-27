<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/slider.php
 *
 * Supports multi-item responsive views (desktop/tablet/mobile), 1-by-1 vs group
 * stepping, responsive heights per device, clickable image-only slides, and
 * strict LCP priority on slide 0 when $is_lcp is true.
 */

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
$isGroup = (($data['step_mode'] ?? 'one') === 'group');
$gap = max(0, min(64, (int)($data['space_between'] ?? 16)));
$autoplay = !empty($data['autoplay']);
$intervalMs = max(2000, min(15000, (int)($data['interval_ms'] ?? 5000)));
$loopRequested = array_key_exists('loop', $data) ? !empty($data['loop']) : true;
$showArrows = !empty($data['show_arrows']);
$showDots = !empty($data['show_dots']);
$heightDesktop = $sanitizeHeight($data['height_desktop'] ?? '');
$heightTablet = $sanitizeHeight($data['height_tablet'] ?? '');
$heightMobile = $sanitizeHeight($data['height_mobile'] ?? '');
$hasExplicitHeight = ($heightDesktop !== '' || $heightTablet !== '' || $heightMobile !== '');
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8slider';

$slideCount = count($slides);
$maxPerView = max($slidesDesktop, $slidesTablet, $slidesMobile);
$multiItem = ($slidesDesktop > 1 || $slidesTablet > 1 || $slidesMobile > 1);

$swiperConfig = [
    'slidesPerView' => $slidesMobile,
    'spaceBetween' => $slidesMobile > 1 ? $gap : 0,
    'loop' => $loopRequested && ($multiItem ? $slideCount > $maxPerView : $slideCount > 1),
];
if ($multiItem) {
    $swiperConfig['slidesPerGroup'] = $isGroup ? $slidesMobile : 1;
    $swiperConfig['breakpoints'] = [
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
    ];
}
if ($autoplay && $slideCount > 1) {
    $swiperConfig['autoplay'] = ['delay' => $intervalMs, 'disableOnInteraction' => false];
}
if ($showArrows && $slideCount > 1) {
    $swiperConfig['navigation'] = [
        'prevEl' => '#cz8-prev-' . $safeId,
        'nextEl' => '#cz8-next-' . $safeId,
    ];
}
if ($showDots && $slideCount > 1) {
    $swiperConfig['pagination'] = [
        'el' => '#cz8-dots-' . $safeId,
        'clickable' => true,
    ];
}
?>
<div <?= $wrapperAttributes ?>>
<?php if ($slides !== []) { ?>
<?php if ($hasExplicitHeight) { ?>
    <style>
<?php if ($heightDesktop !== '') { ?>
        [data-npb-id="<?= $esc($safeId) ?>"] { --npb-slide-height: <?= $esc($heightDesktop) ?>; }
<?php } ?>
<?php if ($heightTablet !== '') { ?>
        @media (max-width: 991.98px) { [data-npb-id="<?= $esc($safeId) ?>"] { --npb-slide-height: <?= $esc($heightTablet) ?>; } }
<?php } ?>
<?php if ($heightMobile !== '') { ?>
        @media (max-width: 767.98px) { [data-npb-id="<?= $esc($safeId) ?>"] { --npb-slide-height: <?= $esc($heightMobile) ?>; } }
<?php } ?>
    </style>
<?php } ?>
    <div class="position-relative<?= $multiItem ? '' : ' rounded-4 overflow-hidden bg-body-tertiary' ?><?= $hasExplicitHeight ? ' npb-has-slide-height' : '' ?>">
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
    $hasText = !empty($slide['badge']) || !empty($slide['title']) || !empty($slide['subtitle']) || (!empty($slide['cta_label']) && !empty($slide['cta_url']));
    $isAutoImageOnly = (!$hasText && $imgSrc !== '' && $heightDesktop === 'auto' && $heightTablet === '' && $heightMobile === '');
    $overlayOpacity = isset($slide['overlay_opacity']) ? (float)$slide['overlay_opacity'] : 0.35;

    $priorityAttr = '';
    if ($idx === 0 && $isLcp) {
        $priorityAttr = ' fetchpriority="high"';
    } elseif ($idx >= $slidesDesktop) {
        $priorityAttr = ' fetchpriority="low" loading="lazy"';
    }
    $headingTag = ($idx === 0 && $isLcp) ? 'h1' : 'h2';

    $pictureHtml = '';
    if ($imgSrc !== '') {
        $picClass = $isAutoImageOnly ? 'd-block w-100' : 'position-absolute top-0 start-0 w-100 h-100';
        $imgClass = $isAutoImageOnly ? 'w-100 h-auto d-block' : 'w-100 h-100 object-fit-cover';
        $pictureHtml = '<picture class="' . $picClass . '">';
        if ($mobileImg !== '' && $desktopImg !== '' && $mobileImg !== $desktopImg) {
            $pictureHtml .= '<source media="(max-width: 767.98px)" srcset="' . $esc($mobileImg) . '">';
        }
        $pictureHtml .= '<img src="' . $esc($imgSrc) . '" alt="' . $esc((string)($slide['alt'] ?? '')) . '" class="' . $imgClass . '"' . $priorityAttr . '>';
        $pictureHtml .= '</picture>';
    }
    ?>
                <div class="swiper-slide position-relative">
<?php if (!$hasText && $imgSrc !== '') { ?>
                    <div class="position-relative<?= $multiItem ? ' rounded-4 overflow-hidden bg-body-tertiary' : '' ?><?= $isAutoImageOnly ? ' cz8-hero-slide-auto' : ' min-vh-25 cz8-hero-slide' ?>">
    <?php if (!empty($slide['cta_url'])) { ?>
                        <a href="<?= $esc((string)$slide['cta_url']) ?>" class="d-block w-100 h-100 position-relative z-2"><?= $pictureHtml ?></a>
    <?php } else { ?>
                        <?= $pictureHtml ?>
    <?php } ?>
    <?php if ($overlayOpacity > 0.0) { ?>
                        <span class="position-absolute top-0 start-0 w-100 h-100 bg-dark pe-none" style="opacity: <?= $esc((string)($slide['overlay_opacity'] ?? '0.35')) ?>" aria-hidden="true"></span>
    <?php } ?>
                    </div>
<?php } else { ?>
                    <div class="position-relative d-flex align-items-center <?= $justifyClass ?> min-vh-25 py-5 px-4 px-md-5 cz8-hero-slide<?= $multiItem ? ' rounded-4 overflow-hidden bg-body-tertiary' : '' ?>">
    <?php if ($pictureHtml !== '') { ?>
                        <?= $pictureHtml ?>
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
<?php } ?>
                </div>
<?php } ?>
            </div>
<?php if ($showDots && $slideCount > 1) { ?>
            <div id="cz8-dots-<?= $esc($safeId) ?>" class="swiper-pagination pb-3"></div>
<?php } ?>
        </div>
<?php if ($showArrows && $slideCount > 1) { ?>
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
