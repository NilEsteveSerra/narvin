<?php

declare(strict_types=1);

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$slidesDesktop = max(1, min(6, (int)($sliderConfig['slides_desktop'] ?? 1)));
$slidesTablet = max(1, min(4, (int)($sliderConfig['slides_tablet'] ?? 1)));
$slidesMobile = max(1, min(3, (int)($sliderConfig['slides_mobile'] ?? 1)));
$stepMode = (($sliderConfig['step_mode'] ?? 'one') === 'group') ? 'group' : 'one';
$gap = max(0, min(64, (int)($sliderConfig['space_between'] ?? 16)));
$autoplay = !empty($sliderConfig['autoplay']) ? '1' : '0';
$intervalMs = max(2000, min(15000, (int)($sliderConfig['interval_ms'] ?? 5000)));
$loop = !empty($sliderConfig['loop']) ? '1' : '0';
$showArrows = !empty($sliderConfig['show_arrows']);
$showDots = !empty($sliderConfig['show_dots']);
$slideCount = count($slideHtmlItems);
$dotLabel = defined('TEXT_NPB_GO_TO_SLIDE') ? TEXT_NPB_GO_TO_SLIDE : 'Go to slide';
$prevLabel = defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous slide';
$nextLabel = defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next slide';
?>
<div class="npb-slider npb-slider-container-mode"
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
<?php foreach ($slideHtmlItems as $slideHtml) { ?>
        <div class="npb-slide npb-container-slide"><?= $slideHtml ?></div>
<?php } ?>
    </div>
<?php if ($showArrows && $slideCount > 1) { ?>
    <button type="button" class="npb-slider-btn npb-slider-prev" aria-label="<?= $esc($prevLabel) ?>">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3L5 8l5 5"/></svg>
    </button>
    <button type="button" class="npb-slider-btn npb-slider-next" aria-label="<?= $esc($nextLabel) ?>">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3l5 5-5 5"/></svg>
    </button>
<?php } ?>
<?php if ($showDots && $slideCount > 1) { ?>
    <div class="npb-slider-dots" data-npb-dots data-dot-label="<?= $esc($dotLabel) ?>">
<?php for ($idx = 0; $idx < $slideCount; $idx++) { ?>
        <button type="button" class="npb-slider-dot" aria-label="<?= $esc($dotLabel . ' ' . ($idx + 1)) ?>" aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"></button>
<?php } ?>
    </div>
<?php } ?>
</div>
