<?php

declare(strict_types=1);

$products = isset($data['products']) && is_array($data['products']) ? $data['products'] : [];
$mode = ($data['display_mode'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
$cols = (int)($data['columns_desktop'] ?? 4);
$gridClass = $mode === 'carousel' ? 'npb-carousel-row' : 'npb-grid npb-grid-cols-' . $cols;
?>
<div <?= $wrapperAttributes ?>>
<?php if (!empty($data['title'])) { ?>
    <h2 class="npb-section-title"><?= zen_output_string_protected((string)$data['title']) ?></h2>
<?php } ?>
<?php if ($products !== []) { ?>
    <div class="<?= zen_output_string_protected($gridClass) ?>">
<?php foreach ($products as $product) { ?>
        <article class="npb-card npb-product-card">
<?php if (!empty($product['image'])) { ?>
            <a href="<?= zen_output_string_protected((string)$product['url']) ?>">
                <img src="<?= zen_output_string_protected((string)$product['image']) ?>" alt="<?= zen_output_string_protected((string)$product['name']) ?>" class="npb-card-img" loading="lazy">
            </a>
<?php } ?>
            <h3 class="npb-card-title">
                <a href="<?= zen_output_string_protected((string)$product['url']) ?>"><?= zen_output_string_protected((string)$product['name']) ?></a>
            </h3>
<?php if (!empty($data['show_price'])) { ?>
            <div class="npb-card-price"><?= (string)$product['price_html'] ?></div>
<?php } ?>
<?php if (!empty($data['show_add_to_cart'])) { ?>
            <a href="<?= zen_output_string_protected((string)$product['buy_now_url']) ?>" class="npb-btn npb-btn-sm npb-btn-outline-primary btn btn-sm btn-outline-primary"><?= zen_output_string_protected(defined('TEXT_NPB_ADD_TO_CART') ? TEXT_NPB_ADD_TO_CART : 'Add to Cart') ?></a>
<?php } ?>
        </article>
<?php } ?>
    </div>
<?php } ?>
</div>
