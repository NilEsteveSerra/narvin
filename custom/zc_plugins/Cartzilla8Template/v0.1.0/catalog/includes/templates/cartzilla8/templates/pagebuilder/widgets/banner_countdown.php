<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/banner_countdown.php
 *
 * Uses Cartzilla 8 Timezz [data-countdown-date] markup and obeys loading_priority.
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$imgSrc = (string)($data['image'] ?? '');
$priority = (string)($data['loading_priority'] ?? 'normal');
$priorityAttr = '';
if ($priority === 'high') {
    $priorityAttr = ' fetchpriority="high"';
} elseif ($priority === 'lazy') {
    $priorityAttr = ' loading="lazy"';
}

$endDatetime = trim((string)($data['end_datetime'] ?? ''));
$countdownAttr = $endDatetime !== '' ? $endDatetime : 'demoDate';
?>
<div <?= $wrapperAttributes ?>>
    <div class="rounded-5 overflow-hidden bg-body-tertiary position-relative p-4 p-sm-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
<?php if (!empty($data['badge'])) { ?>
                <span class="badge text-bg-danger rounded-pill mb-3"><?= $esc((string)$data['badge']) ?></span>
<?php } ?>
<?php if (!empty($data['title'])) { ?>
                <h2 class="h1 mb-2"><?= $esc((string)$data['title']) ?></h2>
<?php } ?>
<?php if (!empty($data['subtitle'])) { ?>
                <p class="fs-base text-body-secondary mb-3"><?= $esc((string)$data['subtitle']) ?></p>
<?php } ?>
<?php if (!empty($data['price_text'])) { ?>
                <div class="h4 text-primary mb-3"><?= $esc((string)$data['price_text']) ?></div>
<?php } ?>
<?php if ($endDatetime !== '' || $variant === 'electronics_deals') { ?>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-4" data-countdown-date="<?= $esc($countdownAttr) ?>">
                    <span class="btn btn-primary pe-none px-3"><span data-days>00</span>d</span>
                    <span class="btn btn-primary pe-none px-3"><span data-hours>00</span>h</span>
                    <span class="btn btn-primary pe-none px-3"><span data-minutes>00</span>m</span>
                    <span class="btn btn-primary pe-none px-3"><span data-seconds>00</span>s</span>
                </div>
<?php } ?>
<?php if (!empty($data['cta_label']) && !empty($data['cta_url'])) { ?>
                <a href="<?= $esc((string)$data['cta_url']) ?>" class="btn btn-lg btn-dark rounded-pill animate-slide-end">
                    <?= $esc((string)$data['cta_label']) ?>
                    <i class="ci-arrow-right fs-base ms-2 animate-target" aria-hidden="true"></i>
                </a>
<?php } ?>
            </div>
            <div class="col-lg-5 text-center">
<?php if ($imgSrc !== '') { ?>
                <img src="<?= $esc($imgSrc) ?>"
                     alt="<?= $esc((string)($data['alt'] ?? '')) ?>"
                     class="img-fluid rounded-4"<?= $priorityAttr ?>>
<?php } else { ?>
                <div class="d-inline-flex align-items-center justify-content-center rounded-4 bg-body p-5 text-primary shadow-sm">
                    <i class="ci-zap display-1" aria-hidden="true"></i>
                </div>
<?php } ?>
            </div>
        </div>
    </div>
</div>
