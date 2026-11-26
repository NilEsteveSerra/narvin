<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - centerbox_product_grid.php
 *
 * Shared renderer for Featured / Specials / New Products centerboxes.
 * Expects:
 * - string $cz8CenterboxId
 * - string $cz8CenterboxHeadingHtml (or plain $title)
 * - array<int, array<string, mixed>> $cz8CenterboxProducts (from zcObserverCartzilla8Template)
 * - array $list_box_contents (fallback if $cz8CenterboxProducts is empty)
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$rendererFile = __DIR__ . '/cards/product_card_renderer.php';
if (is_file($rendererFile)) {
    require_once $rendererFile;
}

$cz8BoxId = (string)($cz8CenterboxId ?? 'cz8Centerbox');
$cz8HeadingText = trim(strip_tags((string)($title ?? '')));
$cz8Items = isset($cz8CenterboxProducts) && is_array($cz8CenterboxProducts) ? $cz8CenterboxProducts : [];
$cz8GridCols = empty($cz8ShowFilterSidebar)
    ? 'row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4'
    : 'row row-cols-2 row-cols-md-3 g-3 g-md-4';
?>
<section class="centerBoxWrapper mb-5" id="<?= zen_output_string_protected($cz8BoxId) ?>">
    <?php if ($cz8HeadingText !== '') { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0 centerBoxHeading"><?= zen_output_string_protected($cz8HeadingText) ?></h2>
    </div>
    <?php } ?>

    <?php if ($cz8Items !== [] && function_exists('render_cartzilla8_product_card')) { ?>
    <div class="<?= zen_output_string_protected($cz8GridCols) ?>">
        <?php foreach ($cz8Items as $cz8Product) { ?>
        <div class="col">
            <?= render_cartzilla8_product_card($cz8Product) ?>
        </div>
        <?php } ?>
    </div>
    <?php } else {
        $cz8SavedTitle = $title ?? '';
        $title = '';
        require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
        $title = $cz8SavedTitle;
    } ?>
</section>
