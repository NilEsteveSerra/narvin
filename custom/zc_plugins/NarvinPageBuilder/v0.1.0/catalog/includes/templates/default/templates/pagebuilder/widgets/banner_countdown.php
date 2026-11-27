<?php

declare(strict_types=1);

$imgSrc = (string)($data['image'] ?? '');
$priority = (string)($data['loading_priority'] ?? 'normal');
$priorityAttr = '';
if ($priority === 'high') {
    $priorityAttr = ' fetchpriority="high"';
} elseif ($priority === 'lazy') {
    $priorityAttr = ' loading="lazy"';
}
?>
<div <?= $wrapperAttributes ?>>
    <div class="npb-banner-countdown">
        <div class="npb-banner-copy">
<?php if (!empty($data['badge'])) { ?>
            <span class="npb-banner-badge"><?= zen_output_string_protected((string)$data['badge']) ?></span>
<?php } ?>
<?php if (!empty($data['title'])) { ?>
            <h3 class="npb-banner-title"><?= zen_output_string_protected((string)$data['title']) ?></h3>
<?php } ?>
<?php if (!empty($data['subtitle'])) { ?>
            <p class="npb-banner-subtitle"><?= zen_output_string_protected((string)$data['subtitle']) ?></p>
<?php } ?>
<?php if (!empty($data['price_text'])) { ?>
            <p class="npb-banner-price"><strong><?= zen_output_string_protected((string)$data['price_text']) ?></strong></p>
<?php } ?>
<?php if (!empty($data['end_datetime'])) {
    $defaultExpired = defined('TEXT_NPB_OFFER_ENDED') ? TEXT_NPB_OFFER_ENDED : 'Offer ended';
    ?>
            <div class="npb-countdown" data-npb-countdown data-end="<?= zen_output_string_protected((string)$data['end_datetime']) ?>" data-expired="<?= zen_output_string_protected((string)(!empty($data['expired_text']) ? $data['expired_text'] : $defaultExpired)) ?>"></div>
<?php } ?>
<?php if (!empty($data['cta_label']) && !empty($data['cta_url'])) { ?>
            <div class="npb-banner-actions">
                <a href="<?= zen_output_string_protected((string)$data['cta_url']) ?>" class="npb-btn npb-btn-primary btn btn-primary">
                    <?= zen_output_string_protected((string)$data['cta_label']) ?>
                </a>
            </div>
<?php } ?>
        </div>
<?php if ($imgSrc !== '') { ?>
        <div class="npb-banner-media">
            <img src="<?= zen_output_string_protected($imgSrc) ?>" alt="<?= zen_output_string_protected((string)($data['alt'] ?? '')) ?>" class="img-fluid"<?= $priorityAttr ?>>
        </div>
<?php } ?>
    </div>
</div>
