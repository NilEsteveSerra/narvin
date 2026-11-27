<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_category_row.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('category_row.php');

$cz8CatRows = [];
if (isset($categories) && (is_array($categories) || $categories instanceof Traversable)) {
    foreach ($categories as $cat) {
        if (is_array($cat)) {
            $cz8CatRows[] = $cat;
        }
    }
}

$cz8ImgPrefix = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');

if ($cz8CatRows !== []) {
?>
<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-3 g-md-4 mb-5">
    <?php foreach ($cz8CatRows as $nextCat) {
        $catId = (int)($nextCat['categories_id'] ?? 0);
        $catName = (string)($nextCat['categories_name'] ?? '');
        $cPathNew = function_exists('zen_get_path') ? zen_get_path($catId) : ('cPath=' . $catId);
        if (defined('TOPMOST_CATEGORY_PARENT_ID')) {
            $cPathNew = str_replace('=' . (int)TOPMOST_CATEGORY_PARENT_ID . '_', '=', $cPathNew);
        }
        $href = zen_href_link(FILENAME_DEFAULT, $cPathNew);
        $rawImg = trim((string)($nextCat['categories_image'] ?? ''));
        $hasImg = $rawImg !== '' && $rawImg !== 'pixel_trans.gif';
    ?>
    <div class="col">
        <a href="<?= htmlspecialchars((string)$href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" class="card h-100 border-0 bg-body-tertiary rounded-4 text-decoration-none hover-effect-scale animate-underline">
            <div class="card-body d-flex flex-column align-items-center text-center p-3 p-sm-4">
                <div class="ratio ratio-4x3 w-100 mb-3 rounded-3 overflow-hidden d-flex align-items-center justify-content-center bg-body">
                    <?php if ($hasImg) { ?>
                    <img src="<?= zen_output_string_protected($cz8ImgPrefix . ltrim($rawImg, '/')) ?>"
                         alt="<?= zen_output_string_protected($catName) ?>"
                         class="w-100 h-100 object-fit-contain p-2 hover-effect-target"
                         loading="lazy">
                    <?php } else { ?>
                    <span class="d-inline-flex align-items-center justify-content-center text-body-secondary">
                        <i class="ci-grid fs-1" aria-hidden="true"></i>
                    </span>
                    <?php } ?>
                </div>
                <h2 class="h6 mb-0 text-body">
                    <span class="animate-target"><?= zen_output_string_protected($catName) ?></span>
                </h2>
            </div>
        </a>
    </div>
    <?php } ?>
</div>
<?php
} elseif (!empty($list_box_contents)) {
    require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
}
