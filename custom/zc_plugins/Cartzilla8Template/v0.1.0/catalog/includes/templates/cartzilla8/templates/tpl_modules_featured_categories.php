<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_featured_categories.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zc_show_featured = false;
include DIR_WS_MODULES . zen_get_module_directory(FILENAME_FEATURED_CATEGORIES_MODULE);

if ($zc_show_featured) {
    $cz8HeadingText = trim(strip_tags((string)($title ?? '')));
    $cz8SavedTitle = $title ?? '';
    $title = '';
?>
<section class="centerBoxWrapper mb-5" id="featuredCategories">
    <?php if ($cz8HeadingText !== '') { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0 centerBoxHeading"><?= zen_output_string_protected($cz8HeadingText) ?></h2>
    </div>
    <?php } ?>
    <?php require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php'; ?>
</section>
<?php
    $title = $cz8SavedTitle;
}
