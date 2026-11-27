<?php

declare(strict_types=1);

$categories = isset($data['categories']) && is_array($data['categories']) ? $data['categories'] : [];
$mode = ($data['display_mode'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
$cols = (int)($data['columns_desktop'] ?? 4);
$gridClass = $mode === 'carousel' ? 'npb-carousel-row' : 'npb-grid npb-grid-cols-' . $cols;
?>
<div <?= $wrapperAttributes ?>>
<?php if (!empty($data['title'])) { ?>
    <h2 class="npb-section-title"><?= zen_output_string_protected((string)$data['title']) ?></h2>
<?php } ?>
<?php if ($categories !== []) { ?>
    <div class="<?= zen_output_string_protected($gridClass) ?>">
<?php foreach ($categories as $category) { ?>
        <article class="npb-card npb-category-card">
<?php if (!empty($category['image'])) { ?>
            <a href="<?= zen_output_string_protected((string)$category['url']) ?>">
                <img src="<?= zen_output_string_protected((string)$category['image']) ?>" alt="<?= zen_output_string_protected((string)$category['name']) ?>" class="npb-card-img" loading="lazy">
            </a>
<?php } ?>
            <h3 class="npb-card-title">
                <a href="<?= zen_output_string_protected((string)$category['url']) ?>"><?= zen_output_string_protected((string)$category['name']) ?></a>
            </h3>
<?php if (!empty($data['show_counts'])) { ?>
            <span class="npb-card-count"><?= (int)($category['product_count'] ?? 0) ?> <?= zen_output_string_protected(defined('TEXT_NPB_ITEMS_COUNT') ? TEXT_NPB_ITEMS_COUNT : 'items') ?></span>
<?php } ?>
        </article>
<?php } ?>
    </div>
<?php } ?>
</div>
