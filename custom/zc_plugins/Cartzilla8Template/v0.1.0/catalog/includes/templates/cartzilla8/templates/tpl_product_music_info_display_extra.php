<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_music_info_display_extra.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div id="mediaManager" class="productMusic">
    <?php require $template->get_template_dir('/tpl_modules_media_manager.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_media_manager.php'; ?>
</div>
