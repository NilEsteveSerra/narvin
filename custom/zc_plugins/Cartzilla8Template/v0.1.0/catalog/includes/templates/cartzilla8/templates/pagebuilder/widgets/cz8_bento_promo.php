<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Custom Widget View - cz8_bento_promo.php
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$cards = isset($data['cards']) && is_array($data['cards']) ? $data['cards'] : [];
$sectionTitle = (string)($data['section_title'] ?? '');
$useAsymmetric = ($variant !== 'equal' && count($cards) === 3);

$renderCard = static function (array $card, bool $featured = false) use ($esc): string {
    $tone = (string)($card['tone'] ?? 'dark');
    $cardClass = match ($tone) {
        'primary' => 'bg-primary text-white',
        'info' => 'bg-info-subtle',
        'warning' => 'bg-warning-subtle',
        'light' => 'bg-body-tertiary',
        default => 'bg-dark text-white',
    };
    $isDark = in_array($tone, ['dark', 'primary'], true);
    $img = (string)($card['image'] ?? '');
    $ctaUrl = (string)($card['cta_url'] ?? '');

    ob_start();
    ?>
    <div class="card border-0 rounded-5 overflow-hidden h-100 <?= $esc($cardClass) ?>">
        <div class="card-body d-flex flex-column justify-content-between p-4 p-sm-5">
            <div>
<?php if (!empty($card['badge'])) { ?>
                <span class="badge <?= $isDark ? 'text-bg-light' : 'text-bg-dark' ?> rounded-pill mb-3"><?= $esc((string)$card['badge']) ?></span>
<?php } ?>
<?php if (!empty($card['title'])) { ?>
                <h3 class="<?= $featured ? 'h2' : 'h4' ?> mb-2 <?= $isDark ? 'text-white' : '' ?>"><?= $esc((string)$card['title']) ?></h3>
<?php } ?>
<?php if (!empty($card['subtitle'])) { ?>
                <p class="fs-sm mb-3 <?= $isDark ? 'text-white opacity-75' : 'text-body-secondary' ?>"><?= $esc((string)$card['subtitle']) ?></p>
<?php } ?>
<?php if (!empty($card['price_label'])) { ?>
                <div class="h5 mb-3 <?= $isDark ? 'text-white' : 'text-primary' ?>"><?= $esc((string)$card['price_label']) ?></div>
<?php } ?>
            </div>
            <div class="d-flex align-items-end justify-content-between gap-3 pt-2">
<?php if (!empty($card['cta_label']) && $ctaUrl !== '') { ?>
                <a href="<?= $esc($ctaUrl) ?>" class="btn <?= $isDark ? 'btn-light' : 'btn-dark' ?> btn-sm rounded-pill animate-slide-end">
                    <?= $esc((string)$card['cta_label']) ?>
                    <i class="ci-arrow-right fs-sm ms-1 animate-target" aria-hidden="true"></i>
                </a>
<?php } else { ?>
                <span></span>
<?php } ?>
<?php if ($img !== '') { ?>
                <img src="<?= $esc($img) ?>"
                     alt="<?= $esc((string)($card['alt'] ?? '')) ?>"
                     class="img-fluid rounded-3"
                     style="max-height: <?= $featured ? '160px' : '96px' ?>;"
                     loading="lazy">
<?php } else { ?>
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle <?= $isDark ? 'bg-white bg-opacity-10 text-white' : 'bg-body text-primary' ?>" style="width: 56px; height: 56px;" aria-hidden="true">
                    <i class="ci-zap fs-4"></i>
                </span>
<?php } ?>
            </div>
        </div>
    </div>
    <?php
    return (string)ob_get_clean();
};
?>
<div <?= $wrapperAttributes ?>>
<?php if ($sectionTitle !== '') { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0"><?= $esc($sectionTitle) ?></h2>
    </div>
<?php } ?>

<?php if ($cards !== []) { ?>
    <?php if ($useAsymmetric) { ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <?= $renderCard($cards[0], true) ?>
        </div>
        <div class="col-lg-6 d-flex flex-column gap-4">
            <?= $renderCard($cards[1], false) ?>
            <?= $renderCard($cards[2], false) ?>
        </div>
    </div>
    <?php } else { ?>
    <div class="row row-cols-1 row-cols-md-2 g-4">
<?php foreach ($cards as $card) { ?>
        <div class="col">
            <?= $renderCard($card, false) ?>
        </div>
<?php } ?>
    </div>
    <?php } ?>
<?php } ?>
</div>
